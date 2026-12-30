# list-bundle

`austral/list-bundle` décrit une liste : ses colonnes, ses boutons, ses pages. Il prépare les données, un thème Twig les affiche.

C'est lui qui construit toutes les listes de l'administration d'Austral. Il s'utilise aussi seul.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, première liste |
| [Les colonnes](colonnes.md) | Tous | Tous les types de colonnes et leurs options |
| [Lignes, boutons et pages](lignes-et-actions.md) | Tous | Lien d'une ligne, boutons, sous-éléments, pagination |
| [Personnaliser](personnaliser.md) | Auteurs de bundles et de thèmes | Modifier une liste, créer une colonne, écrire un thème |
| [Référence](reference.md) | Tous | Options, services, événements |

**Pour l'administration**, lisez surtout les colonnes : admin-bundle s'occupe de charger les entités, de les filtrer et d'afficher la liste.

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- design-bundle, ou votre propre thème, pour l'affichage

## Installation

```bash
composer require austral/list-bundle
```

Sans Symfony Flex, déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\ListBundle\AustralListBundle::class => ['all' => true],
];
```

Le bundle n'a pas de configuration.

## Première liste

### 1. La décrire et la remplir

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

  #[Route('/recettes', name: 'app_recipe_list', methods: ['GET'])]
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

Trois étapes : la **description** (`ListMapper`), les **éléments** (vos entités ou des tableaux), puis la **vue** (`ListViewBuilder`).

> Le bundle ne fait aucune requête. Chargez les éléments de la page, avec un tri qui ne laisse pas d'égalité (ici l'`id` en second) : sinon un élément peut apparaître sur deux pages.

### 2. L'afficher

```twig
{# templates/recipe/list.html.twig #}
{{ include('@AustralDesign/list/austral-list.html.twig', {list: list}) }}
```

### 3. Traduire

```yaml
# translations/recipe.fr.yaml
fields:
  title:
    entitled: Titre
  level:
    entitled: Difficulté
  updatedAt:
    entitled: Modifiée le
level:
  easy: Facile
  hard: Difficile
actions:
  show: Voir
list:
  empty: Aucune recette.
  actions: Actions
```

| Texte | Clé cherchée |
|-------|--------------|
| Titre d'une colonne | `fields.<nom>.entitled` |
| Bouton | `actions.<nom>` |
| Liste vide | `list.empty` |
| Titre caché de la colonne des boutons | `list.actions` |

Toutes sont lues dans le domaine donné par `translation_domain`.

## Dans l'administration

La classe d'administration reçoit le mapper déjà créé :

```php
public function configureListMapper(ListAdminEvent $event): void
{
  $event->getMapper()
    ->add(new ValueColumn('title'))
    ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
}
```

## Place dans Austral

```
contracts  ←  list-bundle  ←  admin-bundle, seo-bundle…
```

design-bundle affiche la liste, sans que l'un dépende de l'autre.
