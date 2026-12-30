# Mettre en production

[Sommaire](README.md)

- Sur un serveur avec PHP : suivez cette page dans l'ordre.
- Avec les images Docker du projet : lisez les variables et la configuration, puis passez à [Avec Docker](#avec-docker).

## Les variables

| Variable | Valeur en production |
|----------|----------------------|
| `APP_ENV` | `prod` |
| `APP_SECRET` | `openssl rand -hex 16`. **Vide, la page de connexion de l'administration répond 500** |
| `DATABASE_URL` | La vraie base, avec la vraie version du serveur |
| `DEFAULT_URI` | L'adresse du site : `https://www.mes-recettes.fr`. Sert aux liens écrits hors d'une page |
| `AUSTRAL_HTTP_ENV` | `prod`. Autre chose sur les autres sites : `robots.txt` y bloque alors les moteurs |
| `MAILER_DSN` | Votre serveur d'emails. `null://null` n'envoie rien |
| `AUSTRAL_TWO_FACTOR_KEY` | Seulement avec la [double authentification](../security-bundle/fr/double-authentification.md) |

Placez-les dans l'environnement du serveur, dans `.env.local` ou dans les [secrets de Symfony](https://symfony.com/doc/current/configuration/secrets.html). Jamais dans le dépôt.

> Gardez `APP_SECRET` d'un déploiement à l'autre, le même sur tous les serveurs du site. S'il change, les connexions mémorisées et les liens envoyés par email ne marchent plus. Videz alors les caches : les pages gardées ont l'adresse de leurs [images](../entity-file-bundle/fr/images.md#des-adresses-signées) signée avec l'ancien.

## La configuration

```yaml
# config/packages/framework.yaml, à ajouter
when@prod:
    framework:
        trusted_hosts: ['^www\.mes-recettes\.fr$']
        # Seulement derrière un proxy (Traefik, Caddy, répartiteur de charge)
        trusted_proxies: 'private_ranges'
        trusted_headers: ['x-forwarded-for', 'x-forwarded-host', 'x-forwarded-proto', 'x-forwarded-port']
```

- `trusted_hosts` refuse les autres noms d'hôte (erreur 400). Les liens des emails et le sitemap reprennent l'hôte de la requête : sans cette liste, un pirate peut y mettre le sien. Mettez-y aussi les hôtes de vos autres domaines et de la préproduction.
- `trusted_proxies` rend à Symfony l'adresse du visiteur et le HTTPS. Sans lui, tous les visiteurs partagent la même limite d'essais de mot de passe, et la [connexion avec un téléphone](../security-bundle/fr/connexion-par-telephone.md#le-même-réseau) ne reconnaît aucun réseau.

> `private_ranges` fait confiance à tout le réseau privé. Si d'autres machines que votre proxy peuvent joindre PHP, écrivez l'adresse du proxy.

Réglez aussi l'expéditeur des emails, dans `austral_email.yaml` (`defaults.vars`) et, pour le mot de passe oublié, dans [`austral_admin.yaml`](../admin-bundle/fr/connexion.md#les-emails).

## Déployer

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console cache:clear
php bin/console austral:cache:rebuild
php bin/console austral:admin:roles --no-interaction
php bin/console messenger:stop-workers      # seulement avec Messenger
```

- `npm ci` a besoin de `vendor/` : une partie des scripts vient des bundles. Lancez-le après Composer. Vous pouvez aussi construire ailleurs et copier `public/build/`.
- `austral:cache:rebuild` vide le [cache d'Austral](../cache-bundle/fr/README.md#vider-le-cache). `cache:clear` ne suffit pas quand ce cache est dans Redis.
- Sauvegardez la base avant les migrations.
- Pour une mise à jour longue, affichez la [page de maintenance](../http-bundle/fr/maintenance.md) : vous continuez à voir le site.
- Pour une migration lourde ou une restauration, [fermez tout le site](../http-bundle/fr/maintenance.md#fermer-tout-le-site) avec `austral:http:close`, puis rouvrez-le avec `austral:http:open`.
- Après une mise à jour d'Austral, videz aussi le cache HTTP ou le CDN placé devant le site.
- Lancez les migrations **avant** d'ouvrir le nouveau code aux visiteurs. Sans les colonnes des groupes de security-bundle, plus aucun compte membre d'un groupe ne se connecte. Sans la table de [trash-bundle](../trash-bundle/fr/README.md#installation), les listes tombent en erreur.

Au premier déploiement, créez un administrateur, puis la bannière si vous avez un site :

```bash
php bin/console austral:security:user --email=vous@example.com --root --create
php bin/console austral:website:hero-banner
```

Le serveur web doit pointer sur `public/`, jamais sur la racine du projet. PHP écrit dans `var/`, `public/uploads/`, `public/thumbnail/` et `storage/` : ces dossiers restent d'un déploiement à l'autre, sauf `var/`.

## Le worker Messenger

Sans worker, les emails partent pendant le chargement de la page. C'est suffisant pour un petit site. Sinon :

```bash
composer require symfony/messenger symfony/doctrine-messenger
```

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        failure_transport: failed
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
            failed: 'doctrine://default?queue_name=failed'
        routing:
            'Austral\EmailBundle\Message\EmailSenderMessage': async
```

Créez la table de la file avec `doctrine:migrations:diff`, puis gardez le worker en marche avec Supervisor ou systemd :

```bash
php bin/console messenger:consume async --time-limit=3600 --memory-limit=256M
```

Austral vérifie que le worker tourne. S'il est arrêté, l'email part tout de suite au lieu d'attendre.

> **Le site et le worker dans deux conteneurs ne se voient pas**, et les envois restent immédiats, sans message. Donnez-leur un cache commun :
>
> ```yaml
> # config/packages/austral_tools.yaml
> framework:
>     cache:
>         pools:
>             austral.status.cache:
>                 adapter: cache.adapter.doctrine_dbal
>
> austral_tools:
>     status:
>         cache_pool: austral.status.cache
> ```
>
> Lancez ensuite `doctrine:migrations:diff` pour créer sa table.

Relances et échecs : [Envoyer en arrière-plan](../email-bundle/fr/arriere-plan.md).

## Les tâches régulières

| Commande | Quand | Pourquoi |
|----------|-------|----------|
| `austral:log:purge` | Chaque jour | Supprime les vieilles erreurs réglées |
| `austral:log:report` | Chaque heure | Envoie les nouvelles erreurs par email, si le [rapport est activé](../log-bundle/fr/suivre.md#le-rapport-par-e-mail) |
| `austral:mcp:oauth:purge` | Chaque jour | Avec mcp-bundle |
| `austral:trash:purge` | Chaque jour | Avec [trash-bundle](../trash-bundle/fr/corbeille.md#la-purge) : supprime définitivement les éléments à la corbeille depuis plus de 30 jours |
| `austral:activity:purge` | Chaque jour | Avec [activity-bundle](../activity-bundle/fr/journal.md#la-purge) : supprime les entrées du journal de plus d'un an |

```
15 3 * * * cd /var/www/mes-recettes && php bin/console austral:log:purge
0 * * * * cd /var/www/mes-recettes && php bin/console austral:log:report
```

`austral:log:report` n'existe que si le rapport est activé.

## Avec Docker

`dc` est l'alias créé à l'[installation](installer.md#2-écrire-les-secrets). Sur le serveur, clonez le dépôt, écrivez un `.env.docker.local` propre à ce serveur, puis :

```bash
dc up -d --build
```

```dotenv
# .env.docker.local
APP_SECRET=...
DATABASE_PASSWORD=...
DEFAULT_URI=https://www.mes-recettes.fr
MAILER_DSN=smtp://user:password@smtp.example.com:587
HTTPS=auto
# Seulement avec la double authentification
AUSTRAL_TWO_FACTOR_KEY=...
```

**Sur la préproduction, ajoutez `AUSTRAL_HTTP_ENV=preprod`.** La valeur par défaut est `prod`, ouverte aux moteurs de recherche.

`HTTPS=auto` est pour un proxy qui gère le HTTPS. Le conteneur `php` applique les migrations et complète le cache à chaque démarrage, avec `script-auto/run.sh`. Le cache d'Austral, dans le conteneur, repart de zéro.

> Si une migration échoue, PHP démarre quand même. Lisez `dc logs php` après chaque déploiement.

Le site peut rester [fermé](../http-bundle/fr/maintenance.md#fermer-tout-le-site) pendant que les conteneurs sont remplacés. Ajoutez un volume commun, monté dans tous les services PHP, et placez-y le fichier avec `closed_file` :

```bash
dc exec -u www-data php php bin/console austral:http:close --retry-after=300
dc up -d --build
dc logs php                                      # les migrations sont passées ?
dc exec -u www-data php php bin/console austral:http:open
```

Le dossier de ce volume doit appartenir à `www-data`.

### À compléter dans `compose.yaml`

Seules les variables écrites dans `compose.yaml` passent de `.env.docker.local` aux conteneurs. Les autres gardent la valeur de `.env`, copié dans l'image. Pour en régler une de plus sur le serveur, ajoutez sa ligne :

```yaml
x-php-environment: &php-environment
  RECAPTCHA_SECRET: ${RECAPTCHA_SECRET:-}
  # ... les lignes existantes
```

Le worker et les tâches sont deux services de plus, avec la même image :

```yaml
services:
  worker:
    image: ${PHP_IMAGE_NAME:-austral-php}
    user: www-data
    command: php bin/console messenger:consume async --time-limit=3600 --memory-limit=256M
    environment:
      <<: *php-environment
      SCRIPT_AUTO: "0"
    volumes: &php-volumes
      - uploads:/home/www-data/website/public/uploads
      - thumbnail:/home/www-data/website/public/thumbnail
      - storage:/home/www-data/website/storage
    healthcheck:
      disable: true
    depends_on:
      - php
    restart: unless-stopped

  cron:
    image: ${PHP_IMAGE_NAME:-austral-php}
    user: www-data
    command: supercronic /home/www-data/website/docker/crontab
    environment:
      <<: *php-environment
      SCRIPT_AUTO: "0"
    volumes: *php-volumes
    healthcheck:
      disable: true
    depends_on:
      - php
    restart: unless-stopped
```

```
# docker/crontab
15 3 * * * cd /home/www-data/website && php bin/console austral:log:purge
```

`SCRIPT_AUTO: "0"` évite que chaque service lance les migrations.

Les fichiers des champs [privés](../entity-file-bundle/fr/fichiers-prives.md) sont dans le volume `storage`. Seuls les services PHP l'ont : ne le donnez pas à `nginx`.

Avec plusieurs conteneurs PHP, passez aussi le [cache d'Austral](../cache-bundle/fr/README.md#choisir-le-stockage) et les sessions dans Redis. C'est également nécessaire si le worker ou une tâche modifie des contenus affichés sur le site.

## Liste de contrôle

**Sécurité**

- [ ] `APP_ENV=prod`, `APP_SECRET` long, aléatoire et hors du dépôt.
- [ ] HTTPS partout, et [`Strict-Transport-Security`](../http-bundle/fr/securite.md#les-en-têtes-de-sécurité) quand tout fonctionne.
- [ ] `trusted_hosts` rempli, et `trusted_proxies` derrière un proxy.
- [ ] Peu de comptes root, nominatifs, avec la [double authentification](../admin-bundle/fr/connexion.md#double-authentification) ou une [passkey](../admin-bundle/fr/connexion.md#passkeys).
- [ ] Un groupe par métier pour les autres administrateurs.
- [ ] La [Content Security Policy](../http-bundle/fr/securite.md#la-content-security-policy) : elle signale les problèmes sans bloquer. Passez `report_only` à `false` quand les rapports sont propres.
- [ ] La liste de [security-bundle](../security-bundle/fr/connexion.md#avant-la-mise-en-production) si le site a un espace membre.

**Site**

- [ ] `AUSTRAL_HTTP_ENV=prod` ici, et autre chose sur les autres sites : vérifiez `/robots.txt`.
- [ ] Pas de fichier `public/robots.txt` ni `public/sitemap.xml` : ils cacheraient ceux de seo-bundle.
- [ ] Des [pages d'erreur](../website-bundle/fr/affichage.md#les-pages-derreur) 404 et générale.

**Exploitation**

- [ ] La [maintenance](../http-bundle/fr/maintenance.md) est coupée, et le site n'est pas resté fermé.
- [ ] La base, `public/uploads/` et `storage/` sont sauvegardés, et une restauration a été essayée.
- [ ] Les tâches régulières tournent.
- [ ] Le worker redémarre tout seul, et il est vu dans **État de la configuration**.
- [ ] Un email de test arrive, depuis le module **Emails**.
- [ ] **Journaux > Erreurs** est vide, ou suivi par quelqu'un.
