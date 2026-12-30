# Reference

[Contents](README.md)

## Complete configuration

```yaml
# config/packages/austral_api.yaml
austral_api:
    path: /api                  # the routes are under /api/v1
    access: token               # token: always a token; public: published content without a token
    cors:
        origins: []             # protocol, domain and port, without "/" at the end
    cache:
        max_age: 0              # navigateur, en secondes
        shared_max_age: 300     # CDN or proxy, in seconds, without a token
    webhook:
        url: ~
        secret: ~
        timeout: 5              # seconds, 60 at most
    content_block:
        channel: api            # channel of the blocks, in JSON
    entities:
        token: App\Entity\Austral\ApiBundle\ApiToken
```

Without Flex, copy the entity from `src/Skeleton/Entity/` and import the routes:

```yaml
# config/routes/austral_api.yaml
austral_api:
    resource: '@AustralApiBundle/config/routes.yaml'
    prefix: '%austral_api.path%/v1'
```

## Routes

| Route | Address | Method |
|-------|---------|---------|
| `austral_api_openapi` | `/openapi.json` | GET |
| `austral_api_collection` | `/{resource}` | GET |
| `austral_api_item` | `/{resource}/{id}` | GET |
| `austral_api_options` | `/{path}`, for CORS | OPTIONS |

## Commands

| Command | Role |
|----------|------|
| `austral:api:token:create <name> [--days=90] [--preview]` | Creates a token and shows it once. `--preview`: with the drafts |
| `austral:api:token:list` | Shows the tokens and their state |
| `austral:api:token:revoke <id>` | Removes one |

## Services

| Service | Role |
|---------|------|
| `austral.api.normalizer` | `ApiNormalizer`: completes the data of an object |
| `austral.api.image_normalizer` | `ImageNormalizer`: the address, the size and the crops of an image. With entity-file-bundle |

## Tags

Set automatically with the autoconfiguration.

| Tag | Interface |
|-----|-----------|
| `austral_api.resource` | `Resource\ApiResourceInterface` |
| `austral_api.normalizer_extension` | `Normalizer\ApiNormalizerExtensionInterface` |
| `austral_api.context_initializer` | `Context\ApiContextInitializerInterface` |
| `austral_api.webhook_subject` | `Webhook\WebhookSubjectInterface` |
| `austral_api.webhook_relay` | `Webhook\WebhookRelayInterface` |
| `austral_api.webhook_target_provider` | `Webhook\WebhookTargetProviderInterface` |

## Table and rights

A single table: `austral_api_token`. The token is not in it: only its fingerprint is kept.

| Role | Gives |
|------|-------|
| `ROLE_API_TOKENS`, `ROLE_API_TOKENS_GENERATE`, `ROLE_API_TOKENS_REVOKE` | See, create and revoke the tokens |
| `ROLE_API_EXPLORER` | See the page "Explore the API" |
| `ROLE_API_EXPLORER_CALL` | Try, on the published content |
| `ROLE_API_EXPLORER_PREVIEW` | Try with the drafts |
| `ROLE_API_EXPLORER_DESCRIPTION` | Download `openapi.json` |

At first, only a root account has them.

## Common errors

| You see | Reason |
|------------|--------|
| A page has no `blocks` | The components, or their containers, are not [open to the `api` channel](lire-les-contenus.md#the-blocks) |
| A page answers 404 | It is a draft, protected, or on another site: try with `?domain=` or a [token](previsualisation-et-webhook.md#read-the-drafts) |
| The browser blocks the call (CORS) | The address of the front end is missing from `cors.origins`, or it has a `/` at the end |
| A 401 response | The token is missing, expired or revoked |
| A variable is missing from `/config` | Its "Visible in the API" box is unticked |
| A draft answers 404 | The token only reads the published content |
| The webhook does not arrive | `symfony/http-client` is missing, no address is set, or the worker is stopped |
| The front end keeps an old content | A CDN keeps the response during `shared_max_age` |
