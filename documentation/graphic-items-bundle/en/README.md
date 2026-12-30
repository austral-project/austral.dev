# graphic-items-bundle

`austral/graphic-items-bundle` brings together all the icons of a site: those of Austral, the brand logos, your SVG files and the images added in the back office.

Each icon has a name, `<library>/<name>`. This name is saved in an entity, chosen in a form and shown with a Twig component.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first icon |
| [Show an icon](afficher.md) | Everyone | Twig component, PHP, colors, address of a file |
| [Libraries](bibliotheques.md) | Everyone | Your SVG files, the icons of the back office, a source in PHP |
| [Choose an icon](choisir.md) | Everyone | Form field, list column, firewall |
| [Reference](reference.md) | Everyone | Configuration, routes, services, roles, texts |

## The four libraries

| Library | Example | Content |
|--------------|---------|---------|
| `austral-picto` | `austral-picto/cog` | Icons of design-bundle, more than 450 |
| `simple-icons` | `simple-icons/github` | Brand logos of [Simple Icons](https://simpleicons.org), more than 3,300 |
| Yours | `kitchen/whisk` | A folder of SVG files of the project |
| `custom` | `custom/logo` | SVG files and images added in the back office |

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3.7 or later
- admin-bundle, [installed and built](../../admin-bundle/en/README.md)

## Installation

```bash
composer require austral/graphic-items-bundle
```

The Symfony Flex recipe of Austral registers the bundle, copies the two entities, the configuration and the routes.

### Without Symfony Flex

1. Declare the bundle in `config/bundles.php`, in addition to those of admin-bundle:

   ```php
   return [
       // ...
       Austral\GraphicItemsBundle\AustralGraphicItemsBundle::class => ['all' => true],
   ];
   ```

2. Import the routes, **without a prefix**:

   ```yaml
   # config/routes/austral_graphic_items.yaml
   austral_graphic_items:
       resource: '@AustralGraphicItemsBundle/config/routes.yaml'
   ```

3. Copy the entities `Item` (an icon) and `ItemCategory` (a category):

   ```bash
   mkdir -p src/Entity/Austral/GraphicItemsBundle
   cp vendor/austral/graphic-items-bundle/src/Skeleton/Entity/*.php src/Entity/Austral/GraphicItemsBundle/
   ```

### In every case

1. Create the tables:

   ```bash
   php bin/console doctrine:migrations:diff
   php bin/console doctrine:migrations:migrate
   ```

2. Create the roles of the back office:

   ```bash
   php bin/console austral:admin:roles
   ```

3. Check the [firewall](choisir.md#the-firewall). A project created with the Austral skeleton already has it. Without it, the selection dialog only shows the icons of Austral.

The bundle has no JavaScript: there is nothing to build again.

## First example

A recipe has an icon, chosen in the back office and shown on the site.

### 1. Save the name

```php
// src/Entity/Recipe.php
#[ORM\Column(name: 'picto', type: 'string', length: 255, nullable: true)]
protected ?string $picto = null;

public function getPicto(): ?string
{
  return $this->picto;
}

public function setPicto(?string $picto): self
{
  $this->picto = $picto;

  return $this;
}
```

The entity only keeps the name, for example `kitchen/whisk`.

### 2. Choose it

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\FormBundle\Field\TextField;
use Austral\GraphicItemsBundle\Bridge\Form\GraphicItemField;
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;
use Austral\ListBundle\Column\ValueColumn;

class RecipeAdmin extends Admin
{
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new GraphicItemColumn('picto'))
      ->add(new ValueColumn('title'));
  }

  public function configureFormMapper(FormAdminEvent $event): void
  {
    $event->getMapper()->addFieldset('general')
      ->add(TextField::create('title'))
      ->add(GraphicItemField::create('picto'));
  }
}
```

The declaration of the module is described in [the Admin class](../../admin-bundle/en/classe-admin.md).

### 3. Show it

```twig
<twig:Austral:GraphicItem keyname="{{ recipe.picto }}" size="lg"/>
```

Without a chosen icon, or if the icon no longer exists, nothing is shown.

## Place in Austral

```
design-bundle, entity-file-bundle, admin-bundle  ←  graphic-items-bundle  ←  website-bundle, content-block-bundle
```

website-bundle and content-block-bundle work without it. If it is installed, they offer its icons.
