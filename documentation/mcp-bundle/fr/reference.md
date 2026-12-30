# Référence

[Sommaire](README.md)

## Configuration

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    path: /mcp                      # adresse du serveur
    host: ~                         # domaine du serveur, tous par défaut
    modules: {}                     # voir « Ouvrir des modules »
    #   recipes:
    #       admin_module: recipes   # obligatoire
    #       description: ~
    #       actions: { list: true, get: true, update: true }
    #       fields: { exclude: [], descriptions: {} }
    #       extra_actions: {}
    oauth:
        enabled: false              # true dans la recette
        access_token_lifetime: 3600
        refresh_token_lifetime: 2592000
        code_lifetime: 60
        allowed_redirect_hosts: [ claude.ai, chatgpt.com, localhost, 127.0.0.1 ]
        purge:
            unused_client_days: 30  # 1 à 365
    entities:
        access_token: App\Entity\Austral\McpBundle\McpAccessToken
        oauth_client: App\Entity\Austral\McpBundle\McpOAuthClient
        oauth_authorization: App\Entity\Austral\McpBundle\McpOAuthAuthorization
        oauth_code: App\Entity\Austral\McpBundle\McpOAuthCode
        oauth_token: App\Entity\Austral\McpBundle\McpOAuthToken
```

Paramètres du conteneur, à utiliser dans `security.yaml` : `%austral_mcp.path%` et `%austral_mcp.host%` (vide sans domaine).

## Changer l'adresse

```yaml
austral_mcp:
    path: /ia/mcp
```

Lettres, chiffres, `/`, `_` et `-`, sans `/` à la fin. L'adresse doit être en dehors de celle de l'administration, sauf si les deux ont des domaines différents.

### Un sous-domaine

```yaml
austral_mcp:
    host: mcp.example.com
```

1. Ajoutez ce domaine à `framework.trusted_hosts`.
2. Ajoutez `host: '%austral_mcp.host%'` aux deux firewalls et à la règle d'accès :

```yaml
security:
    firewalls:
        austral_mcp_oauth:
            pattern: ^(%austral_mcp.path%/oauth/|/\.well-known/oauth-)
            host: '%austral_mcp.host%'
            security: false
        austral_mcp:
            pattern: ^%austral_mcp.path%$
            host: '%austral_mcp.host%'
            # ... la suite ne change pas
    access_control:
        - { path: '^%austral_mcp.path%$', host: '%austral_mcp.host%', roles: IS_AUTHENTICATED_FULLY }
