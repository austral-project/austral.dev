# The list

[Contents](README.md)

`configureListMapper()` receives a list whose buttons are already in place. You add the columns. All the types are in [list-bundle](../../list-bundle/en/colonnes.md).

Without columns, the list shows the text of each entity (`__toString()`).

## The buttons

| Button | Name | Condition |
|--------|-----|-----------|
| Add | `create` | |
| Export | `export_csv`, `export_json`, `export_xlsx` | `downloadFormats` |
| Delete all | `truncate` | `truncate: true` |
| Edit, and the click on the row | `edit` | |
| Your actions | their name | `extendActions` |
| Duplicate | `duplicate` | |
| Delete | `delete` | |

Each one only appears if the user has the right to it. A right click on a row also opens its actions.

```php
$event->getMapper()
  ->removeAction('create')          // button of the page
  ->removeRowAction('duplicate');   // button of each row
```

> Removing a button does not close its address. To forbid the action, use `disabledActions` or the [rights](droits.md).

## Change a value from the list

`$event->toggle()` gives the column its address and its right:

```php
$event->getMapper()
  ->add(new SwitchColumn('isPublished', $event->toggle('isPublished')))
  ->add(new ChoicesColumn('level', ['choices' => $choices] + $event->toggle('level')));
```

Without the right "Change from the list", the value is shown but cannot be changed. Only these columns can be changed, with their own values.

The validation of the entity is not run. If needed, check in the `TOGGLE` event.

To change several rows at once: [Batch actions](actions-en-masse.md).

## Number of items per page

Thirty by default. For the whole project: `austral_admin.list.per_page`. For one module:

```php
$event->setPerPage(50);   // 0: everything on one page
```

## Sections

A section is a part of the list, with its query, its pagination and its filters:

```php
use Doctrine\ORM\QueryBuilder;

$event
  ->addSection('drafts', 'sections.drafts', static fn (QueryBuilder $queryBuilder, string $alias) => $queryBuilder->andWhere("{$alias}.isPublished = false"), 10)
  ->addSection('default', 'sections.published', static fn (QueryBuilder $queryBuilder, string $alias) => $queryBuilder->andWhere("{$alias}.isPublished = true"));
```

In order: the name, the title (`false` for none), the query, and the number of items per page.

A group of filters of the same name filters the section. The other sections follow the `default` group:

```php
$event->getMapper()->filter('drafts')->add(new SearchFilter('search', ['properties' => ['title']]));
```

All the sections have the same columns and the same buttons.

## Sort by hand

```yaml
sortable: true          # "position" field
sortable: rank          # or another field
```

The entity must have this field, an integer. The list is then sorted by position, and a handle lets you move each row. The new order is saved at each move, and all the entities of the module are numbered again 1, 2, 3…

- The right to edit is needed.
- A new entity keeps the default value of its field. With `0`, it comes first. The `placeLast()` method of the [complete example](classe-admin.md#complete-example) puts it at the end.
- An `orderBy()` in `configureQuery()` replaces the sort by position: remove it for this module.
- A list with sub-items can only be sorted in the `ListMapper::LAYOUT_LIST` layout, level by level.

## Export

```yaml
downloadFormats: [ csv, json, xlsx ]
```

The `xlsx` format needs `composer require phpoffice/phpspreadsheet`.

The file contains the visible columns of the list. To add some or change its name:

```php
public function getEvents(): array
{
  return [AdminEvents::EXPORT_CONFIGURE => 'configureExport'];
}

protected function configureExport(ExportAdminEvent $event): void
{
  $event->getMapper()->add(new ValueColumn('content'));
  $event->setFilename('recipes');
}
```

- A yes/no comes out as `1` or `0`, a choice with its value, not its label.
- The button keeps the active filters of the list. The file contains every page, not only the one that is shown.
- All the sections are put together. Only the `default` group of filters is applied, not the one of a section.
- A text that starts with `=`, `+`, `-` or `@` is protected: a spreadsheet does not execute it.
- The separator of the CSV is set with `austral_admin.export.csv_delimiter`.

## Duplicate

The copy is made by your entity manager, then saved and opened. Change it before it is saved with the [`DUPLICATE`](classe-admin.md#react-to-actions) event, for example for a unique field. The entity must extend `Entity` of entity-bundle; otherwise, remove the action with `disabledActions`.

## Delete all

`truncate: true` adds a button that deletes all the entities of the module, including those of the other pages and those hidden by the filters. `configureQuery()` and the chosen variant are respected.

## Variants

A variant is a filtered version of a module: the recipes of a category, the pages of a site. The user first chooses the variant, on a page of tiles, then works inside it. The address contains it.

Here, a second module shows the same recipes, arranged by category. Declare it like `recipes`, with the key `recipes-by-category`, then write its variant provider:

```php
<?php

declare(strict_types=1);

namespace App\Admin\Variant;

use App\Entity\Recipe;
use App\EntityManager\CategoryEntityManager;
use Austral\AdminBundle\Module\Module;
use Austral\AdminBundle\Module\ModuleDefinition;
use Austral\AdminBundle\Variant\ModuleVariant;
use Austral\AdminBundle\Variant\ModuleVariantProviderInterface;
use Doctrine\ORM\QueryBuilder;

final class CategoryVariantProvider implements ModuleVariantProviderInterface
{
  public function __construct(private readonly CategoryEntityManager $categories)
  {
  }

  public static function supports(ModuleDefinition $definition): bool
  {
    return 'recipes-by-category' === $definition->getKey();
  }

  public function variants(Module $module, array $parents): iterable
  {
    foreach ($this->categories->selectAll() as $category)
    {
      yield new ModuleVariant(
        $category->getId(),
        (string) $category->getName(),
        query: static fn (QueryBuilder $queryBuilder, string $alias) => $queryBuilder
          ->andWhere("{$alias}.category = :category")
          ->setParameter('category', $category),
        create: static fn (Recipe $recipe) => $recipe->setCategory($category),
      );
    }
  }
}
```

| Argument of `ModuleVariant` | Role |
|-----------------------------|------|
| `key` | Segment of the address: letters, digits, `_` and `-` |
| `name` | Text shown, not translated |
| `query` | Filters every query of the module |
| `create` | Prepares a new entity |
| `picto`, `image`, `attributes` | Look of the tile |

- The class is recognized as a service by itself. `supports()` is called only once, when the cache is built.
- `query` is essential: it prevents opening a recipe of another category.
- If there is only one variant, the user goes straight to it.
- Two providers for the same module give two levels. The one whose `austral.admin.module_variants` tag has the highest priority comes first.
- Implement `NavigationVariantProviderInterface` instead to also show the variants in the menu, from two variants.
- The rights remain those of the module, not of the variant.
- A creation or edit address needs the variant: `$modules->create('recipes-by-category', [$category->getId()])` gives the module to use with `AdminUrlGenerator`.
