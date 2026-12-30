# Administration et déploiements

[Sommaire](README.md)

Avec admin-bundle, trois fonctions s'ajoutent. Seule la première demande un réglage du hub, la dernière une clé.

| Situation | Ce que voit l'administrateur |
|-----------|------------------------------|
| Une autre personne ouvre la même fiche | Ses initiales et son nom, en bas de la page |
| Une autre personne supprime la fiche ouverte | Un bandeau, avec un lien vers la liste |
| Le site est en cours de déploiement | Un bandeau, jusqu'à la fin |

## Voir qui est sur la même fiche

1. Activez l'option `subscriptions` du hub :

   ```
   # Caddyfile du hub
   mercure {
     # ...
     subscriptions
   }
   ```

2. Activez-la dans Austral :

   ```yaml
   # config/packages/austral_notify.yaml
   austral_notify:
       mercure:
           subscriptions: true
   ```

3. Installez symfony/http-client, s'il manque. Il lit la liste des personnes déjà présentes. Sans lui, seules les arrivées suivantes sont vues.

La personne connectée ne se voit pas elle-même. Une personne avec plusieurs onglets apparaît une fois.

> C'est une information, pas un verrou : deux personnes peuvent enregistrer la même fiche, et la dernière gagne.

### Le nom affiché

| Utilisateur | Affichage |
|-------------|-----------|
| De security-bundle | Prénom et nom, ou identifiant, avec la couleur de son avatar |
| Autre | « Un autre utilisateur ». Son identifiant n'est jamais envoyé, seulement une empreinte |

## Fiche supprimée

Rien à régler. Les autres onglets ouverts sur la fiche reçoivent un bandeau « Cet élément a été supprimé par un autre utilisateur. ». La page reste en place, pour que la personne puisse copier son texte.

Seules les suppressions **faites dans l'administration** sont annoncées. « Tout supprimer » envoie un message pour 500 fiches.

## Annoncer un déploiement

Votre script de déploiement prévient l'administration avant et après.

### 1. Créer la clé

```bash
openssl rand -hex 32
```

```dotenv
# .env.local
AUSTRAL_NOTIFY_DEPLOYMENT_KEY=la-clé-obtenue
```

Il faut au moins 32 caractères. Sans clé, ou avec une clé trop courte, les adresses répondent 404.

### 2. Appeler les deux adresses

```bash
curl -X POST -H "X-Austral-Deployment-Key: $KEY" https://www.example.com/_austral/notify/deployment/start
# ... déploiement ...
curl -X POST -H "X-Austral-Deployment-Key: $KEY" https://www.example.com/_austral/notify/deployment/stop
```

| Réponse | Sens |
|---------|------|
| 200 | Enregistré. Le message aux pages ouvertes est envoyé ensuite, son échec est seulement dans les logs |
| 403 | Clé fausse ou absente |
| 404 | Pas de clé valable sur le serveur |
| 405 | Appel en `GET` |
| 500 | Le cache n'a pas pu être écrit |

Une page ouverte pendant le déploiement affiche aussi le bandeau.

Si `austral_notify.mercure.domain` est vide, appelez le domaine sur lequel vos administrateurs travaillent.

### 3. Choisir un cache qui reste

L'état est gardé dans `cache.app`, sur le serveur. Un déploiement qui vide ce cache ou change de conteneur efface le bandeau trop tôt. Donnez un cache partagé :

```yaml
framework:
    cache:
        pools:
            cache.austral_notify:
                adapter: cache.adapter.redis
                provider: '%env(REDIS_URL)%'

austral_notify:
    deployment:
        cache_pool: cache.austral_notify
```

Un déploiement jamais terminé est oublié après une heure (`deployment.max_duration`).

### 4. Protéger les adresses

Appelez-les en HTTPS : la clé est dans un en-tête.

Limitez le nombre d'appels, par exemple avec nginx (à adapter à votre configuration) :

```nginx
# dans http { }
limit_req_zone $binary_remote_addr zone=austral_notify_deployment:1m rate=6r/m;

# dans server { }
location ^~ /_austral/notify/deployment/ {
    limit_req zone=austral_notify_deployment burst=2 nodelay;
    try_files $uri /index.php$is_args$args;
}
```

Si votre site entier demande une connexion, ouvrez ces adresses avant vos autres règles :

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/_austral/notify/deployment/, roles: PUBLIC_ACCESS }
        # ...
```

## Vérifier la configuration

La page de configuration de l'administration a une catégorie « Notifications » : envoi asynchrone, état du worker, adresse du hub, contextes, abonnements actifs et routes de déploiement.

Elle ne teste pas le hub : elle affiche son adresse, sans l'appeler.

## Changer l'affichage

- Les textes sont dans le domaine `austral`, sous [`notify.`](reference.md#textes-à-traduire).
- La liste des personnes se remplace dans `templates/bundles/AustralNotifyBundle/admin/multi-user/multi-user.html.twig`. Gardez les attributs `data-notify-…` et `data-multi-user`, lus par le script.
