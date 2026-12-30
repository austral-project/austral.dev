# The Admin class

[Contents](README.md)

An Admin class describes the behavior of a module. It extends `Austral\AdminBundle\Admin\Admin`. You only write the methods you need:

| Method | Role | Details |
|---------|------|--------|
| `configureListMapper()` | Columns and buttons of the list | [The list](liste.md), [columns](../../list-bundle/en/colonnes.md) |
| `configureFilterMapper()` | Filters | [Filters](../../filter-bundle/en/filtres.md) |
| `configureFormMapper()` | Form | [Fields](../../form-bundle/en/champs.md), [layout](../../form-bundle/en/mise-en-page.md) |
| `configureQuery()` | Visible entities, relations, sorting | [The query](#the-query) |
| `getEvents()` | React to a save, a deletion… | [React to actions](#react-to-actions) |

It is a service: ask for your dependencies in the constructor. Do not keep anything in it from one page to the next, everything about the page is in the event received.

## Complete example

A recipe has a title, a text, a level, a number of people, a category, a publication status and a position.

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Category;
use App\Entity\Recipe;
use App\EntityManager\RecipeEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\ObjectAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\FilterBundle\Filter\BooleanFilter;
use Austral\FilterBundle\Filter\EntityFilter;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Field;
use Austral\FormBundle\Layout\Fieldset;
use Austral\ListBundle\Column\ChoicesColumn;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\SwitchColumn;
use Austral\ListBundle\Column\ValueColumn;

final class RecipeAdmin extends Admin
{
  public function __construct(private readonly RecipeEntityManager $recipes)
  {
  }

  public function getEvents(): array
  {
    return [
      AdminEvents::FORM_SAVE_BEFORE => 'placeLast',
      AdminEvents::DUPLICATE => 'onDuplicate',
    ];
  }

  public function configureQuery(QueryAdminEvent $event): void
  {
    $alias = $event->getRootAlias();
    $event->getQueryBuilder()
      ->leftJoin("{$alias}.category", 'category')
      ->addSelect('category');
  }

  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new ValueColumn('title'))
      ->add(new ValueColumn('category', ['property_path' => 'category.name']))
      ->add(new ChoicesColumn('level', ['choices' => [
        'easy' => ['label' => 'recipe.level.easy', 'status' => 'success'],
        'hard' => ['label' => 'recipe.level.hard', 'status' => 'warning'],
      ]] + $event->toggle('level')))
      ->add(new SwitchColumn('isPublished', $event->toggle('isPublished')))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['title', 'content']]))
      ->add(new EntityFilter('category', ['class' => Category::class, 'choice_label' => 'name']))
      ->add(new BooleanFilter('isPublished'));
  }

  public function configureFormMapper(FormAdminEvent $event): void
  {
    $mapper = $event->getMapper();
    $mapper->addFieldset('recipe', 'fieldset.recipe')
      ->add(Field\TextField::create('title', ['required' => true]))
      ->add(Field\TextareaField::create('content'))
      ->addGroup('details')
        ->add(Field\NumberField::create('servings', ['integer' => true, 'min' => 1]))
        ->add(Field\SelectField::create('level', ['recipe.level.easy' => 'easy', 'recipe.level.hard' => 'hard']));

    $mapper->addFieldset('publication', 'fieldset.publication', Fieldset::POSITION_RIGHT)
      ->add(Field\EntityField::create('category', Category::class))
      ->add(Field\SwitchField::create('isPublished'));
  }

  protected function placeLast(FormAdminEvent $event): void
  {
    $recipe = $event->getObject();
    if ($event->isCreate() && $recipe instanceof Recipe)
    {
      $recipe->setPosition($this->recipes->countAll() + 1);
    }
  }

  protected function onDuplicate(ObjectAdminEvent $event): void
  {
    $copy = $event->getObject();
    if ($copy instanceof Recipe)
    {
      $copy->setTitle("{$copy->getTitle()} (copie)")->setIsPublished(false);
    }
  }
}
```

The module that uses it:

```yaml
austral_admin:
    modules:
        recipes:
            name:               Recipes
            picto:              austral-picto/book
            class:              App\Admin\RecipeAdmin
            entity_manager:     App\EntityManager\RecipeEntityManager
            entity:             App\Entity\Recipe
            sortable:           true
            downloadFormats:    [ csv, json ]
