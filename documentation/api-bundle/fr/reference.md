# Référence

[Sommaire](README.md)

## Configuration complète

```yaml
# config/packages/austral_api.yaml
austral_api:
    path: /api                  # les routes sont sous /api/v1
    access: token               # token : toujours un jeton ; public : contenus publiés sans jeton
    cors:
        origins: []             # protocole, domaine et port, sans « / » à la fin
    cache:
        max_age: 0              # navigateur, en secondes
        shared_max_age: 300     # CDN ou proxy, en secondes, sans jeton
    webhook:
        url: ~
        secret: ~
        timeout: 5              # secondes, 60 au plus
    content_block:
        channel: api            # canal des blocs, en JSON
    entities:
        token: App\Entity\Austral\ApiBundle\ApiToken
```

Sans Flex, copiez l'entité depuis `src/Skeleton/Entity/` et importez les routes :

```yaml
# config/routes/austral_api.yaml
austral_api:
    resource: '@AustralApiBundle/config/routes.yaml'
    prefix: '%austral_api.path%/v1'
```

## Routes

| Route | Adresse | Méthode |
|-------|---------|---------|
| `austral_api_openapi` | `/openapi.json` | GET |
| `austral_api_collection` | `/{resource}` | GET |
| `austral_api_item` | `/{resource}/{id}` | GET |
| `austral_api_options` | `/{path}`, pour le CORS | OPTIONS |

## Commandes

| Commande | Rôle |
|----------|------|
| `austral:api:token:create <nom> [--days=90] [--preview]` | Crée un jeton et l'affiche une fois. `--preview` : avec les brouillons |
| `austral:api:token:list` | Montre les jetons et leur état |
| `austral:api:token:revoke <id>` | En retire un |

## Services

| Service | Rôle |
|---------|------|
| `austral.api.normalizer` | `ApiNormalizer` : complète les données d'un objet |
| `austral.api.image_normalizer` | `ImageNormalizer` : l'adresse, la taille et les recadrages d'une image. Avec entity-file-bundle |

## Tags

Posés automatiquement avec l'autoconfiguration.

| Tag | Interface |
|-----|-----------|
| `austral_api.resource` | `Resource\ApiResourceInterface` |
| `austral_api.normalizer_extension` | `Normalizer\ApiNormalizerExtensionInterface` |
| `austral_api.context_initializer` | `Context\ApiContextInitializerInterface` |
| `austral_api.webhook_subject` | `Webhook\WebhookSubjectInterface` |
| `austral_api.webhook_relay` | `Webhook\WebhookRelayInterface` |
| `austral_api.webhook_target_provider` | `Webhook\WebhookTargetProviderInterface` |

## Table et droits

Une seule table : `austral_api_token`. Le jeton n'y est pas : seule son empreinte est gardée.

| Rôle | Donne |
|------|-------|
| `ROLE_API_TOKENS`, `ROLE_API_TOKENS_GENERATE`, `ROLE_API_TOKENS_REVOKE` | Voir, créer et révoquer les jetons |
| `ROLE_API_EXPLORER` | Voir la page « Explorer l'API » |
| `ROLE_API_EXPLORER_CALL` | Essayer, sur les contenus publiés |
| `ROLE_API_EXPLORER_PREVIEW` | Essayer avec les brouillons |
| `ROLE_API_EXPLORER_DESCRIPTION` | Télécharger `openapi.json` |

Au départ, seul un compte root les a.

## Erreurs fréquentes

| Vous voyez | Raison |
|------------|--------|
| Une page n'a pas de `blocks` | Les composants, ou leurs conteneurs, ne sont pas [ouverts au canal `api`](lire-les-contenus.md#les-blocs) |
| Une page répond 404 | Elle est en brouillon, protégée, ou sur un autre site : essayez avec `?domain=` ou un [jeton](previsualisation-et-webhook.md#lire-les-brouillons) |
| Le navigateur bloque l'appel (CORS) | L'adresse du front manque dans `cors.origins`, ou elle a un `/` à la fin |
| Une réponse 401 | Le jeton manque, est expiré ou révoqué |
| Une variable manque dans `/config` | Sa case « Visible dans l'API » est décochée |
| Un brouillon répond 404 | Le jeton ne lit que les contenus publiés |
| Le webhook n'arrive pas | `symfony/http-client` manque, aucune adresse n'est réglée, ou le worker est arrêté |
| Le front garde un ancien contenu | Un CDN garde la réponse pendant `shared_max_age` |
