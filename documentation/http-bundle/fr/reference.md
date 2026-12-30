# Référence

[Sommaire](README.md)

## Configuration complète

Valeurs par défaut du bundle :

```yaml
# config/packages/austral_http.yaml
austral_http:
    default_language: ~       # framework.default_locale
    languages: []
    env:
        current: prod
        list: [prod]
    compression_gzip:
        default: true
        # admin, website, ou votre contexte : default si absent
    content_security_policy:
        default:
            enabled: false
            report_only: false
            report: false
            directives:
                default-src:     ["'self'"]
                script-src:      ["'self'", "'nonce'"]
                style-src:       ["'self'", "'nonce'"]
                img-src:         ["'self'", 'data:']
                frame-ancestors: ["'self'"]
                base-uri:        ["'self'"]
                object-src:      ["'none'"]
    security_headers:
        default:
            X-Content-Type-Options: nosniff
            Referrer-Policy: strict-origin-when-cross-origin
            Permissions-Policy: 'camera=(), microphone=(), geolocation=()'
            Strict-Transport-Security: 'max-age=31536000'     # HTTPS seulement
    content_security_policy_report:
        log_level: warning
    maintenance:
        enabled: false            # tous les sites
        retry_after: 3600         # secondes, 0 : pas d'en-tête Retry-After
        except: []                # expressions régulières de chemins
        closed_file: '%kernel.project_dir%/var/austral-closed.json'   # tout le site est fermé s'il existe
        template: '@AustralHttp/maintenance.html.twig'
        banner_template: '@AustralHttp/maintenance_banner.html.twig'
```

- Une directive sans valeur s'écrit avec `~` : `upgrade-insecure-requests: ~`.
- Une valeur qui contient `;` ou `,` est refusée au chargement de la configuration.
- `languages` est disponible par `HttpRequest::getMultiLanguages()`, mais aucun bundle d'Austral ne s'en sert.

## Twig

| Fonction | Rôle |
|----------|------|
| `austral_csp_nonce()` | [Nonce](securite.md#écrire-un-script-ou-un-style-dans-un-template) pour `<script>` et `<style>` |

## Commandes

| Commande | Rôle |
|----------|------|
| `austral:http:close` | [Ferme tout le site](maintenance.md#fermer-tout-le-site), administration comprise. `--retry-after=600` donne le retour prévu, en secondes |
| `austral:http:open` | Le rouvre |

## Route

| Nom | Adresse |
|-----|---------|
| `austral_http_csp_report` | `POST /_austral/csp-report` |

Un rapport de plus de 64 Ko est refusé, et 20 rapports au plus sont enregistrés par envoi.

## Services

| Alias | Classe (`Austral\HttpBundle\…`) | Rôle |
|-------|---------------------------------|------|
| `austral.http.config` | `Configuration\HttpConfiguration` | Lire la configuration : `get('env.current')` |
| `austral.http.csp_nonce` | `Services\CspNonce` | Nonce de la requête |
| `austral.http.request` | `Services\HttpRequest` | État de la requête |
| `austral.http.maintenance` | `Maintenance\Maintenance` | `isEnabled($request)`, `isGlobal()`, `isExcepted($request)`, `isBypassed($request)`. Voir [La maintenance](maintenance.md) |
| `austral.http.site_closure` | `Maintenance\SiteClosure` | `close($secondes)`, `open()`, `isClosed()`, `getRetryAfter()` |

L'autowiring par classe fonctionne pour tous. `austral.http.request` est privé : il s'injecte, mais ne s'obtient pas par `$container->get()`.

## `HttpRequest`

| Méthode | Rôle |
|---------|------|
| `getLanguage()` / `setLanguage()` | Langue de la requête |
| `getDomainEnv()` | Valeur de `env.current` |
| `getMultiLanguages()` | Valeur de `languages` |
| `getRequest()` | Requête Symfony principale |
| `getSecurityContext()` / `setSecurityContext()` | `default`, `admin`, `website`, ou le vôtre |
| `getIsCompressionGzipEnabled()` / `setCompressionGzipEnabled()` | Compression |

## Ordre d'exécution

Pour placer vos propres listeners avant ou après ceux du bundle :

| Événement Symfony | Priorité | Action |
|-------------------|----------|--------|
| `kernel.request` | 64 | [Site fermé](maintenance.md#fermer-tout-le-site) |
| `kernel.request` | 35 | Page de maintenance |
| `kernel.request` | 30 | Langue, JSON, premier événement Austral |
| `kernel.request` | 0 | `EVENT_AUSTRAL_HTTP_REQUEST` |
| `kernel.response` | -10 | Nonce et en-têtes de sécurité |
| `kernel.response` | -2048 | `EVENT_AUSTRAL_HTTP_RESPONSE`, puis compression |
| `kernel.exception` | 2048 | `EVENT_AUSTRAL_HTTP_EXCEPTION` |

## Erreurs fréquentes

| Symptôme | Cause |
|----------|-------|
| Le site s'affiche dans la mauvaise langue | `framework.default_locale` ou `default_language` à vérifier. Voir [la langue](README.md#la-langue-par-défaut) |
| Un script ne s'exécute pas, sans erreur PHP | Bloqué par la CSP : regardez la console du navigateur |
| `kernel.secret (APP_SECRET) is empty` | `APP_SECRET` est vide |
| Aucun rapport CSP | La route n'est pas importée |
| La préproduction apparaît dans Google | `AUSTRAL_HTTP_ENV` vaut `prod`. Voir [l'environnement](README.md#lenvironnement-du-site) |
| Le site répond 503 | La [maintenance](maintenance.md) est active : variable d'environnement, ou fiche du domaine. Si l'administration répond 503 aussi, le site est [fermé](maintenance.md#fermer-tout-le-site) : `austral:http:open` |
| La page d'attente ne se recharge pas | `connect-src` n'a pas `'self'` dans votre CSP |
| Pas de `Strict-Transport-Security` | Requête vue en HTTP : réglez `framework.trusted_proxies` |

## Migrer depuis la 3.1

Les changements incompatibles sont dans le fichier `UPGRADE-4.0.md` du dépôt. À retenir :

- les domaines passent dans domain-bundle ;
- `compression_gzip.other` s'appelle `default`, et `protocol` n'existe plus ;
- les handlers et contrôleurs ne reçoivent plus le conteneur de services ;
- la configuration et les routes sont dans `config/`, à la racine du bundle.
