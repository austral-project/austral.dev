# The query

[Contents](README.md)

`DoctrineFilterApplier` adds the conditions to your `QueryBuilder`. It does not run the query and does not touch the sort.

```php
$this->filterApplier->apply($queryBuilder, $state->getCriteria());
```

## Relations and collections

A path with dots follows the relations:

| Path | What happens |
|--------|-----------------|
| `title` | Condition on the entity |
| `category.name` | Join (`LEFT JOIN`), or yours if it already exists |
| `steps.text` | `EXISTS` subquery: each recipe comes out only once |

Thanks to the subquery, a recipe with two matching steps is not duplicated, and the count of the pagination stays right.

A property that does not exist throws an `InvalidArgumentException`, as soon as the filter is used.

> The conditions apply to the first entity of the `QueryBuilder` (the one of the `from()`).

## Add a condition by hand

A condition is a `Criterion`: path, operator, value, and `true` to ignore capital letters.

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

The conditions of the same call add up (AND). `CriteriaGroup::or()` and `CriteriaGroup::and()` group several of them, and can contain other groups.

| Operator | Expected value |
|-----------|-----------------|
| `EQUAL`, `NOT_EQUAL` | One value |
| `GREATER`, `GREATER_OR_EQUAL`, `LESS`, `LESS_OR_EQUAL` | One value |
| `IN` | A non-empty array |
| `LIKE` | A text with `%` |
| `IS_NULL`, `IS_NOT_NULL` | None |

The values always go through query parameters. For a `LIKE` written by hand, protect the text received:

```php
new Criterion('title', Operator::LIKE, '%'.DoctrineFilterApplier::escapeLike($text).'%', true)
```

## A condition that is always present

The `CRITERIA` event gives the conditions before they are applied. Here, only the published recipes come out, whatever the filters:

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

The event is dispatched at each reading, even without an active filter, once per group.

| Method of `CriteriaEvent` | Role |
|----------------------------|------|
| `getMapper()`, `getGroup()` | Which list |
| `getValues()` | Values read, by name of filter |
| `getCriteria()`, `setCriteria()`, `addCriterion()` | Conditions |

> This condition only protects the queries to which you apply the filters. Also check the access on the page of each item.
