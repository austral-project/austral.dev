# website-bundle

`austral/website-bundle` shows the public site of an Austral project.

It provides the pages, as a tree, their address and their display. It adds a hero banner, variables that can be used in all the texts, the social networks of the site and the error pages.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first page |
| [Pages](pages.md) | Everyone | Tree, homepage, templates, creation in PHP, drafts, copy, deletion |
| [Show a page](affichage.md) | Everyone | Templates, handler, routes of the project, error pages |
| [Blocks, hero banner and menus](blocs-et-menus.md) | Everyone | Content areas, hero banner, navigation, subpages |
| [Site settings](reglages-du-site.md) | Everyone | `%telephone%` variables, social networks |
| [Languages and domains](langues-et-domaines.md) | Everyone | Site in several languages, several sites |
| [The back office](administration.md) | Users of the back office | Modules, forms, rights |
| [Extend](etendre.md) | Developers, authors of bundles | Your entities under a page, their hero banner, several handlers |
| [Reference](reference.md) | Everyone | Configuration, services, routes, events, common errors |

## The bundles that work together

website-bundle brings several bundles together. Each one has its documentation:

| Need | Bundle |
|--------|--------|
| Addresses, links, tags of the `<head>`, sitemap, redirections, protected pages | [seo-bundle](../../seo-bundle/en/README.md) |
| Content of the pages, menus, reusable fragments | [content-block-bundle](../../content-block-bundle/en/README.md) |
| Several sites, one domain per language | [domain-bundle](../../domain-bundle/en/README.md) |
| Management interface | [admin-bundle](../../admin-bundle/en/README.md) |

## Requirements

- PHP 8.4 or later
- Symfony 7.4, Doctrine ORM 3

Composer installs the other Austral bundles, back office included. First install the back office by following [its documentation](../../admin-bundle/en/README.md#installation).

## Installation

### 1. The bundle

```bash
composer require austral/website-bundle
```

With the Austral recipes, Symfony Flex:

- declares the bundle;
- creates `config/packages/austral_website.yaml`, with a hero banner on each page;
- creates seven entities in `src/Entity/Austral/WebsiteBundle/` and a handler in `src/Handler/WebsiteHandler.php`;
- adds the import of the routes at the end of `config/routes.yaml`.

Without Flex, declare the bundle after [those it depends on](../../seo-bundle/en/README.md#installation):

```php
// config/bundles.php
return [
    // ...
    Austral\SeoBundle\AustralSeoBundle::class => ['all' => true],
    Austral\DomainBundle\AustralDomainBundle::class => ['all' => true],
    Austral\ContentBlockBundle\AustralContentBlockBundle::class => ['all' => true],
    Austral\WebsiteBundle\AustralWebsiteBundle::class => ['all' => true],
];
```

Then write [the entities](#the-entities-without-flex).

### 2. The routes

```yaml
# config/routes.yaml, at the very end
austral_website:
    resource: '@AustralWebsiteBundle/config/routes.yaml'
```

> **Leave this import last**, after all your routes, and never in `config/routes/`. The route `/{slug}` takes all the remaining paths: a route declared after it would never be called.

### 3. The database

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
php bin/console austral:website:hero-banner
php bin/console austral:admin:roles
```

The third command creates the component of the [hero banner](blocs-et-menus.md#the-hero-banner). The last one creates the roles of the back office.

> Do you come from Austral 3.1? First read `UPGRADE-4.0.md`, at the root of the bundle.

## First page

### 1. Give a template

The template provided is empty. Give yours:

```yaml
# config/packages/austral_website.yaml
austral_website:
    templates:
        default: { path: 'website/page.html.twig' }
```

Keep the rest of the file created by Flex.

### 2. Write it

```twig
{# templates/base.html.twig #}
<!DOCTYPE html>
<html lang="{{ app.request.locale }}">
  <head>
    <meta charset="UTF-8">
    <twig:Austral:SeoHead />
  </head>
  <body>
    <main>{% block body %}{% endblock %}</main>
  </body>
</html>
```

```twig
{# templates/website/page.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
  {% set hero %}{{ austral_content_block(currentPage, 'hero') }}{% endset %}
  {{ hero }}
  {% if hero is empty %}<h1>{{ currentPage.refH1OrDefault }}</h1>{% endif %}
  {{ austral_content_block(currentPage) }}
{% endblock %}
```

- `currentPage` is the requested page.
- The hero banner already shows the title. The `<h1>` is only used for the pages without a hero banner.
- `austral_content_block()` shows the blocks typed in the back office.

### 3. Create the pages

In the back office, open **Pages**, with a `ROLE_ROOT` user:

1. Add a "Home" page and tick "Is home page".
2. Add a "Recipes" page. The homepage is its parent.

Open `/`, then `/recipes`.

> The first page is always the homepage, and only `ROLE_ROOT` can create it. Before it, any other page is refused, because it has no parent.

You can also [create them with a command](pages.md#create-pages-in-php).

## The entities, without Flex

The classes of the bundle are abstract. Write your seven in `src/Entity/Austral/WebsiteBundle/`:

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\WebsiteBundle;

use Austral\ContentBlockBundle\Attribute\ContentBlockTarget;
use Austral\WebsiteBundle\Entity\Page as BasePage;
use Austral\WebsiteBundle\Repository\PageRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @extends BasePage<object>
 */
#[ORM\Table(name: 'austral_website_page')]
#[ORM\Entity(repositoryClass: PageRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ContentBlockTarget(label: 'pages.names.pagesManage.singular', object: true, link: true, orderBy: 'position')]
class Page extends BasePage
{
  public function getTranslateClassname(): string
  {
    return PageTranslate::class;
  }
}
```

The others follow the same form, without `#[ContentBlockTarget]`:

| Class | Table | Repository of the bundle | `getTranslateClassname()` |
|--------|-------|----------------------|---------------------------|
| `Page` | `austral_website_page` | `PageRepository` | `PageTranslate` |
| `PageTranslate` | `austral_website_page_translate` | `PageTranslateRepository` | |
| `Config` | `austral_website_config` | `ConfigRepository` | `ConfigTranslate` |
| `ConfigTranslate` | `austral_website_config_translate` | `ConfigTranslateRepository` | |
| `ConfigValueByDomain` | `austral_website_config_value_by_domain` | `ConfigValueByDomainRepository` | |
| `SocialNetwork` | `austral_social_network` | `SocialNetworkRepository` | `SocialNetworkTranslate` |
| `SocialNetworkTranslate` | `austral_social_network_translate` | `SocialNetworkTranslateRepository` | |

For other class names, see the [reference](reference.md#your-own-entity-classes).

## Before going live

- [ ] A page with the keyname `error-404` and a page with the keyname `error`: [Error pages](affichage.md#error-pages).
- [ ] The checklist of [seo-bundle](../../seo-bundle/en/README.md#before-going-live): environment, trusted hosts and proxies.
- [ ] The security policy of the site, in [http-bundle](../../http-bundle/en/securite.md#the-content-security-policy).

## Place in Austral

```
seo-bundle, domain-bundle, content-block-bundle  ←  website-bundle
```

graphic-items-bundle is optional: it adds the icons of its library to the social networks.
