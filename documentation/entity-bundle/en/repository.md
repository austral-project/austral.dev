# Repository and queries

[Contents](README.md)

The methods of this page exist on the repository **and** on the entity manager, which delegates to it. Your code usually calls the entity manager.

The repository must extend `Austral\EntityBundle\Repository\EntityRepository` and be declared on the entity:

```php
#[ORM\Entity(repositoryClass: ArticleRepository::class)]
```

Without this, the entity manager finds nothing and reports no error. The repository is not a service: go through the entity manager instead of injecting it.

## Get one object

```php
$articles->retrieveById($id);
$articles->retrieveByKey('keyname', 'home');
$articles->retrieveByClosure(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->andWhere('root.isPublished = true')
    ->orderBy('root.created', 'DESC');
});
```

| Method | No result | Several results |
|---------|----------------|---------------------|
| `retrieveById()` | `null` | Impossible |
| `retrieveByKey()` | `null` | `NonUniqueResultException` |
| `retrieveByClosure()` | `null` | The first one |

- `retrieveByKey()` expects a `string` value and a field of the entity. An unknown field throws an `\InvalidArgumentException`. Use it on a unique field.
- `retrieveByClosure()` limits the query to one SQL row. Do not load a collection there with an `addSelect()` on a join: it would be incomplete.

## Get a list

```php
$articles->selectAll('title', 'ASC');
$articles->selectByClosure(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->andWhere('root.isPublished = true');
});
$articles->selectByQueryBuilder($queryBuilder);
```

`selectAll()` returns an array **indexed by the identifier**. The other two return a list indexed from 0.

`createQueryBuilder()` creates a query with the alias `root` by default:

```php
$queryBuilder = $articles->createQueryBuilder()
  ->where('root.isPublished = :isPublished')
  ->setParameter('isPublished', true);
```

## Write a closure

Almost every method accepts a `callable` that receives the query builder: a closure, `static` or not, a method (`$this->filter(...)`) or an object with `__invoke()`.

```php
$articles->selectByClosure(static fn (AustralQueryBuilder $queryBuilder) => $queryBuilder->andWhere('root.isPublished = true'));
```

- Change the query builder received. What the closure returns is ignored.
- `$this` is the class where the closure is written, as everywhere in PHP. In 3.1, it was the repository.
- Use `andWhere()`: with `retrieveByKey()`, a `where()` would replace the condition on the key.

## Paginate

```php
$queryBuilder = $articles->createQueryBuilder()
  ->orderBy('root.created', 'DESC')
  ->setFirstResult(($page - 1) * 20)
  ->setMaxResults(20);

$result = $articles->paginatorByQueryBuilder($queryBuilder);
if ($result->getException())
{
  throw $result->getException();
}

$result->getObjects(); // the articles of the page
$result->getCount();   // the total, without the pagination
$result->first();      // the first article, or null
```

**A failing query does not throw an exception**: the result is empty, with a total of 0. Check `getException()`, otherwise an error looks like an empty list.

`paginatorByClosure()` does the same thing from a closure. Without `setMaxResults()`, all the objects are returned.

## Count

```php
$articles->countAll();
$articles->countAll(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->andWhere('root.isPublished = true');
});
$articles->countByQueryBuilder($queryBuilder);
```

`countByQueryBuilder()` ignores the sorting and the pagination of the query, and does not change it: you can run it afterwards.

## Delete by query

```php
$articles->deleteByClosure(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->where('root.isPublished = false');
});
```

- **A condition is required.** Without `where`, the method throws a `\LogicException` and deletes nothing. To empty the table, use [`truncate()`](entity-manager.md#empty-the-table);
- no event is dispatched, neither by Austral nor by Doctrine: the related files, for example, stay on the disk;
- the alias is `root` by default. The second argument lets you give another one;
- the method returns `true` even if nothing was deleted.

For the events to be dispatched, select the objects and pass them to `deletes()`.

## Complete every query of an entity

Override `queryBuilderExtends()` in the repository, for example to load a relation and avoid one query per row:

```php
public function queryBuilderExtends($name, AustralQueryBuilder $queryBuilder): AustralQueryBuilder
{
  if (\in_array($name, ['select-all', 'select-by-closure'], true))
  {
    $queryBuilder->leftJoin('root.category', 'category')->addSelect('category');
  }

  return $queryBuilder;
}
```

| `$name` | Method |
|---------|---------|
| `retrieve-by-key` | `retrieveById()`, `retrieveByKey()` |
| `retrieve-by-closure` | `retrieveByClosure()` |
| `select-all` | `selectAll()` |
| `select-by-closure` | `selectByClosure()` |
| `count-all` | `countAll()` |

The method is **not** called by `createQueryBuilder()`, `selectByQueryBuilder()`, `paginatorBy…()`, `countByQueryBuilder()` and `deleteByClosure()`. It is therefore not suitable for a security filter. A sort added for `select-all` is replaced by the one of `selectAll()`.

## Reusable conditions

A condition is a small object, applied by a listener. It avoids copying a `where` and lets a bundle adjust the query.

`src/ORM/PublishedCondition.php`

```php
<?php

declare(strict_types=1);

namespace App\ORM;

use Austral\EntityBundle\ORM\QueryCondition;

final class PublishedCondition extends QueryCondition
{
}
```

`src/EventListener/PublishedConditionListener.php`

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\ORM\PublishedCondition;
use Austral\EntityBundle\Event\QueryBuilderEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: QueryBuilderEvent::EVENT_CONDITION)]
final class PublishedConditionListener
{
  public function __invoke(QueryBuilderEvent $event): void
  {
    $condition = $event->getQueryCondition();
    if (!$condition instanceof PublishedCondition)
    {
      return;
    }
    $queryBuilder = $event->getQueryBuilder();
    $alias = $condition->getAlias() ?? 'root';
    $queryBuilder->{$condition->getConditionType()}("{$alias}.isPublished = :isPublished")
      ->setParameter('isPublished', true);
  }
}
```

Usage:

```php
$articles->selectByClosure(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->queryCondition(new PublishedCondition(QueryConditionInterface::AND_WHERE));
});
```

- The first argument is `where` by default, which **replaces** the conditions already set. Prefer `AND_WHERE`.
- The second one is the alias, to apply the condition to a joined entity.
- No listener is provided by the bundle: without yours, the condition has no effect.

## Languages of an object

`selectArrayLanguages($object)` returns the languages of a translated entity, as `[['language' => 'fr'], ['language' => 'en']]`. The entity must have a `translates` relation (see entity-translate-bundle).
