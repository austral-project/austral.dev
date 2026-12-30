# Events

[Contents](README.md)

The [entity manager](entity-manager.md) dispatches an event at each step. They are all `Austral\EntityBundle\Event\EntityManagerEvent`.

| Constant | Name | When |
|-----------|-----|--------|
| `EVENT_CREATE` | `austral.entity_manager.create` | `create()`: the object has just been instantiated |
| `EVENT_UPDATE` | `austral.entity_manager.update` | `update()`: before the object is handed to Doctrine |
| `EVENT_DUPLICATE` | `austral.entity_manager.duplicate` | `duplicate()`: the copy is ready, not saved |
| `EVENT_DELETE` | `austral.entity_manager.delete` | `delete()`: before the deletion |
| `EVENT_PUSH_BEFORE` | `austral.entity_manager.push.before` | Just before saving in the database |
| `EVENT_PUSH_AFTER` | `austral.entity_manager.push.after` | Just after |

## Order of the events

| Your code | Events dispatched |
|------------|-----------------|
| `create()` then `update()` | `create`, `update`, `push.before`, `push.after` |
| `update()` of an existing object | `update` |
| `update($object, true, true)` | `update`, `push.before`, `push.after` |
| `duplicate()` then `update()` | `duplicate`, `update`, `push.before`, `push.after` |
| `delete()` or `deletes()` | `delete`, `push.before`, `push.after` |

The `push` events keep the name of the original operation: after a `create()` then an `update()`, `getName()` is `create`. This is what lets you tell a creation from a deletion.

## Write a listener

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Article;
use Austral\EntityBundle\Event\EntityManagerEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ArticlePublishedListener implements EventSubscriberInterface
{
  public function __construct(private readonly LoggerInterface $logger)
  {
  }

  public static function getSubscribedEvents(): array
  {
    return [
      EntityManagerEvent::EVENT_UPDATE => 'fillKeyname',
      EntityManagerEvent::EVENT_DUPLICATE => 'unpublish',
      EntityManagerEvent::EVENT_PUSH_AFTER => 'log',
    ];
  }

  public function fillKeyname(EntityManagerEvent $event): void
  {
    $article = $event->getObject();
    if ($article instanceof Article && !$article->getKeyname())
    {
      $article->setKeyname($article->keynameGenerator((string) $article->getTitle()));
    }
  }

  public function unpublish(EntityManagerEvent $event): void
  {
    $article = $event->getObject();
    if ($article instanceof Article)
    {
      $article->setIsPublished(false);
    }
  }

  public function log(EntityManagerEvent $event): void
  {
    if ($event->getObject() instanceof Article)
    {
      $this->logger->info('Article saved', ['action' => $event->getName(), 'id' => $event->getObject()->getId()]);
    }
  }
}
```

An event is dispatched for **every** entity: always check the class of the object.

### Which event to choose

- **Complete or correct a value before saving**: `update`. It covers creations and changes.
- **Act once the data is in the database** (sending a message, file, cache): `push.after`, keeping in mind that a simple change does not dispatch it by default.

Do not call `update()` on the same object in an `update` listener: it would call itself endlessly. Simply change the object, it will be saved.

## Content of the event

| Method | Content |
|---------|---------|
| `getObject()` | The object concerned (the copy, for `duplicate`) |
| `getSourceObject()` | The original object, for a copy only |
| `getName()` | `create`, `update`, `duplicate` or `delete` |
| `getEntityManager()` | The entity manager that dispatched the event |
| `getHydrateValues()` | The values given to `create()` |
| `getDateNow()` | The date of the operation |

## Adapt a copy

```php
public function duplicate(EntityManagerEvent $event): void
{
  $copy = $event->getObject();
  $source = $event->getSourceObject();
  if ($copy instanceof Article && $source instanceof Article)
  {
    $copy->setTitle($source->getTitle().' (copie)');
  }
}
```

The bundle generates the identifier and the unique fields again with a priority of 1024. A listener at the default priority (0) therefore receives a copy that already has its new identifier.

## What dispatches no event

- `deleteByClosure()` and `truncate()`;
- a `persist()` or a `flush()` on the entity manager of Doctrine;
- DQL and SQL queries.

To react to **any** save, even outside Austral, use the events of Doctrine.

## Other events

| Event | Class | Usage |
|-----------|--------|-------|
| `austral.event.entity.initialise.mapping` | `EntityMappingEvent` | [Complete the mapping](attributs-et-mapping.md#2-the-mapping-of-the-field) |
| `austral.event.entity.query_builder.condition` | `QueryBuilderEvent` | [Apply a condition](repository.md#reusable-conditions) |
| `austral.entity_manager.mapping_association` | `EntityManagerMappingEvent` | Change the list of relations returned by `getFieldsMappingWithAssociation()` |
