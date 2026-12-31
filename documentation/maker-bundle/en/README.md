# maker-bundle

`austral/maker-bundle` writes the starting code of an Austral content: its entity, then its back office module.

It adds two commands to the [MakerBundle of Symfony](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html). The generated code is yours: you change it freely, it no longer depends on the bundle.

| Command | What it creates |
|----------|-----------------|
| `austral:make:entity` | The entity, its repository, its entity manager, and its translation if needed |
| `austral:make:admin` | The Admin class: list, filters and form taken from the fields of the entity |

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first content |
| [Generate an entity](entite.md) | Everyone | Questions, options, translated entity, files, domains |
| [Generate a module](module-admin.md) | Everyone | What is generated for each field, what has to be completed |
| [Reference](reference.md) | Everyone, authors of bundles | Options, files, error messages, add a question |

## Requirements

- PHP 8.4 or later
- Symfony 7.4, with a project that has `bin/console`
- entity-bundle and Doctrine ORM, for `austral:make:entity`
- admin-bundle, for `austral:make:admin`

## Installation

The bundle is only used for development:

```bash
composer require --dev austral/maker-bundle
```

Without Symfony Flex, declare the two bundles in `config/bundles.php`, for `dev` only:

```php
return [
    // ...
    Symfony\Bundle\MakerBundle\MakerBundle::class => ['dev' => true],
    Austral\MakerBundle\AustralMakerBundle::class => ['dev' => true],
];
```

The bundle has no configuration.

## First content

A recipe with a title, a text, a number of people and a publication state, managed in the back office.

### 1. Generate everything

```bash
php bin/console austral:make:entity Recipe --admin
```

The command asks its questions one after the other:

1. The capabilities: dates, translation, files, domains, content blocks. Answer `yes` to the first one (dates of creation and change), `no` to the others.

2. "Add the fields of Recipe now with make:entity?": answer `yes`. It is the command of Symfony that then asks for each field:

   | Name | Type | Can be empty |
   |-----|------|----------------|
   | `title` | `string`, 255 | `no` |
   | `content` | `text` | `yes` |
   | `servings` | `integer` | `yes` |
   | `isPublished` | `boolean` | `no` |

3. The parent module in the back office: leave it empty.

You get:

```
src/Entity/Recipe.php
src/Repository/RecipeRepository.php
src/EntityManager/RecipeEntityManager.php
src/Admin/RecipeAdmin.php
translations/austral.en.yaml
translations/austral.fr.yaml
```

### 2. Create the table

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

The module is already there: `/austral-admin/recipe`, with its list, its search, its form and its actions.

### 3. Complete it

Two things remain to be done by hand.

**The name of a recipe.** The generated entity is shown with its identifier. Change its `__toString()` method: it gives the title of the edit page and the text of the drop-down lists.

```php
public function __toString(): string
{
  return (string) $this->title;
}
```

**The texts.** The names are written, but the fields have no title:

```yaml
# translations/austral.en.yaml
pages:
  names:
    recipe:
      singular: Recipe
      plural: Recipes
fields:
  title:
    entitled: Titre
  content:
    entitled: Method
  servings:
    entitled: Number of people
  isPublished:
    entitled: Published
```

> If the list shows `fields.title.entitled`, this translation is missing.

## Two separate commands

With `--admin`, the module is created right away, from the fields typed at that time. When the entity needs to be completed by hand (relations, files, translation), run the second command at the end:

```bash
php bin/console austral:make:entity Recipe
# ... you complete the entity
php bin/console austral:make:admin Recipe
```

## Place in Austral

```
MakerBundle of Symfony  ←  maker-bundle
```

It works with what is installed: a question only appears if its bundle is present.
