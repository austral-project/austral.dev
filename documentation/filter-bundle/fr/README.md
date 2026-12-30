# filter-bundle

`austral/filter-bundle` ajoute des filtres à une liste : recherche, choix, dates, relations… Il lit les valeurs dans l'adresse de la page et les applique à une requête Doctrine.

C'est lui qui construit les filtres des listes de l'administration d'Austral. Il s'utilise aussi seul.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premiers filtres |
| [Les filtres](filtres.md) | Tous | Tous les types de filtres et leurs options |
| [La requête](requete.md) | Tous | Relations, collections, conditions ajoutées |
| [Personnaliser](personnaliser.md) | Auteurs de bundles et de thèmes | Modifier des filtres, créer un filtre, écrire un thème |
| [Référence](reference.md) | Tous | Options, services, événements |

**Pour l'administration**, lisez surtout les filtres : admin-bundle s'occupe de les lire, de les appliquer et de les afficher.

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3
- design-bundle, ou votre propre thème, pour l'affichage

## Installation

```bash
composer require austral/filter-bundle
```

Sans Symfony Flex, déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\FormBundle\AustralFormBundle::class => ['all' => true],
    Austral\FilterBundle\AustralFilterBundle::class => ['all' => true],
];
```

Le bundle n'a pas de configuration.

## Premiers filtres

### 1. Les décrire et les appliquer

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

  #[Route('/recettes', name: 'app_recipe_list', methods: ['GET'])]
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

Quatre étapes :

| Étape | Service | Rôle |
|-------|---------|------|
| Décrire | `FilterMapperFactory` | La liste des filtres |
| Lire | `FilterHandler` | Les valeurs présentes dans l'adresse |
| Appliquer | `DoctrineFilterApplier` | Les conditions de la requête |
| Afficher | `FilterViewBuilder` | Les données du thème |

### 2. Les afficher

```twig
{# templates/recipe/list.html.twig #}
{{ include('@AustralDesign/filter/austral-filter.html.twig', {filter: filter}) }}

<ul>
  {% for recipe in recipes %}
    <li>{{ recipe.title }}</li>
  {% else %}
    <li>Aucune recette.</li>
  {% endfor %}
</ul>
```

### 3. Traduire

```yaml
# translations/recipe.fr.yaml
fields:
  level:
    entitled: Difficulté
  category:
    entitled: Catégorie
level:
  easy: Facile
  hard: Difficile
filter:
  title: Filtres
  submit: Filtrer
  clear: Tout effacer
  remove: 'Retirer le filtre %label% : %value%'
  all: Tous
  search:
    entitled: Rechercher
```

Le titre d'un champ se cherche dans `fields.<nom>.entitled`. Les textes communs commencent par `filter.` : voir la [liste complète](reference.md#textes-à-traduire). Tous sont lus dans le domaine donné par `translation_domain`.

> Le bundle ne fournit pas ces traductions. Seule l'administration les a déjà.

## Ce que voit le visiteur

L'adresse contient les filtres : elle se partage et se met en favori.

```
/recettes?filters[default][search]=pommes&filters[default][level]=easy
```

- Plusieurs filtres se cumulent : la recette doit répondre à tous.
- Une valeur incorrecte (date mal écrite, choix inconnu) est ignorée : la liste s'affiche comme si ce filtre était vide. Une erreur apparaît dans le formulaire.
- Un filtre qui n'existe plus, dans une ancienne adresse, est ignoré sans erreur.
- Chaque filtre actif s'affiche avec un lien pour le retirer.
- Changer un filtre ramène à la première page et garde les autres paramètres de l'adresse, comme le tri.

## Plusieurs listes sur une page

Donnez un groupe à chaque liste. Chacun a son formulaire et ses paramètres :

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

Sans nom, le groupe s'appelle `default`. Le second argument est le titre du formulaire.

## Avec une pagination

Comptez les éléments **après** avoir appliqué les filtres, avec les mêmes conditions. Gardez aussi les filtres dans l'adresse des pages :

```php
fn (int $page): string => $this->generateUrl('app_recipe_list', ['page' => $page] + $request->query->all())
```

Si le paramètre de page ne s'appelle pas `page`, indiquez-le : `'reset_parameters' => ['p']`.

## Dans l'administration

La classe d'administration reçoit le mapper déjà créé :

```php
public function configureFilterMapper(FilterAdminEvent $event): void
{
  $event->getMapper()->filter()
    ->add(new SearchFilter('search', ['properties' => ['title', 'content']]))
    ->add(new BooleanFilter('isPublished'));
}
```

Les textes sont lus dans le domaine `austral`. Si la liste a plusieurs sections, le groupe qui porte le nom d'une section ne filtre qu'elle ; les autres sections utilisent le groupe `default`.

## Place dans Austral

```
form-bundle  ←  filter-bundle  ←  admin-bundle, seo-bundle…
```

design-bundle affiche les filtres, sans que l'un dépende de l'autre.
