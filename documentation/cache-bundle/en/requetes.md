# Keep a query

[Contents](README.md)

`ResultCache` keeps the rows read in the database. Doctrine turns them back into normal entities, which can be changed and saved.

## When to use it

| Need | Cache |
|--------|-------|
| Show HTML | [RenderCache](rendus.md), which also avoids the template |
| Entities read on each page and rarely changed: domains, menus, settings | `ResultCache` |
| A search, a list with many filters | None |

## Example

```php
<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Article;
use Austral\CacheBundle\Cache\ResultCache;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * @extends ServiceEntityRepository<Article>
 */
#[AutoconfigureTag('austral.cache.result_key', ['key' => 'app.latest_articles', 'class' => Article::class])]
final class ArticleRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry, private readonly ResultCache $resultCache)
  {
    parent::__construct($registry, Article::class);
  }

  /**
   * @return list<Article>
   */
  public function findLatest(int $limit = 5): array
  {
    $query = $this->createQueryBuilder('root')
      ->where('root.isPublished = true')
      ->orderBy('root.created', 'DESC')
      ->setMaxResults($limit)
      ->getQuery();
    $this->resultCache->apply($query, 'app.latest_articles');

    return $query->getResult();
  }
}
```

Two things to do:

1. `apply()`, before `getResult()`, gives a **key** to the query;
2. the tag `austral.cache.result_key` says which entity clears this key.

When an article is created, changed or deleted, the key is deleted, and the next query reads the database.

> **Without the tag, nothing clears the key**: with `ttl: 0`, the old result stays until the next clearing.

## Declare the key in YAML

In a bundle, or without an attribute:

```yaml
services:
    App\Repository\ArticleRepository:
        tags:
            - { name: austral.cache.result_key, key: 'app.latest_articles', class: 'App\Entity\Article' }
```

- `class` accepts a class, a parent class or an interface.
- A query that reads several entities needs **one tag per class**, with the same key. For a translated entity, the main class is enough.
- Prefix the key: it is shared by the whole application.

## Parameters of the query

The same key works for the same query with different parameters: each result is kept separately, and they are all deleted together.

## Duration

```php
$this->resultCache->apply($query, 'app.latest_articles', 600);   // 10 minutes
```

A duration is necessary when the result depends on the time: an article to publish at noon is saved by nobody at noon.

## Clear by hand

```php
$resultCache->delete('app.latest_articles');
```
