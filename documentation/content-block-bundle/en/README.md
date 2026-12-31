# content-block-bundle

`austral/content-block-bundle` lets you compose a page with blocks: title, text, image, columns, list of articles…

You describe **components** in the back office and you write their Twig template. The editors then assemble the blocks in a visual editor, without touching the code. The bundle also manages the reusable fragments and the menus of the site.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, vocabulary, first page of blocks |
| [The editor in your forms](editeur.md) | Everyone | Areas, limits of an area, blocks by language |
| [Components](composants.md) | Everyone | Containers, variants, styles, columns, placement rules |
| [Fields](champs.md) | Everyone | All the types of fields, their options and their values |
| [Templates](templates.md) | Everyone | Write a template, channels, cache |
| [Libraries and navigations](bibliotheques-et-navigations.md) | Everyone | Reusable fragments, menus, languages and domains |
| [Data and links](donnees-et-liens.md) | Everyone | Dynamic blocks, objects, internal links, structured data |
| [The back office](administration.md) | Everyone | Modules, roles, use of the editor, preview |
| [Content in PHP](contenu-en-php.md) | Developers | Install components, create blocks, duplicate, delete |
| [Blocks and AI](blocs-et-ia.md) | Projects with mcp-bundle | Let an AI read and compose the pages |
| [Extend](etendre.md) | Authors of bundles and themes | Create a field type, its form, a group of links |
| [Reference](reference.md) | Everyone | Configuration, Twig, services, exceptions, texts |

## The vocabulary

| Word | Meaning |
|-----|------|
| **Component** | The model of a block: its fields, its styles, its template. `EditorComponent` entity |
| **Block** | A copy of a component placed in a page, with its values. `Component` entity |
| **Area** | The place of a page that receives blocks. `master` always exists |
| **Container** | A component of the first level. An area only contains containers, which contain the blocks |
| **Layout block** | A block with **slots** that receive other blocks, such as two columns |
| **Library** | A reusable group of blocks |
| **Navigation** | A menu, made of blocks |
| **Owner** | The entity that has blocks: a recipe, a page |

```
Recipe
└── area "master"
    └── container "section"
        ├── block "intro"
        └── layout block "columns"
            ├── slot "left"  → blocks
            └── slot "right" → blocks
```

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3.7 or later
- admin-bundle, and Node.js to build the back office

## Installation

### 1. The bundle

```bash
composer require austral/content-block-bundle
```

With Symfony Flex and the Austral recipes, the bundle is declared, and eight entities and `config/packages/austral_content_block.yaml` are copied.

Without Flex:

1. Declare the bundle in `config/bundles.php`, after those of admin-bundle:

   ```php
   return [
       // ...
       Austral\EntityTranslateBundle\AustralEntityTranslateBundle::class => ['all' => true],
       Austral\CacheBundle\AustralCacheBundle::class => ['all' => true],
       Austral\ContentBlockBundle\AustralContentBlockBundle::class => ['all' => true],
   ];
   ```

2. Copy the classes of `vendor/austral/content-block-bundle/src/Skeleton/Entity/` to `src/Entity/Austral/ContentBlockBundle/`. They already have the right namespace.

> Keep `auto_mapping: true` in `doctrine.orm`, as the Doctrine recipe does. Without it, the index of the blocks and the uniqueness of the keynames are missing in the database.

### 2. The database

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

> Do you come from Austral 3.1? Do not run these commands: first follow `UPGRADE-4.0.md`, at the root of the bundle. The data are converted by upgrade-bundle before the migration.

### 3. The back office

```bash
npm run build
php bin/console austral:admin:roles
```

The first command adds the editor to the scripts of the back office. There is nothing to write in `webpack.config.mjs`.

## First page of blocks

### 1. The entity

It implements `ComponentsInterface` with a trait. For a new entity, [maker-bundle](../../maker-bundle/en/entite.md#an-entity-with-blocks) writes it for you.

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RecipeRepository;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\ContentBlockBundle\Entity\Traits\EntityComponentsTrait;
use Austral\EntityBundle\Entity\Entity;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * @extends Entity<object>
 */
#[ORM\Table(name: 'app_recipe')]
#[ORM\Entity(repositoryClass: RecipeRepository::class)]
class Recipe extends Entity implements ComponentsInterface
{
  use EntityComponentsTrait;

  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  #[ORM\Column(name: 'title', type: 'string', length: 255)]
  protected string $title = '';

  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  public function __toString(): string
  {
    return $this->title;
  }

  public function getTitle(): string
  {
    return $this->title;
  }

  public function setTitle(string $title): self
  {
    $this->title = $title;

    return $this;
  }
}
```

The trait adds the `components_updated` column. Create the migration.

### 2. The editor

In the Admin class of the recipe:

```php
use Austral\ContentBlockBundle\Bridge\Admin\Form\ContentBlockField;

public function configureFormMapper(FormAdminEvent $event): void
{
  $mapper = $event->getMapper();
  $mapper->addFieldset('recipe', 'fieldset.recipe')
    ->add(TextField::create('title', ['required' => true]));
  $mapper->addFieldset('content', 'fieldset.content')
    ->add(ContentBlockField::create('master'));
}
```

### 3. The components

In the back office, open "Content blocks", then "Component editors". Create:

| Setting | First component | Second component |
|---------|-------------------|------------------|
| Name | Section | Introduction |
| Keyname | `section` | `intro` |
| Category | Containers | Texts |
| Container | Yes | No |
| "Website" template | `section/section.html.twig` | `intro/intro.html.twig` |
| Fields | None | `title` (Title), `text` (Rich text) |

A [command of your project](contenu-en-php.md#install-components) can also create them.

### 4. The templates

They are in `templates/content-block/`:

```twig
{# templates/content-block/section/section.html.twig #}
<section{% if anchor %} id="{{ anchor }}"{% endif %} class="{{ ('section ' ~ classes)|trim }}">
  {{ content }}
</section>
```

```twig
{# templates/content-block/intro/intro.html.twig #}
<div class="{{ ('intro ' ~ classes)|trim }}">
  {% if values.title %}
    <{{ values.title.tag }}>{{ values.title.text }}</{{ values.title.tag }}>
  {% endif %}
  {{ values.text|austral_content_block_wysiwyg }}
</div>
```

### 5. The display

```twig
{# templates/recipe/show.html.twig #}
<h1>{{ recipe.title }}</h1>
{{ austral_content_block(recipe) }}
```

Open a recipe in the back office, add a section, then an introduction inside it. The site shows:

```html
<h1>Pancakes</h1>
<div class="content-block-area content-block-area--master"><section class="section">
  <div class="intro">
    <h2>The batter</h2>
    <p>Mix the flour and the eggs.</p>
  </div>
</section></div>
```

## Nothing is shown?

| Possible cause | Where to look |
|----------------|-------------|
| The component has no template for this channel | Record of the component, "Templates" |
| The template does not exist or its path is refused | Log, and an HTML comment with `kernel.debug` |
| The block, the component or the translation is disabled | Their switch |
| The library or the navigation is on another domain | [The domains](bibliotheques-et-navigations.md#with-several-domains) |

## Place in Austral

```
entity, entity-file, entity-translate, cache, form, list, filter, design, admin  ←  content-block-bundle  ←  website-bundle
```

Three optional bundles are recognized as soon as they are installed:

| Bundle | What it brings |
|--------|------------------|
| domain-bundle | Libraries and navigations by domain |
| graphic-items-bundle | Field type `graphicItem`, icon of the components and of the buttons |
| seo-bundle | Addresses of the internal links, FAQ and lists in the structured data |
