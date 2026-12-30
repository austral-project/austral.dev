# La classe Admin

[Sommaire](README.md)

Une classe Admin décrit le comportement d'un module. Elle étend `Austral\AdminBundle\Admin\Admin`. Vous n'écrivez que les méthodes utiles :

| Méthode | Rôle | Détail |
|---------|------|--------|
| `configureListMapper()` | Colonnes et boutons de la liste | [La liste](liste.md), [colonnes](../../list-bundle/fr/colonnes.md) |
| `configureFilterMapper()` | Filtres | [Filtres](../../filter-bundle/fr/filtres.md) |
| `configureFormMapper()` | Formulaire | [Champs](../../form-bundle/fr/champs.md), [mise en page](../../form-bundle/fr/mise-en-page.md) |
| `configureQuery()` | Entités visibles, relations, tri | [La requête](#la-requête) |
| `getEvents()` | Réagir à un enregistrement, une suppression… | [Réagir aux actions](#réagir-aux-actions) |

C'est un service : demandez vos dépendances dans le constructeur. N'y gardez rien d'une page à l'autre, tout ce qui concerne la page est dans l'événement reçu.

## Exemple complet

Une recette a un titre, un texte, un niveau, un nombre de personnes, une catégorie, un état de publication et une position.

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

Le module qui l'utilise :

```yaml
austral_admin:
    modules:
        recipes:
            name:               Recettes
            picto:              austral-picto/book
            class:              App\Admin\RecipeAdmin
            entity_manager:     App\EntityManager\RecipeEntityManager
            entity:             App\Entity\Recipe
            sortable:           true
            downloadFormats:    [ csv, json ]
```

Les libellés suivent toujours `fields.<nom>.entitled`, dans le domaine `austral`. Le même texte sert à la colonne, au filtre et au champ de même nom.

> L'entité doit avoir une méthode `__toString()` : son texte sert de titre à la page d'édition, au fil d'Ariane et aux listes de choix.

## Le formulaire

- `$event->isCreate()` distingue la création de l'édition.
- `$event->getObject()` donne l'entité.
- Les blocs en `Fieldset::POSITION_RIGHT` vont dans la colonne de droite, au-dessus des boutons.
- Un formulaire sans aucun champ donne une erreur.

L'enregistrement passe par la méthode `update()` de votre entity manager : ses [événements](../../entity-bundle/fr/evenements.md) partent comme partout ailleurs. « Enregistrer » reste sur la page, « Enregistrer et revenir à la liste » retrouve la page et les filtres de la liste.

Pour un champ réservé à certaines personnes, utilisez l'option `visible` du champ : [Afficher selon une condition](../../form-bundle/fr/mise-en-page.md#afficher-selon-une-condition).

Un second formulaire, plus court, peut s'ouvrir depuis le site public : [Modifier depuis le site](modifier-depuis-le-site.md).

### Créer une entité liée sans quitter la page

Un `EntityField` propose de créer une entité, ou de modifier celle qui est choisie, dans une fenêtre. Pour la catégorie d'une recette, il faut :

- un module pour `Category`, avec son option [`entity`](modules.md#la-classe-de-lentité) ;
- le droit de créer ou de modifier dans ce module.

Si plusieurs modules gèrent la même classe, nommez celui à ouvrir :

```php
Field\EntityField::create('author', User::class, ['admin_module' => 'editors', 'allow' => ['create' => false]])
```

Un module qui a des [variantes](liste.md#variantes) n'est jamais proposé.

## La requête

`configureQuery()` reçoit chaque requête du module : liste, édition, suppression, export… Une entité écartée ici n'existe pas pour ce module : elle n'est pas dans la liste et sa page répond 404.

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

Chargez-y aussi les relations affichées dans la liste, avec `leftJoin()` et `addSelect()` : sinon chaque ligne lance sa propre requête.

| Contexte | Quand |
|----------|-------|
| `CONTEXT_LIST` | La liste ; `getSection()` donne la section |
| `CONTEXT_OBJECT` | Une entité : édition, suppression, duplication, action |
| `CONTEXT_EXPORT` | L'export |
| `CONTEXT_SORT` | Le tri à la main |
| `CONTEXT_TRUNCATE` | « Tout supprimer » |

Le bundle ajoute l'`id` comme dernier critère de tri, dans la liste et dans l'export : une entité n'apparaît jamais sur deux pages. Sans `sortable` ni `orderBy()`, la liste est donc triée par `id`.

> Rien n'est ajouté à une requête avec `DISTINCT` ou `GROUP BY`, ni pour un identifiant composé. Donnez alors vous-même un tri complet.

> Ne limitez pas une restriction à `CONTEXT_LIST` : l'entité serait cachée dans la liste, mais son adresse marcherait encore.

## Réagir aux actions

`getEvents()` relie un événement à une méthode de la classe. La méthode peut être `protected`.

```php
public function getEvents(): array
{
  return [
    AdminEvents::FORM_SAVE_AFTER => 'afterSave',
    AdminEvents::DELETE_BEFORE => ['beforeDelete', 10],
  ];
}
```

Le nombre est la priorité, le plus grand d'abord.

| Événement | Moment | Objet reçu |
|-----------|--------|------------|
| `FORM_SAVE_BEFORE`, `FORM_SAVE_AFTER` | Formulaire valide, avant et après l'enregistrement | `FormAdminEvent`, avec `getForm()` |
| `DUPLICATE` | La copie est prête, pas encore enregistrée | `ObjectAdminEvent`, `getSource()` donne l'original |
| `DELETE` | Avant de supprimer une entité : `refuse()` la garde et affiche une raison, `replace()` si vous faites la suppression à votre façon | `DeleteAdminEvent` |
| `DELETE_BEFORE`, `DELETE_AFTER` | Autour d'une suppression, aussi pour « Tout supprimer » | `ObjectAdminEvent` |
| `TOGGLE` | Valeur changée depuis la liste, pas encore enregistrée | `ObjectAdminEvent` : `getField()`, `getValue()` |
| `SORT` | Nouvel ordre, pas encore enregistré | `SortAdminEvent` : `getObjects()` |
| `BATCH` | Une [action en masse](actions-en-masse.md) est enregistrée | `BatchAdminEvent` |
| `DELETE_MESSAGES` | Textes des confirmations et messages de suppression | `DeleteMessagesEvent` |
| `EXPORT_CONFIGURE` | Avant un export | `ExportAdminEvent` |

Ces événements ne partent que dans l'administration. Pour une règle valable partout, préférez les événements de l'entity manager.

Après `$event->stopPropagation()`, ni les méthodes suivantes ni les écouteurs du projet ne sont appelés. L'enregistrement continue quand même.

## Contenu traduit

Pour des entités traduites avec [entity-translate-bundle](../../entity-translate-bundle/fr/README.md), donnez les langues du contenu :

```yaml
austral_admin:
    languages:
        content: [ fr, en ]
```

La liste et le formulaire ont alors un lien par langue, et une adresse qui se termine par la langue : `/austral-admin/recipes/12/edit/en`. Rien ne change dans la classe Admin.

Quand la traduction n'existe pas, la page le dit et propose « Créer la traduction » : les textes de la langue de référence sont copiés, il reste à les traduire. Le bouton demande le droit de modifier.

> Le choix de la langue s'affiche sur **tous** les modules d'entités, traduites ou non.

`languages.interface` est autre chose : les langues des menus et des boutons. Chacun choisit la sienne dans « Mon compte ». Avant la connexion, celle du navigateur est utilisée.
