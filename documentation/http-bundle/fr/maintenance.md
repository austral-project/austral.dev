# La maintenance

[Sommaire](README.md)

Pendant une mise à jour, les visiteurs voient une page d'attente. Vous, connecté à l'administration, vous voyez le site normal, avec un bandeau qui rappelle la maintenance.

## Mettre le site en maintenance

| Où | Ce qui est fermé | Pour |
|----|------------------|------|
| Une variable d'environnement | Tous les sites de l'application | Un déploiement |
| La fiche d'un domaine, avec [domain-bundle](../../domain-bundle/fr/administration.md#la-fiche-dun-domaine) | Ce site et ses langues | Préparer un nouveau site |
| La commande [`austral:http:close`](#fermer-tout-le-site) | Tout, administration comprise | Restaurer ou migrer la base de données |

La variable d'environnement l'emporte sur les domaines :

```yaml
# config/packages/austral_http.yaml
austral_http:
    maintenance:
        enabled: '%env(bool:default::AUSTRAL_MAINTENANCE)%'
        retry_after: 3600                    # retour prévu, en secondes ; 0 : non affiché
        except: [ '^/healthcheck$' ]         # chemins toujours ouverts
```

```bash
AUSTRAL_MAINTENANCE=1
```

`except` contient des expressions régulières. L'adresse de l'administration, les fichiers de `/build/`, `/bundles/` et `/assets/` et le profiler restent toujours ouverts : vous n'avez pas à les ajouter.

## Ce que reçoit le visiteur

- Une réponse 503, avec l'en-tête `Retry-After`. Les moteurs de recherche comprennent que l'arrêt est temporaire, et la page d'attente n'est ni indexée ni gardée en cache.
- La page d'attente, ou un JSON quand la requête demande `application/json` : `{"status": 503, "error": "maintenance", "retryAfter": 3600}`.

Un utilisateur connecté à l'administration (`ROLE_ADMIN_ACCESS`) voit le site. Il doit être connecté sur le même nom de domaine que le site. Ses pages ne sont jamais gardées en cache. Le tableau de bord indique si le site est ouvert aux visiteurs.

### La page se recharge toute seule

La page d'attente demande toutes les 5 à 10 secondes si le site est revenu, puis se recharge. Un onglet caché ne demande rien : il vérifie dès qu'on y revient. Sans JavaScript, la page se recharge toutes les 30 secondes.

- Avec une [Content Security Policy](securite.md#la-content-security-policy) à vous, gardez `'self'` dans `connect-src`. Sinon, la page ne se recharge jamais.
- Un visiteur qui envoyait un formulaire perd sa saisie.
- Pour l'arrêter, videz le bloc `script` de la [page d'attente](#les-couleurs-et-le-logo). Une page écrite sans `extends` n'a pas ce rechargement.

## Fermer tout le site

La maintenance laisse entrer les administrateurs, et peut lire la base. Pendant une restauration ou une migration, fermez plutôt tout :

```bash
php bin/console austral:http:close --retry-after=600   # retour prévu, en secondes, facultatif
php bin/console austral:http:open
```

Chaque page répond alors 503, administration et API comprises, sans lire la base. Personne ne passe, même connecté. Les visiteurs voient la même page d'attente, qui se recharge seule après `austral:http:open`.

> Le site ne rouvre **pas** tout seul à la fin de la durée. Elle sert seulement à informer les visiteurs.

### Dans un script de déploiement

```bash
set -e
php bin/console austral:http:close --retry-after=600
# arrêtez ici les workers et les tâches planifiées
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console austral:http:open
# relancez les workers et les tâches planifiées
```

Avec `set -e`, une migration qui échoue arrête le script, et le site reste fermé.

### Le fichier de fermeture

Le site est fermé tant qu'un fichier existe, `var/austral-closed.json` par défaut. Changez son chemin, toujours absolu, quand plusieurs conteneurs servent le site ou quand le déploiement remplace le conteneur :

```yaml
# config/packages/austral_http.yaml
austral_http:
    maintenance:
        closed_file: '/shared/austral-closed.json'
```

`/shared` est un volume commun à tous les conteneurs PHP. Partagez le **dossier**, pas le fichier. PHP doit pouvoir le lire : sinon, il croit le site ouvert.

### Ce qu'il faut savoir

| Sujet | Comportement |
|-------|--------------|
| Commandes, workers, tâches planifiées | Continuent : arrêtez-les vous-même |
| Fichiers servis par le serveur web, pages gardées par un CDN | Restent visibles |
| Contrôle de santé du conteneur | Reçoit 503 s'il passe par Symfony. Acceptez ce code, sinon le conteneur peut être redémarré |
| Votre page d'attente | Ne doit pas lire la base. Si elle échoue, une page simple, en anglais, la remplace |
| Langue de la page | Celle de l'adresse (`/en/…`), puis celle du navigateur : voir [La langue](#la-langue) |
| Vos extensions Twig | Aucune lecture de la base dans leur constructeur, sinon la réponse est une erreur 500 |

En PHP, injectez `Austral\HttpBundle\Maintenance\SiteClosure` : `close($secondes)`, `open()`, `isClosed()`, `getRetryAfter()`.

## Changer la page d'attente

### Les textes

```yaml
# translations/austral.fr.yaml
maintenance:
    text: "Nous installons une nouvelle version du site, à tout de suite !"
```

| Clé | Texte |
|-----|-------|
| `maintenance.badge`, `.title`, `.text` | Le haut de la page |
| `maintenance.back_in` | Le retour prévu, avec `%duration%` |
| `maintenance.reload`, `.auto_reload`, `.thanks` | Le lien, le rechargement automatique et le remerciement |
| `maintenance.banner` | Le bandeau des administrateurs |

### La langue

La page s'affiche dans une langue de `austral_http.languages`, choisie dans cet ordre :

1. celle de l'adresse, comme `/en/recettes` ;
2. celle du domaine, avec [domain-bundle](../../domain-bundle/fr/administration.md) ;
3. celles du navigateur ;
4. `austral_http.default_language`.

Quand le [site entier est fermé](#fermer-tout-le-site), la base n'est pas lue : la langue du domaine est ignorée. Les textes du bundle existent en français et en anglais.

### Les couleurs et le logo

Étendez la page du bundle et ne changez que ses blocs :

```twig
{# templates/bundles/AustralHttpBundle/maintenance.html.twig #}
{% extends '@!AustralHttp/maintenance.html.twig' %}

{% block theme %}
  {{ parent() }}
  :root { --maintenance-accent: #0f766e; }
{% endblock %}

{% block brand %}
  <div class="brand"><img src="{{ asset('build/images/logo.svg') }}" alt="Mes recettes"></div>
{% endblock %}
```

| Bloc | Contenu |
|------|---------|
| `title` | Titre de l'onglet |
| `theme` | Couleurs, en variables CSS |
| `style`, `head` | Le reste du CSS, la fin du `<head>` |
| `brand` | Haut de la carte, vide au départ |
| `script` | Le rechargement automatique |
| `illustration` | Les engrenages |
| `content`, `footer` | Les textes, le remerciement |

Les couleurs sont `--maintenance-accent`, `--maintenance-text`, `--maintenance-muted`, `--maintenance-background` et `--maintenance-card`. La police est `--maintenance-font`.

> Un `<style>` ou un `<script>` ajouté dans un bloc a besoin du [nonce](securite.md#écrire-un-script-ou-un-style-dans-un-template).

Pour une page entièrement à vous, écrivez ce même fichier sans `extends`, ou donnez un autre template avec `maintenance.template`. Celui du bandeau se change avec `maintenance.banner_template`.

## Fermer ou ouvrir selon votre règle

| Interface (`Austral\HttpBundle\Maintenance\…`) | Méthode | Rôle |
|-----------------------------------------------|---------|------|
| `MaintenanceSwitchInterface` | `isEnabled(Request $request): bool` | Mettre en maintenance |
| `MaintenanceBypassInterface` | `bypasses(Request $request): bool` | Laisser passer quelqu'un |

Exemple : laisser passer l'adresse IP du bureau.

```php
<?php

declare(strict_types=1);

namespace App\Maintenance;

use Austral\HttpBundle\Maintenance\MaintenanceBypassInterface;
use Symfony\Component\HttpFoundation\Request;

final class OfficeBypass implements MaintenanceBypassInterface
{
  public function bypasses(Request $request): bool
  {
    return '203.0.113.10' === $request->getClientIp();
  }
}
```

Avec l'autoconfiguration de Symfony, la classe suffit. Derrière un proxy, réglez `framework.trusted_proxies` : sinon, l'adresse lue est celle du proxy.