```

The labels always follow `fields.<name>.entitled`, in the `austral` domain. The same text is used for the column, the filter and the field of the same name.

> The entity must have a `__toString()` method: its text is the title of the edit page, and is used in the breadcrumb and in the choice lists.

## The form

- `$event->isCreate()` tells creation from editing.
- `$event->getObject()` gives the entity.
- The blocks in `Fieldset::POSITION_RIGHT` go in the right-hand column, above the buttons.
- A form without any field gives an error.

Saving goes through the `update()` method of your entity manager: its [events](../../entity-bundle/en/evenements.md) are dispatched as everywhere else. "Save" stays on the page, "Save and go back to the list" returns to the page and the filters of the list.

For a field reserved for certain people, use the `visible` option of the field: [Show on a condition](../../form-bundle/en/mise-en-page.md#show-on-a-condition).

A second, shorter form can be opened from the public site: [Edit from the site](modifier-depuis-le-site.md).

### Create a related entity without leaving the page

An `EntityField` lets you create an entity, or edit the one that is chosen, in a dialog. For the category of a recipe, you need:

- a module for `Category`, with its [`entity`](modules.md#the-class-of-the-entity) option;
- the right to create or edit in this module.

If several modules manage the same class, name the one to open:

```php
Field\EntityField::create('author', User::class, ['admin_module' => 'editors', 'allow' => ['create' => false]])
```

A module that has [variants](liste.md#variants) is never offered.

## The query

`configureQuery()` receives every query of the module: list, editing, deletion, export… An entity excluded here does not exist for this module: it is not in the list and its page answers 404.

```php
public function configureQuery(QueryAdminEvent $event): void
{
  $alias = $event->getRootAlias();
  $queryBuilder = $event->getQueryBuilder();

  if (!$this->security->isGranted('ROLE_ROOT'))
  {
    $queryBuilder->andWhere("{$alias}.isPublished = true");
  }
  if ($event->is(QueryAdminEvent::CONTEXT_LIST))
  {
    $queryBuilder->orderBy("{$alias}.title");
  }
}
```

Also load there the relations shown in the list, with `leftJoin()` and `addSelect()`: otherwise each row runs its own query.

| Context | When |
|----------|-------|
| `CONTEXT_LIST` | The list; `getSection()` gives the section |
| `CONTEXT_OBJECT` | One entity: editing, deletion, duplication, action |
| `CONTEXT_EXPORT` | The export |
| `CONTEXT_SORT` | Sorting by hand |
| `CONTEXT_TRUNCATE` | "Delete all" |

The bundle adds the `id` as the last sorting criterion, in the list and in the export: an entity never appears on two pages. Without `sortable` nor `orderBy()`, the list is therefore sorted by `id`.

> Nothing is added to a query with `DISTINCT` or `GROUP BY`, nor for a composite identifier. Give a complete sort yourself in this case.

> Do not limit a restriction to `CONTEXT_LIST`: the entity would be hidden in the list, but its address would still work.

## React to actions

`getEvents()` links an event to a method of the class. The method can be `protected`.

```php
public function getEvents(): array
{
  return [
    AdminEvents::FORM_SAVE_AFTER => 'afterSave',
    AdminEvents::DELETE_BEFORE => ['beforeDelete', 10],
  ];
}
```

The number is the priority, the highest first.

| Event | When | Object received |
|-----------|--------|------------|
| `FORM_SAVE_BEFORE`, `FORM_SAVE_AFTER` | Valid form, before and after saving | `FormAdminEvent`, with `getForm()` |
| `DUPLICATE` | The copy is ready, not saved yet | `ObjectAdminEvent`, `getSource()` gives the original |
| `DELETE` | Before deleting an entity: `refuse()` keeps it and shows a reason, `replace()` if you do the deletion in your own way | `DeleteAdminEvent` |
| `DELETE_BEFORE`, `DELETE_AFTER` | Around a deletion, also for "Delete all" | `ObjectAdminEvent` |
| `TOGGLE` | Value changed from the list, not saved yet | `ObjectAdminEvent`: `getField()`, `getValue()` |
| `SORT` | New order, not saved yet | `SortAdminEvent`: `getObjects()` |
| `BATCH` | A [batch action](actions-en-masse.md) is saved | `BatchAdminEvent` |
| `DELETE_MESSAGES` | Texts of the confirmations and messages of a deletion | `DeleteMessagesEvent` |
| `EXPORT_CONFIGURE` | Before an export | `ExportAdminEvent` |

These events are only dispatched in the back office. For a rule valid everywhere, prefer the events of the entity manager.

After `$event->stopPropagation()`, neither the next methods nor the listeners of the project are called. The save continues anyway.

## Translated content

For entities translated with [entity-translate-bundle](../../entity-translate-bundle/en/README.md), give the languages of the content:

```yaml
austral_admin:
    languages:
        content: [ fr, en ]
```

The list and the form then have one link per language, and an address that ends with the language: `/austral-admin/recipes/12/edit/en`. Nothing changes in the Admin class.

When the translation does not exist, the page says so and offers "Create the translation": the texts of the reference language are copied, and only have to be translated. The button needs the right to edit.

> The choice of the language is shown on **every** module of entities, translated or not.

`languages.interface` is something else: the languages of the menus and the buttons. People choose theirs in "My account". Before the login, the one of the browser is used.
