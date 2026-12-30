# The entity manager

[Contents](README.md)

The entity manager of Austral gathers everything your code does with an entity. It delegates reading to the [repository](repository.md) and dispatches [events](evenements.md) around writing.

## One service per entity

```php
<?php

declare(strict_types=1);

namespace App\EntityManager;

use App\Entity\Article;
use App\Repository\ArticleRepository;
use Austral\EntityBundle\EntityManager\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * @extends EntityManager<Article>
 */
class ArticleEntityManager extends EntityManager
{
  public function __construct(EntityManagerInterface $doctrineEntityManager, EventDispatcherInterface $eventDispatcher)
  {
    parent::__construct($doctrineEntityManager, $eventDispatcher, Article::class);
  }

  /**
   * @return array<array-key, Article>
   */
  public function selectPublished(int $limit = 10): array
  {
    return $this->repository instanceof ArticleRepository ? $this->repository->selectPublished($limit) : [];
  }
}
```

In a bundle, where the services are declared explicitly:

```yaml
services:
  Acme\BlogBundle\EntityManager\ArticleEntityManager:
    arguments:
      $doctrineEntityManager: '@doctrine.orm.entity_manager'
      $eventDispatcher:       '@event_dispatcher'
```

### The generic service `austral.entity_manager`

This service is not linked to **any class**. Its reading methods therefore find nothing, without an error: `selectAll()` returns `[]`, `countAll()` returns `0`, `retrieveById()` returns `null`.

It is used to get the repository of a class known only at runtime:

```php
$repository = $entityManager->getRepository(Article::class);
```

Do not call `setClass()` on it: the service is shared, and the change would affect all the code that uses it.

## Create

```php
$article = $articles->create([
  'keyname' => 'home',
  'title' => 'Bienvenue',
]);
$articles->update($article);
```

`create()` instantiates the object, fills in the values given and dispatches `austral.entity_manager.create`. **Nothing is saved** before `update()`.

- The values go through the setters. A Doctrine field without a setter throws an exception.
- Only simple fields are taken into account. The **relations** and the unknown keys are ignored, without an error: use the setter of the relation.

## Save

```php
$articles->update($article);
```

`update()` works for a new object as well as for an existing one. In order:

1. the event `austral.entity_manager.update` is dispatched;
2. the object is handed to Doctrine (`persist()`);
3. `flush()` saves.

### Save several objects

Pass `false` as second argument, then call `flush()` only once:

```php
foreach ($rows as $row)
{
  $articles->update($articles->create($row), false);
}
$articles->flush();
```

`flush()` saves **all** the changes pending in Doctrine, including those made by another entity manager. The `push` events only concern the objects that went through this entity manager.

### The third argument, `$dispatchToFlush`

The events `push.before` and `push.after` are dispatched for a creation, a copy and a deletion, but **not for a simple change**. To receive them in this case too:

```php
$articles->update($article, true, true);
```

## Duplicate

```php
$copy = $articles->duplicate($article);
$copy->setTitle('Copy of '.$article->getTitle());
$articles->update($copy);
```

The copy is not saved until `update()` is called. What changes compared with the original:

| Field | Result |
|-------|----------|
| Identifier of type text | New UUID |
| Text field with `unique: true` | Random suffix: `home` becomes `home - o567qs32` |
| Other fields | Copied as they are |

To plan for in the project:

- a uniqueness declared on **several columns** (`#[ORM\UniqueConstraint]`) is not detected;
- the suffix adds 11 characters: leave some room in the length of the column;
- a unique field of another type (a number, for example) is copied as it is, and saving will fail;
- the **related objects** are not duplicated. Handle them in a listener of the [`duplicate`](evenements.md#adapt-a-copy) event.

The installed bundles complete the copy: entity-translate-bundle duplicates the translations, entity-file-bundle the files.

## Delete

```php
$articles->delete($article);          // one object
$articles->deletes([$first, $second]); // several, in a single flush
```

These two methods dispatch the events, unlike [`deleteByClosure()`](repository.md#delete-by-query) and `truncate()`.

### Empty the table

```php
$articles->truncate();
```

`truncate()` deletes **every row**, without a confirmation or an event. On MySQL and MariaDB, the foreign keys are disabled during the operation, then enabled again: rows of other tables can keep a reference to an object that is gone. On the other databases, the deletion is cascaded when the platform allows it. With PostgreSQL, the related tables are therefore emptied too.

## Doctrine methods

| Method | Role |
|---------|------|
| `flush()` | Saves the pending changes and dispatches the `push` events |
| `refresh($object)` | Reloads the object from the database |
| `clear()` | Detaches all the objects followed by Doctrine, to free the memory of a long import |
| `getDoctrineEntityManager()` | The entity manager of Doctrine |

A direct call to `flush()` on the entity manager of **Doctrine** saves the data, but does not dispatch the `push` events of Austral.