```

Le serveur et OAuth ne répondent plus que sur ce domaine. « Mon compte » et la page d'accord restent sur celui de l'administration. Si l'administration a son propre domaine (`austral_admin.host`) et qu'OAuth est actif, `austral_mcp.host` est obligatoire.

> Après un changement d'adresse ou de domaine, les applications OAuth sont à reconnecter. Les jetons personnels marchent encore, à la nouvelle adresse.

## Commandes

| Commande | Rôle |
|----------|------|
| `austral:mcp:token:create <compte>` | Créer un jeton : `--name`, `--days` |
| `austral:mcp:token:list [<compte>]` | Lister les jetons |
| `austral:mcp:token:revoke <id>` | Révoquer un jeton |
| `austral:mcp:oauth:purge` | Nettoyer OAuth, chaque jour |

## Routes

| Nom | Adresse | Méthodes |
|-----|---------|----------|
| `austral_mcp` | `/mcp` | Toutes ; le serveur répond 405 à `GET` |
| `austral_mcp_oauth_protected_resource` | `/.well-known/oauth-protected-resource/mcp` | GET |
| `austral_mcp_oauth_protected_resource_root` | `/.well-known/oauth-protected-resource` | GET |
| `austral_mcp_oauth_authorization_server` | `/.well-known/oauth-authorization-server` | GET |
| `austral_mcp_oauth_register` | `/mcp/oauth/register` | POST |
| `austral_mcp_oauth_token` | `/mcp/oauth/token` | POST |
| `austral_mcp_oauth_revoke` | `/mcp/oauth/revoke` | POST |
| `austral_mcp_oauth_authorize` | `/austral-admin/mcp/authorize` | GET, POST |
| `austral_mcp_admin_token_create` | `/austral-admin/me/mcp-tokens` | POST |
| `austral_mcp_admin_token_revoke` | `/austral-admin/me/mcp-tokens/{id}/revoke` | POST |
| `austral_mcp_admin_token_delete` | `/austral-admin/me/mcp-tokens/{id}/delete` | POST |
| `austral_mcp_admin_application_revoke` | `/austral-admin/me/mcp-applications/{id}/revoke` | POST |

## Services

| Alias public | Rôle |
|--------------|------|
| `austral.mcp.token_handler` | Accepte les jetons personnels et OAuth |
| `austral.mcp.access_token_handler` | Accepte les jetons personnels seulement |
| `austral.mcp.authentication_entry_point` | Réponse 401, avec les informations pour se connecter |

| Interface, classe (`Austral\McpBundle\…`) | Rôle |
|-------------------------------------------|------|
| `Module\Action\McpModuleActionInterface` | Action d'un module |
| `Tool\McpToolInterface`, `Tool\McpReadOnlyToolInterface` | Outil, tag `austral.mcp.tool` |
| `Exception\McpToolException` | Erreur envoyée à l'IA |
| `Security\AccessTokenIssuer` | Créer et révoquer un jeton |

Le bundle écoute `SecurityEvents::PASSWORD_RESET` pour révoquer les accès du compte. Si les entités existent dans le projet, leurs tables doivent exister aussi, même sans OAuth.

Il n'émet pas d'événement. Une modification déclenche ceux du [formulaire de l'administration](../../admin-bundle/fr/reference.md) et de l'entity manager.

## Modules et rôles

| Module | Clé | Rôle |
|--------|-----|------|
| MCP | `mcp` | `ROLE_MCP` |
| MCP > Jetons MCP | `mcp/tokens` | `ROLE_MCP_TOKENS` |
| MCP > Applications connectées | `mcp/applications` | `ROLE_MCP_APPLICATIONS` |

Créez ces rôles avec `php bin/console austral:admin:roles`.

## Templates

À remplacer dans `templates/bundles/AustralMcpBundle/admin/` :

| Fichier | Contenu |
|---------|---------|
| `account.html.twig` | Les blocs de « Mon compte » |
| `token-created.html.twig` | Le jeton créé |
| `oauth-authorize.html.twig` | La page d'accord |

## Textes

Domaine `austral`, en français et en anglais : `mcp.tokens.*`, `mcp.oauth.*`, `mcp.tools.*` (description des outils), `mcp.fields.*` et `mcp.errors.*`. Changez-en un dans `translations/austral.fr.yaml` de votre projet.

## Erreurs fréquentes

| Ce que vous voyez | Cause |
|-------------------|-------|
| 401 avec un jeton récent | Compte désactivé, ou en-tête `Authorization` retiré par le serveur web |
| 302 vers une page de connexion | Le firewall `austral_mcp` est après un autre qui prend `/mcp` |
| 404 sur `/.well-known/oauth-…` | OAuth désactivé, pas de HTTPS, ou `trusted_hosts` absent |
| 400 « Untrusted Host » | Le domaine manque dans `trusted_hosts` |
| La liste des outils est vide | Aucun module ouvert, ou aucun droit sur ces modules |
| Un nouvel outil n'apparaît pas | L'IA garde l'ancienne liste : reconnectez le site |
| `The MCP module "…" references the admin module "…", which does not exist.` | `admin_module` est le chemin du module, avec ses parents |
| `The path of the MCP server … must be outside of the path of the admin` | Choisissez un autre `path`, ou un `host` |
| `The admin has its own host … define the host of the MCP server` | Réglez `austral_mcp.host` |

## Limites

- Pas de création ni de suppression d'élément, pas de création de traduction.
- Pas de fichiers, de collections ni de sous-formulaires.
- Pas de module avec variantes.
- Pas de session : chaque demande porte son jeton.
