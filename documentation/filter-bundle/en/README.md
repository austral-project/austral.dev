# filter-bundle

`austral/filter-bundle` adds filters to a list: search, choices, dates, relations… It reads the values in the address of the page and applies them to a Doctrine query.

It builds the filters of the lists of the Austral back office. It can also be used alone.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first filters |
| [Filters](filtres.md) | Everyone | All the types of filters and their options |
| [The query](requete.md) | Everyone | Relations, collections, added conditions |
| [Customize](personnaliser.md) | Authors of bundles and themes | Change filters, create a filter, write a theme |
| [Reference](reference.md) | Everyone | Options, services, events |

**For the back office**, mostly read the filters: admin-bundle takes care of reading them, applying them and showing them.

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3
- design-bundle, or your own theme, for the display

## Installation

```bash
composer require austral/filter-bundle
```

Without Symfony Flex, declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\FormBundle\AustralFormBundle::class => ['all' => true],
    Austral\FilterBundle\AustralFilterBundle::class => ['all' => true],
];
```

The bundle has no configuration.

## First filters

### 1. Describe them and apply them

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Recipe;
use Austral\FilterBundle\Doctrine\DoctrineFilterApplier;
use Austral\FilterBundle\Filter\ChoiceFilter;
use Austral\FilterBundle\Filter\EntityFilter;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FilterBundle\Handler\FilterHandler;
use Austral\FilterBundle\Mapper\FilterMapper;
use Austral\FilterBundle\Mapper\FilterMapperFactory;
use Austral\FilterBundle\View\FilterViewBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RecipeListController extends AbstractController
{
  public function __construct(
    private readonly FilterMapperFactory $filterMapperFactory,
    private readonly FilterHandler $filterHandler,
    private readonly DoctrineFilterApplier $filterApplier,
    private readonly FilterViewBuilder $filterViewBuilder,
    private readonly EntityManagerInterface $entityManager,
  ) {
  }

  #[Route('/recipes', name: 'app_recipe_list', methods: ['GET'])]
  public function __invoke(Request $request): Response
  {
    $mapper = $this->filterMapperFactory->create('recipes', ['translation_domain' => 'recipe'], $this->configure(...));
    $state = $this->filterHandler->handle($mapper, $request);

    $queryBuilder = $this->entityManager->getRepository(Recipe::class)->createQueryBuilder('recipe')
      ->orderBy('recipe.title')
      ->addOrderBy('recipe.id');
    $this->filterApplier->apply($queryBuilder, $state->getCriteria());

    return $this->render('recipe/list.html.twig', [
      'filter' => $this->filterViewBuilder->build($state, $request)['default'],
      'recipes' => $queryBuilder->getQuery()->getResult(),
    ]);
  }

  private function configure(FilterMapper $mapper): void
  {
    $mapper->filter()
      ->add(new SearchFilter('search', ['properties' => ['title', 'content', 'steps.text']]))
      ->add(new ChoiceFilter('level', ['choices' => ['level.easy' => 'easy', 'level.hard' => 'hard']]))
      ->add(new EntityFilter('category', ['class' => Category::class, 'choice_label' => 'name']));
  }
}
```

Four steps:

| Step | Service | Role |
|-------|---------|------|
| Describe | `FilterMapperFactory` | The list of the filters |
| Read | `FilterHandler` | The values present in the address |
| Apply | `DoctrineFilterApplier` | The conditions of the query |
| Show | `FilterViewBuilder` | The data of the theme |

### 2. Show them

```twig
{# templates/recipe/list.html.twig #}
{{ include('@AustralDesign/filter/austral-filter.html.twig', {filter: filter}) }}

<ul>
  {% for recipe in recipes %}
    <li>{{ recipe.title }}</li>
  {% else %}
    <li>No recipe.</li>
  {% endfor %}
</ul>
```

### 3. Translate

```yaml
# translations/recipe.en.yaml
fields:
  level:
    entitled: Difficulty
  category:
    entitled: Category
level:
  easy: Facile
  hard: Difficile
filter:
  title: Filtres
  submit: Filtrer
  clear: Tout effacer
  remove: 'Remove the filter %label%: %value%'
  all: All
  search:
    entitled: Rechercher
```

The title of a field is looked for in `fields.<name>.entitled`. The common texts start with `filter.`: see the [complete list](reference.md#texts-to-translate). They are all read in the domain given by `translation_domain`.

> The bundle does not provide these translations. Only the back office already has them.

## What the visitor sees

The address contains the filters: it can be shared and bookmarked.

```
/recipes?filters[default][search]=apples&filters[default][level]=easy
```

- Several filters add up: the recipe must match them all.
- An incorrect value (badly written date, unknown choice) is ignored: the list is shown as if this filter were empty. An error appears in the form.
- A filter that no longer exists, in an old address, is ignored without an error.
- Each active filter is shown with a link to remove it.
- Changing a filter goes back to the first page and keeps the other parameters of the address, such as the sort.

## Several lists on a page

Give a group to each list. Each one has its form and its parameters:

```php
$mapper
  ->filter('recipes')
    ->add(new SearchFilter('search', ['properties' => ['title']]))
    ->end()
  ->filter('comments', 'Commentaires')
    ->add(new DateFilter('createdAt'));
```

```php
$this->filterApplier->apply($recipesQuery, $state->getCriteria('recipes'));
$this->filterApplier->apply($commentsQuery, $state->getCriteria('comments'));
```

Without a name, the group is named `default`. The second argument is the title of the form.

## With a pagination

Count the items **after** you have applied the filters, with the same conditions. Also keep the filters in the address of the pages:

```php
fn (int $page): string => $this->generateUrl('app_recipe_list', ['page' => $page] + $request->query->all())
```

If the page parameter is not named `page`, say so: `'reset_parameters' => ['p']`.

## In the back office

The Admin class receives the mapper already created:

```php
public function configureFilterMapper(FilterAdminEvent $event): void
{
  $event->getMapper()->filter()
    ->add(new SearchFilter('search', ['properties' => ['title', 'content']]))
    ->add(new BooleanFilter('isPublished'));
}
```

The texts are read in the `austral` domain. If the list has several sections, the group that has the name of a section only filters that one; the other sections use the `default` group.

## Place in Austral

```
form-bundle  ←  filter-bundle  ←  admin-bundle, seo-bundle…
```

design-bundle shows the filters, without either of them depending on the other.
