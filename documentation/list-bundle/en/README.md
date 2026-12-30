# list-bundle

`austral/list-bundle` describes a list: its columns, its buttons, its pages. It prepares the data, a Twig theme shows them.

It builds every list of the Austral back office. It can also be used alone.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first list |
| [Columns](colonnes.md) | Everyone | All the types of columns and their options |
| [Rows, buttons and pages](lignes-et-actions.md) | Everyone | Link of a row, buttons, sub-items, pagination |
| [Customize](personnaliser.md) | Authors of bundles and themes | Change a list, create a column, write a theme |
| [Reference](reference.md) | Everyone | Options, services, events |

**For the back office**, mostly read the columns: admin-bundle takes care of loading the entities, filtering them and showing the list.

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- design-bundle, or your own theme, for the display

## Installation

```bash
composer require austral/list-bundle
```

Without Symfony Flex, declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\ListBundle\AustralListBundle::class => ['all' => true],
];
```

The bundle has no configuration.

## First list

### 1. Describe it and fill it

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Recipe;
use Austral\Contracts\Action\Action;
use Austral\ListBundle\Column\ChoicesColumn;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ValueColumn;
use Austral\ListBundle\Mapper\ListMapper;
use Austral\ListBundle\Mapper\ListMapperFactory;
use Austral\ListBundle\Pagination\Pagination;
use Austral\ListBundle\View\ListViewBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RecipeListController extends AbstractController
{
  private const int PER_PAGE = 20;

  public function __construct(
    private readonly ListMapperFactory $listMapperFactory,
    private readonly ListViewBuilder $listViewBuilder,
    private readonly EntityManagerInterface $entityManager,
  ) {
  }

  #[Route('/recipes', name: 'app_recipe_list', methods: ['GET'])]
  public function __invoke(Request $request): Response
  {
    $repository = $this->entityManager->getRepository(Recipe::class);
    $pagination = new Pagination(
      $request->query->getInt('page', 1),
      self::PER_PAGE,
      $repository->count(),
      fn (int $page): string => $this->generateUrl('app_recipe_list', ['page' => $page]),
    );
    $recipes = $repository->findBy([], ['title' => 'ASC', 'id' => 'ASC'], $pagination->getPerPage(), $pagination->getOffset());
    $mapper = $this->listMapperFactory->create('recipes', ['translation_domain' => 'recipe'], $this->configure(...));

    return $this->render('recipe/list.html.twig', ['list' => $this->listViewBuilder->build($mapper, $recipes, $pagination)]);
  }

  private function configure(ListMapper $mapper): void
  {
    $url = fn (Recipe $recipe): string => $this->generateUrl('app_recipe_show', ['id' => $recipe->getId()]);
    $mapper
      ->add(new ValueColumn('title'))
      ->add(new ChoicesColumn('level', ['choices' => [
        'easy' => ['label' => 'level.easy', 'status' => 'success'],
        'hard' => ['label' => 'level.hard', 'status' => 'warning'],
      ]]))
      ->add(new DateColumn('updatedAt', ['date_format' => 'd/m/Y']))
      ->setRowUrl($url)
      ->addRowAction(new Action('show', ['url' => $url, 'picto' => 'austral-picto/eye']));
  }
}
```

Three steps: the **description** (`ListMapper`), the **items** (your entities or arrays), then the **view** (`ListViewBuilder`).

> The bundle runs no query. Load the items of the page, with a sort that leaves no tie (here the `id` second): otherwise an item can appear on two pages.

### 2. Show it

```twig
{# templates/recipe/list.html.twig #}
{{ include('@AustralDesign/list/austral-list.html.twig', {list: list}) }}
```

### 3. Translate

```yaml
# translations/recipe.en.yaml
fields:
  title:
    entitled: Titre
  level:
    entitled: Difficulty
  updatedAt:
    entitled: Updated on
level:
  easy: Facile
  hard: Difficile
actions:
  show: Voir
list:
  empty: No recipe.
  actions: Actions
```

| Text | Key looked for |
|-------|--------------|
| Title of a column | `fields.<name>.entitled` |
| Button | `actions.<name>` |
| Empty list | `list.empty` |
| Hidden title of the column of the buttons | `list.actions` |

They are all read in the domain given by `translation_domain`.

## In the back office

The Admin class receives the mapper already created:

```php
public function configureListMapper(ListAdminEvent $event): void
{
  $event->getMapper()
    ->add(new ValueColumn('title'))
    ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
}
```

## Place in Austral

```
contracts  ←  list-bundle  ←  admin-bundle, seo-bundle…
```

design-bundle shows the list, without either of them depending on the other.
