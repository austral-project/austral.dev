# mcp-bundle

`austral/mcp-bundle` lets an AI (Claude, ChatGPT…) read and change the content of the site, at the request of a user of the back office.

MCP (Model Context Protocol) is the protocol these AIs use to work with external tools. The bundle adds an MCP server to the site, at the address `/mcp`. The AI stays on the side of the user: the project needs no API key.

- You choose the modules of the back office that are open to the AI. **None is by default.**
- The AI acts with the rights of the user who connected it, never more.
- The values go through the form of the module: same checks, same events.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first connection |
| [Open modules](modules.md) | Everyone | Tools provided, fields, translated content |
| [Create a tool](outils.md) | Everyone | Action on a module, independent tool |
| [Personal tokens](jetons.md) | Everyone | Create, revoke, "My account" |
| [OAuth](oauth.md) | Everyone | Connect Claude or ChatGPT without copying a token |
| [Rights and security](securite.md) | Everyone | Who can do what, risks, checklist |
| [Reference](reference.md) | Everyone | Configuration, address, services, routes, errors |

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3
- [admin-bundle](../../admin-bundle/en/README.md) and [security-bundle](../../security-bundle/en/README.md), installed and set up

## Installation

### 1. The bundle

```bash
composer require austral/mcp-bundle
```

Composer may ask whether you trust the plugin `php-http/discovery`. It is not needed:

```bash
composer config allow-plugins.php-http/discovery false
```

The Symfony Flex recipe of Austral declares the bundle, copies its five entities and creates `config/packages/austral_mcp.yaml` and `config/routes/austral_mcp.yaml`.

Without Flex, do it by hand:

```php
// config/bundles.php
Austral\McpBundle\AustralMcpBundle::class => ['all' => true],
```

```yaml
# config/routes/austral_mcp.yaml
austral_mcp:
    resource: '@AustralMcpBundle/config/routes.yaml'
```

```bash
mkdir -p src/Entity/Austral/McpBundle
cp vendor/austral/mcp-bundle/src/Skeleton/Entity/*.php src/Entity/Austral/McpBundle/
```

### 2. The firewall

Add these two firewalls before the others, and this rule first:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_mcp_oauth:
            pattern: ^(%austral_mcp.path%/oauth/|/\.well-known/oauth-)
            security: false
        austral_mcp:
            pattern: ^%austral_mcp.path%$
            stateless: true
            provider: austral_security_user
            user_checker: austral.security.user_checker
            entry_point: austral.mcp.authentication_entry_point
            access_token:
                token_handler: austral.mcp.token_handler
                failure_handler: austral.mcp.authentication_entry_point
        # ... your other firewalls

    access_control:
        - { path: '^%austral_mcp.path%$', roles: IS_AUTHENTICATED_FULLY }
        # ... your other rules
```

`%austral_mcp.path%` is provided by the bundle: `/mcp` by default.

### 3. The domain names of the site

```yaml
# config/packages/framework.yaml
framework:
    trusted_hosts: ['^www\.example\.com$', '^example\.com$']
```

The server builds its addresses from the requested domain. Without this list, Symfony accepts any of them, and [OAuth](oauth.md) stays closed, except on `localhost`.

### 4. The tables

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## First connection

### 1. Open a module

The `recipes` module of the back office, with its list and its form:

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    modules:
        recipes:
            admin_module: recipes
            description: 'Cooking recipes of the site.'
```

The AI then has three tools: `recipes_list`, `recipes_get` and `recipes_update`.

### 2. Create a token

```bash
php bin/console austral:mcp:token:create you@example.com --name="Claude"
```

The token is shown only once.

### 3. Check

```bash
curl https://www.example.com/mcp \
  -H 'Authorization: Bearer austral_mcp_…' \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json, text/event-stream' \
  -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'
```

The response gives the tools allowed for this user.

### 4. Connect the AI

With Claude Code:

```bash
claude mcp add --transport http my-site https://www.example.com/mcp --header "Authorization: Bearer austral_mcp_…"
```

Then ask: "Which recipes are about apples?"

For the connectors of Claude and ChatGPT, which do not ask for a token, enable [OAuth](oauth.md).

> Some AIs keep the list of the tools received at the connection. After a change of modules or rights, disconnect then reconnect the site in the AI.

## In the back office

| Place | For whom | Content |
|---------|----------|---------|
| **My account** | Each user | [Their tokens](jetons.md#in-my-account) and [their connected applications](oauth.md#connected-applications): create, revoke |
| **MCP** module | Root, or a chosen group | The tokens and the applications of everyone, read-only |

## Place in Austral

```
admin, security, form, entity  ←  mcp-bundle
```

No other bundle depends on it.
