# mcp-bundle

`austral/mcp-bundle` permet à une IA (Claude, ChatGPT…) de lire et de modifier le contenu du site, à la demande d'un utilisateur de l'administration.

MCP (Model Context Protocol) est le protocole qu'utilisent ces IA pour se servir d'outils extérieurs. Le bundle ajoute un serveur MCP au site, à l'adresse `/mcp`. L'IA reste chez l'utilisateur : le projet n'a besoin d'aucune clé d'API.

- Vous choisissez les modules de l'administration ouverts à l'IA. **Aucun ne l'est par défaut.**
- L'IA agit avec les droits de l'utilisateur qui l'a connectée, jamais plus.
- Les valeurs passent par le formulaire du module : mêmes contrôles, mêmes événements.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, première connexion |
| [Ouvrir des modules](modules.md) | Tous | Outils fournis, champs, contenu traduit |
| [Créer un outil](outils.md) | Tous | Action sur un module, outil indépendant |
| [Les jetons personnels](jetons.md) | Tous | Créer, révoquer, « Mon compte » |
| [OAuth](oauth.md) | Tous | Connecter Claude ou ChatGPT sans copier de jeton |
| [Droits et sécurité](securite.md) | Tous | Qui peut quoi, risques, liste de contrôle |
| [Référence](reference.md) | Tous | Configuration, adresse, services, routes, erreurs |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3
- [admin-bundle](../../admin-bundle/fr/README.md) et [security-bundle](../../security-bundle/fr/README.md), installés et réglés

## Installation

### 1. Le bundle

```bash
composer require austral/mcp-bundle
```

Composer peut demander si vous faites confiance au plugin `php-http/discovery`. Il n'est pas nécessaire :

```bash
composer config allow-plugins.php-http/discovery false
```

La recette Symfony Flex d'Austral déclare le bundle, copie ses cinq entités et crée `config/packages/austral_mcp.yaml` et `config/routes/austral_mcp.yaml`.

Sans Flex, faites-le à la main :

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

### 2. Le firewall

Ajoutez ces deux firewalls avant les autres, et cette règle en premier :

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
        # ... vos autres firewalls

    access_control:
        - { path: '^%austral_mcp.path%$', roles: IS_AUTHENTICATED_FULLY }
        # ... vos autres règles
```

`%austral_mcp.path%` est fourni par le bundle : `/mcp` par défaut.

### 3. Les noms de domaine du site

```yaml
# config/packages/framework.yaml
framework:
    trusted_hosts: ['^www\.example\.com$', '^example\.com$']
```

Le serveur construit ses adresses à partir du domaine demandé. Sans cette liste, Symfony accepte n'importe lequel, et [OAuth](oauth.md) reste fermé, sauf sur `localhost`.

### 4. Les tables

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## Première connexion

### 1. Ouvrir un module

Le module `recipes` de l'administration, avec sa liste et son formulaire :

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    modules:
        recipes:
            admin_module: recipes
            description: 'Recettes de cuisine du site.'
```

L'IA dispose alors de trois outils : `recipes_list`, `recipes_get` et `recipes_update`.

### 2. Créer un jeton

```bash
php bin/console austral:mcp:token:create vous@example.com --name="Claude"
```

Le jeton n'est affiché qu'une fois.

### 3. Vérifier

```bash
curl https://www.example.com/mcp \
  -H 'Authorization: Bearer austral_mcp_…' \
  -H 'Content-Type: application/json' \
  -H 'Accept: application/json, text/event-stream' \
  -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'
```

La réponse donne les outils permis à cet utilisateur.

### 4. Connecter l'IA

Avec Claude Code :

```bash
claude mcp add --transport http mon-site https://www.example.com/mcp --header "Authorization: Bearer austral_mcp_…"
```

Demandez ensuite : « Quelles recettes parlent de pommes ? »

Pour les connecteurs de Claude et de ChatGPT, qui ne demandent pas de jeton, activez [OAuth](oauth.md).

> Certaines IA gardent la liste des outils reçue à la connexion. Après un changement de modules ou de droits, déconnectez puis reconnectez le site dans l'IA.

## Dans l'administration

| Endroit | Pour qui | Contenu |
|---------|----------|---------|
| **Mon compte** | Chaque utilisateur | [Ses jetons](jetons.md#dans-mon-compte) et [ses applications connectées](oauth.md#applications-connectées) : créer, révoquer |
| Module **MCP** | Root, ou un groupe choisi | Les jetons et les applications de tous, en lecture seule |

## Place dans Austral

```
admin, security, form, entity  ←  mcp-bundle
```

Aucun autre bundle ne dépend de lui.
