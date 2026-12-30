# La requête

[Sommaire](README.md)

`DoctrineFilterApplier` ajoute les conditions à votre `QueryBuilder`. Il ne lance pas la requête et ne touche pas au tri.

```php
$this->filterApplier->apply($queryBuilder, $state->getCriteria());
```

## Relations et collections

Un chemin avec des points suit les relations :

| Chemin | Ce qui se passe |
|--------|-----------------|
| `title` | Condition sur l'entité |
| `category.name` | Jointure (`LEFT JOIN`), ou la vôtre si elle existe déjà |
| `steps.text` | Sous-requête `EXISTS` : chaque recette sort une seule fois |

Grâce à la sous-requête, une recette dont deux étapes correspondent n'est pas en double, et le compte de la pagination reste juste.

Une propriété qui n'existe pas lève une `InvalidArgumentException`, dès que le filtre est utilisé.

> Les conditions portent sur la première entité du `QueryBuilder` (celle du `from()`).

## Ajouter une condition à la main

Une condition est un `Criterion` : chemin, opérateur, valeur, et `true` pour ignorer les majuscules.

```php
use Austral\FilterBundle\Criteria\CriteriaGroup;
use Austral\FilterBundle\Criteria\Criterion;
use Austral\FilterBundle\Criteria\Operator;

$this->filterApplier->apply($queryBuilder, [
  new Criterion('isPublished', Operator::EQUAL, true),
  CriteriaGroup::or(
    new Criterion('category', Operator::IS_NULL),
    new Criterion('category.name', Operator::EQUAL, 'plats', true),
  ),
]);
```

Les conditions d'un même appel se cumulent (ET). `CriteriaGroup::or()` et `CriteriaGroup::and()` en regroupent plusieurs, et peuvent contenir d'autres groupes.

| Opérateur | Valeur attendue |
|-----------|-----------------|
| `EQUAL`, `NOT_EQUAL` | Une valeur |
| `GREATER`, `GREATER_OR_EQUAL`, `LESS`, `LESS_OR_EQUAL` | Une valeur |
| `IN` | Un tableau non vide |
| `LIKE` | Un texte avec `%` |
| `IS_NULL`, `IS_NOT_NULL` | Aucune |

Les valeurs passent toujours par des paramètres de requête. Pour un `LIKE` écrit à la main, protégez le texte reçu :

```php
new Criterion('title', Operator::LIKE, '%'.DoctrineFilterApplier::escapeLike($text).'%', true)
```

## Une condition toujours présente

L'événement `CRITERIA` donne les conditions avant leur application. Ici, seules les recettes publiées sortent, quels que soient les filtres :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\FilterBundle\Criteria\Criterion;
use Austral\FilterBundle\Criteria\Operator;
use Austral\FilterBundle\Event\CriteriaEvent;
use Austral\FilterBundle\Event\FilterEvents;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FilterEvents::CRITERIA)]
final class PublishedRecipeListener
{
  public function __invoke(CriteriaEvent $event): void
  {
    if ('recipes' === $event->getMapper()->getName())
    {
      $event->addCriterion(new Criterion('isPublished', Operator::EQUAL, true));
    }
  }
}
```

L'événement part à chaque lecture, même sans filtre actif, une fois par groupe.

| Méthode de `CriteriaEvent` | Rôle |
|----------------------------|------|
| `getMapper()`, `getGroup()` | Quelle liste |
| `getValues()` | Valeurs lues, par nom de filtre |
| `getCriteria()`, `setCriteria()`, `addCriterion()` | Conditions |

> Cette condition ne protège que les requêtes auxquelles vous appliquez les filtres. Vérifiez aussi l'accès sur la page de chaque élément.
