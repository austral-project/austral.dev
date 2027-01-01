# Your first module

[Contents](README.md)

Goal: manage recipes in the back office. A recipe has a title, a method, a number of people and a publication status.

## 1. Generate the code

```bash
composer require --dev austral/maker-bundle
php bin/console austral:make:entity Recipe --admin
```

Answer the questions:

1. Creation and update dates: `yes`. Translation, files, domains: `no`.

2. Add the fields now: `yes`, then:

   | Name | Type | Can be empty |
   |-----|------|----------------|
   | `title` | `string`, 255 | `no` |
   | `content` | `text` | `yes` |
   | `servings` | `integer` | `yes` |
   | `isPublished` | `boolean` | `no` |

3. Parent module: leave it empty.

| File created | Role |
|--------------|------|
| `src/Entity/Recipe.php` | The entity |
| `src/Repository/RecipeRepository.php` | The queries, empty at first |
| `src/EntityManager/RecipeEntityManager.php` | The service that reads and saves the recipes |
| `src/Admin/RecipeAdmin.php` | The module: list, filters, form |
| `translations/austral.fr.yaml`, `austral.en.yaml` | The name of the module |

This code is yours. Without the command, you can [write it by hand](../../entity-bundle/en/README.md#first-example).

## 2. Create the table

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

Open `/austral-admin/recipe`: the list, the search, creation, editing, copy and deletion already work.

## 3. Give a name to the recipes

The generated entity is shown with its identifier. Change one method:

```php
// src/Entity/Recipe.php
public function __toString(): string
{
  return (string) $this->title;
}
```

This text is the title of the edit page and is used in the choice lists.

## 4. Set up the list, the filters and the form

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Recipe;
use App\EntityManager\RecipeEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Attribute\AsAdminModule;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\FilterBundle\Filter\BooleanFilter;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Field\NumberField;
use Austral\FormBundle\Field\SwitchField;
use Austral\FormBundle\Field\TextareaField;
use Austral\FormBundle\Field\TextField;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\SwitchColumn;
use Austral\ListBundle\Column\ValueColumn;

#[AsAdminModule(
  name: 'Recipes',
  entityManager: RecipeEntityManager::class,
  entity: Recipe::class,
  picto: 'austral-picto/book',
  navigation: ['position' => 10],
)]
class RecipeAdmin extends Admin
{
  public function configureQuery(QueryAdminEvent $event): void
  {
    if ($event->is(QueryAdminEvent::CONTEXT_LIST))
    {
      $event->getQueryBuilder()->orderBy("{$event->getRootAlias()}.title");
    }
  }

  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new ValueColumn('title'))
      ->add(new ValueColumn('servings'))
      ->add(new SwitchColumn('isPublished', $event->toggle('isPublished')))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['title', 'content']]))
      ->add(new BooleanFilter('isPublished'));
  }

  public function configureFormMapper(FormAdminEvent $event): void
  {
    $event->getMapper()->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('title', ['required' => true]))
      ->add(TextareaField::create('content'))
      ->add(NumberField::create('servings', ['integer' => true, 'min' => 1]))
      ->add(SwitchField::create('isPublished'));
  }
}
```

Compared with the generated code:

| Change | Effect |
|------------|-------|
| `picto`, `navigation` | Icon and place in the menu |
| `name` | Name of the rights in the database. The menu uses the translation |
| `configureQuery()` | List sorted by title |
| `properties` | The search also reads the method |
| Options of the fields | Title required, whole number of at least 1 |

`$event->toggle()` lets you publish a recipe from the list, without opening the form.

To go further: [columns](../../list-bundle/en/colonnes.md), [filters](../../filter-bundle/en/filtres.md), [fields](../../form-bundle/en/champs.md), [layout of the form](../../form-bundle/en/mise-en-page.md), [Admin class](../../admin-bundle/en/classe-admin.md).

## 5. Translate the texts

Every text of the back office is in the `austral` domain:

```yaml
# translations/austral.en.yaml
pages:
  names:
    recipe:
      singular: Recipe
      plural: Recipes
fields:
  title:
    entitled: Title
  content:
    entitled: Method
  servings:
    entitled: Number of people
  isPublished:
    entitled: Published
```

- `fields.<field>.entitled` is used for the column, the filter and the field of the form.
- `updated` and `fieldset.generalInformation` are already translated by Austral.
- A text such as `fields.title.entitled` on the screen means that a translation is missing.

> **These keys are shared by the whole back office.** Changing `fields.title.entitled` also changes it in the other modules. For a text specific to the recipes, give the `label` option to the [field](../../form-bundle/en/champs.md) or to the [column](../../list-bundle/en/colonnes.md).

For recipes in several languages, the content goes in a second entity: follow [A translated entity](../../maker-bundle/en/entite.md#a-translated-entity), without the `--admin` option, then [Translated content](../../admin-bundle/en/classe-admin.md#translated-content).

## 6. Give the rights

Your account is root: it sees everything. The other administrators only have the rights they were given.

1. Create the rights of the module in the database:

   ```bash
   php bin/console austral:admin:roles
   ```

2. In **Security > Groups**, add "Editors". In the "Recipes" part, enable "Access", "Create" and "Edit".

3. In **Security > Administrators**, add a person. Give them the "Editors" group, keep the "Admin" type, then enable their account.

This person only sees the dashboard and the recipes. They cannot delete any, and the other addresses answer 403.

In your code, the right is checked with `is_granted('ROLE_RECIPE_EDIT')`. All the names are in [Rights](../../admin-bundle/en/droits.md).

## 7. Use the recipes in the code

Add your queries to the repository, then a method to the entity manager:

```php
// src/Repository/RecipeRepository.php
use Austral\EntityBundle\ORM\AustralQueryBuilder;

/**
 * @return array<array-key, Recipe>
 */
public function selectPublished(): array
{
  return $this->selectByClosure(function (AustralQueryBuilder $queryBuilder): void {
    $queryBuilder->andWhere('root.isPublished = :isPublished')
      ->setParameter('isPublished', true)
      ->orderBy('root.title', 'ASC');
  });
}
```

```php
// src/EntityManager/RecipeEntityManager.php
use App\Repository\RecipeRepository;

/**
 * @return array<array-key, Recipe>
 */
public function selectPublished(): array
{
  return $this->repository instanceof RecipeRepository ? $this->repository->selectPublished() : [];
}
```

Ask for `RecipeEntityManager` in the constructor of any service or controller. The next page uses it to [show the recipes on the site](site-public.md).
