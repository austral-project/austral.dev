# Reference

[Contents](README.md)

## Configuration

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    path: /mcp                      # address of the server
    host: ~                         # domain of the server, all of them by default
    modules: {}                     # see "Open modules"
    #   recipes:
    #       admin_module: recipes   # obligatoire
    #       description: ~
    #       actions: { list: true, get: true, update: true }
    #       fields: { exclude: [], descriptions: {} }
    #       extra_actions: {}
    oauth:
        enabled: false              # true in the recipe
        access_token_lifetime: 3600
        refresh_token_lifetime: 2592000
        code_lifetime: 60
        allowed_redirect_hosts: [ claude.ai, chatgpt.com, localhost, 127.0.0.1 ]
        purge:
            unused_client_days: 30  # 1 to 365
    entities:
        access_token: App\Entity\Austral\McpBundle\McpAccessToken
        oauth_client: App\Entity\Austral\McpBundle\McpOAuthClient
        oauth_authorization: App\Entity\Austral\McpBundle\McpOAuthAuthorization
        oauth_code: App\Entity\Austral\McpBundle\McpOAuthCode
        oauth_token: App\Entity\Austral\McpBundle\McpOAuthToken
```

Container parameters, to use in `security.yaml`: `%austral_mcp.path%` and `%austral_mcp.host%` (empty without a domain).

## Change the address

```yaml
austral_mcp:
    path: /ia/mcp
```

Letters, digits, `/`, `_` and `-`, without a `/` at the end. The address must be outside the one of the back office, unless both have different domains.

### A subdomain

```yaml
austral_mcp:
    host: mcp.example.com
```

1. Add this domain to `framework.trusted_hosts`.
2. Add `host: '%austral_mcp.host%'` to the two firewalls and to the access rule:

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
            # ... the rest does not change
    access_control:
        - { path: '^%austral_mcp.path%$', host: '%austral_mcp.host%', roles: IS_AUTHENTICATED_FULLY }
```

The server and OAuth then only answer on this domain. "My account" and the consent page stay on the one of the back office. If the back office has its own domain (`austral_admin.host`) and OAuth is active, `austral_mcp.host` is required.

> After a change of address or domain, the OAuth applications have to be reconnected. The personal tokens still work, at the new address.

## Commands

| Command | Role |
|----------|------|
| `austral:mcp:token:create <account>` | Create a token: `--name`, `--days` |
| `austral:mcp:token:list [<account>]` | List the tokens |
| `austral:mcp:token:revoke <id>` | Revoke a token |
| `austral:mcp:oauth:purge` | Clean up OAuth, every day |

## Routes

| Name | Address | Methods |
|-----|---------|----------|
| `austral_mcp` | `/mcp` | All of them; the server answers 405 to `GET` |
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

| Public alias | Role |
|--------------|------|
| `austral.mcp.token_handler` | Accepts the personal tokens and OAuth |
| `austral.mcp.access_token_handler` | Only accepts the personal tokens |
| `austral.mcp.authentication_entry_point` | 401 response, with the information to sign in |

| Interface, class (`Austral\McpBundle\…`) | Role |
|-------------------------------------------|------|
| `Module\Action\McpModuleActionInterface` | Action of a module |
| `Tool\McpToolInterface`, `Tool\McpReadOnlyToolInterface` | Tool, tag `austral.mcp.tool` |
| `Exception\McpToolException` | Error sent to the AI |
| `Security\AccessTokenIssuer` | Create and revoke a token |

The bundle listens to `SecurityEvents::PASSWORD_RESET` to revoke the accesses of the account. If the entities exist in the project, their tables must exist too, even without OAuth.

It dispatches no event. A change triggers those of the [form of the back office](../../admin-bundle/en/reference.md) and of the entity manager.

## Modules and roles

| Module | Key | Role |
|--------|-----|------|
| MCP | `mcp` | `ROLE_MCP` |
| MCP > MCP tokens | `mcp/tokens` | `ROLE_MCP_TOKENS` |
| MCP > Connected applications | `mcp/applications` | `ROLE_MCP_APPLICATIONS` |

Create these roles with `php bin/console austral:admin:roles`.

## Templates

To replace in `templates/bundles/AustralMcpBundle/admin/`:

| File | Content |
|---------|---------|
| `account.html.twig` | The blocks of "My account" |
| `token-created.html.twig` | The token created |
| `oauth-authorize.html.twig` | The consent page |

## Texts

Domain `austral`, in French and in English: `mcp.tokens.*`, `mcp.oauth.*`, `mcp.tools.*` (description of the tools), `mcp.fields.*` and `mcp.errors.*`. Change one in `translations/austral.en.yaml` of your project.

## Common errors

| What you see | Cause |
|-------------------|-------|
| 401 with a recent token | Disabled account, or `Authorization` header removed by the web server |
| 302 to a login page | The `austral_mcp` firewall comes after another one that takes `/mcp` |
| 404 on `/.well-known/oauth-…` | OAuth disabled, no HTTPS, or `trusted_hosts` missing |
| 400 "Untrusted Host" | The domain is missing from `trusted_hosts` |
| The list of the tools is empty | No open module, or no right on these modules |
| A new tool does not appear | The AI keeps the old list: reconnect the site |
| `The MCP module "…" references the admin module "…", which does not exist.` | `admin_module` is the path of the module, with its parents |
| `The path of the MCP server … must be outside of the path of the admin` | Choose another `path`, or a `host` |
| `The admin has its own host … define the host of the MCP server` | Set `austral_mcp.host` |

## Limits

- No creation or deletion of an item, no creation of a translation.
- No files, collections or subforms.
- No module with variants.
- No session: each request carries its token.
