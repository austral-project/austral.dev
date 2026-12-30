# admin-bundle

`austral/admin-bundle` provides the back office of a Symfony project: login, menu, dashboard, lists, forms and rights.

You declare one **module** per type of content, and you write an **Admin class** that describes its list, its filters and its form. The bundle takes care of the pages, the routes, the saving and the rights.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first module |
| [Modules](modules.md) | Everyone | Declare, arrange and disable modules |
| [The Admin class](classe-admin.md) | Everyone | Complete example, form, query, translated content |
| [The list](liste.md) | Everyone | Edit from the list, sections, sorting, export, variants |
| [Batch actions](actions-en-masse.md) | Everyone | Act on several rows of a list |
| [Edit from the site](modifier-depuis-le-site.md) | Projects with a public site | A button on the page, a short form, without leaving the site |
| [Pages and actions](pages-et-actions.md) | Everyone | A page of your own, a button on an entity |
| [Menu and dashboard](menu-et-tableau-de-bord.md) | Everyone | Order of the menu, tiles, numbers, settings page |
| [Rights](droits.md) | Everyone | Roles, groups, restrictions, rights by object |
| [Login](connexion.md) | Everyone | Forgotten password, link by email, code, passkeys, phone, subdomain |
| [Customize](personnaliser.md) | Developers, bundle authors | Styles, templates, events, modules of a bundle |
| [Reference](reference.md) | Everyone | Configuration, events, services, routes, texts |

Columns, filters and fields have their own documentation: [list-bundle](../../list-bundle/en/colonnes.md), [filter-bundle](../../filter-bundle/en/filtres.md), [form-bundle](../../form-bundle/en/champs.md). So do accounts, groups and the firewall: [security-bundle](../../security-bundle/en/README.md).

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3
- Node.js 22.18 or 24.11 at least, to build the styles and the scripts

## Installation

### 1. The bundle

```bash
composer require austral/admin-bundle
```

With Symfony Flex and the Austral recipes, the bundles are declared and these files are copied: `config/packages/austral_admin.yaml`, `config/routes/austral_admin.yaml`, `package.json` and `webpack.config.mjs`. The entities `User`, `Group` and `Role` come from [security-bundle](../../security-bundle/en/README.md#installation).

Without Flex, declare the bundles in `config/bundles.php`:

```php
return [
    // ...
    Symfony\Bundle\SecurityBundle\SecurityBundle::class => ['all' => true],
    Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
    Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
    Austral\HttpBundle\AustralHttpBundle::class => ['all' => true],
    Austral\EntityFileBundle\AustralEntityFileBundle::class => ['all' => true],
    Austral\FormBundle\AustralFormBundle::class => ['all' => true],
    Austral\ListBundle\AustralListBundle::class => ['all' => true],
    Austral\FilterBundle\AustralFilterBundle::class => ['all' => true],
    Austral\SecurityBundle\AustralSecurityBundle::class => ['all' => true],
    Austral\DesignBundle\AustralDesignBundle::class => ['all' => true],
    Austral\AdminBundle\AustralAdminBundle::class => ['all' => true],
];
```

Then import the routes:

```yaml
# config/routes/austral_admin.yaml
austral_admin:
    resource: .
    type: austral_admin
```

Your classes `User`, `Group` and `Role`, the provider `austral_security_user` and the hashing of the passwords are set up with security-bundle: see [Without Symfony Flex](../../security-bundle/en/README.md#without-symfony-flex).

### 2. The firewall

It goes in the `security.yaml` of the project, and must be named `austral_admin`. Place it before your main firewall:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            pattern: ^%austral_admin.path%
            lazy: true
            provider: austral_security_user
            user_checker: austral.security.user_checker
            form_login:
                login_path: austral_admin_security_login
                check_path: austral_admin_security_login
                default_target_path: austral_admin_index
                enable_csrf: true
            login_throttling:
                max_attempts: 5
                interval: '15 minutes'
            remember_me:
                secret: '%kernel.secret%'
                lifetime: 604800
                signature_properties: [ password, isActive ]
            logout:
                path: austral_admin_security_logout
                target: austral_admin_security_login

    access_control:
        - { path: '^%austral_admin.path%/(login|logout|password)', roles: PUBLIC_ACCESS }
        - { path: '^%austral_admin.path%', roles: ROLE_ADMIN_ACCESS }
```

Symfony applies the first access rule that matches: keep this order. `%austral_admin.path%` is provided by the bundle. The details are in [Firewall and login](../../security-bundle/en/connexion.md#the-firewall-of-the-back-office).

### 3. The database

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

### 4. The styles and the scripts

The bundle ships no compiled file: your project builds them.

```bash
npm install
npm run build     # npm run watch during development
```

Without Flex, the [details of the build](personnaliser.md#build-the-styles-and-the-scripts) give the two files to write.

> Without this step, each page stops on "The build of the administration is missing".

### 5. The first user

```bash
php bin/console austral:security:user --email=you@example.com --root --create
```

The command asks for the password. A **root** user has every right. The other options are in [security-bundle](../../security-bundle/en/utilisateurs.md#on-the-command-line). Then open `/austral-admin`.

## First module

You need an entity and its entity manager. The [first example of entity-bundle](../../entity-bundle/en/README.md#first-example) shows how to write them. Here we use `App\Entity\Recipe` and `App\EntityManager\RecipeEntityManager`.

### 1. The Admin class

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Field;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ValueColumn;

final class RecipeAdmin extends Admin
{
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new ValueColumn('title'))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['title', 'content']]));
  }

  public function configureFormMapper(FormAdminEvent $event): void
  {
    $event->getMapper()->addFieldset('recipe', 'fieldset.recipe')
      ->add(Field\TextField::create('title', ['required' => true]))
      ->add(Field\TextareaField::create('content'));
  }
}
```

### 2. The module

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    name: My recipes
    modules:
        recipes:
            name:           Recipes
            picto:          austral-picto/book
            class:          App\Admin\RecipeAdmin
            entity_manager: App\EntityManager\RecipeEntityManager
            entity:         App\Entity\Recipe
```

### 3. The texts

Every text of the back office is in the `austral` domain:

```yaml
# translations/austral.en.yaml
pages:
  names:
    recipes:
      singular: Recipe
      plural: Recipes
fieldset:
  recipe: The recipe
fields:
  title:
    entitled: Titre
  content:
    entitled: Method
  updated:
    entitled: Updated on
```

The order of the rows is chosen in [the query](classe-admin.md#the-query): without it, the list is sorted by `id`.

The module is ready: menu, list, search, creation, editing, duplication and deletion, each one with its confirmation and its CSRF token when needed.

> `austral/maker-bundle` can generate everything: `php bin/console austral:make:entity Recipe --admin`, or `austral:make:admin Recipe` for an entity that exists.

## Place in Austral

```
http, entity, form, list, filter, security, design  ←  admin-bundle  ←  seo-bundle, log-bundle, email-bundle…
```

admin-bundle works without the bundles on the right. When they are installed, they add their modules themselves.
