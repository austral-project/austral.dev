# Record your actions

[Contents](README.md)

A command, a controller or an action added with `extendActions` is not in the log by itself. Add an entry with `ActivityRecorder`.

## An action on an item

```php
<?php

declare(strict_types=1);

namespace App\Recipe;

use App\Entity\Recipe;
use Austral\ActivityBundle\Enum\ActivityAction;
use Austral\ActivityBundle\Record\ActivityRecord;
use Austral\ActivityBundle\Record\ActivityRecorder;
use Doctrine\ORM\EntityManagerInterface;

final class RecipePublisher
{
  public function __construct(
    private readonly EntityManagerInterface $entityManager,
    private readonly ActivityRecorder $recorder,
  ) {
  }

  public function publish(Recipe $recipe): void
  {
    $recipe->setStatus('online');
    $this->entityManager->flush();

    $this->recorder->record(new ActivityRecord(
      ActivityAction::Update,
      module: 'recipes',
      objectClass: Recipe::class,
      objectId: $recipe->getId(),
      label: (string) $recipe,
      changes: ['status' => ['before' => 'draft', 'after' => 'online']],
    ));
  }
}
```

- **Save first, record next**: call `record()` once the action is in the database.
- **Give the module.** An entry with an item and without a module is only read by a root user.
- The user, the source and the date are added by themselves.

> The values of `changes` are recorded as they are: they are **not masked** here. Never put a secret there.

## An action without an item

```php
$recorder->record(new ActivityRecord(ActivityAction::Update, label: 'Import of the recipes'));
```

## When is the entry written?

| Context | When |
|----------|--------|
| Web page | With the response, all the entries together |
| Command, worker | Right away |

`record()` never throws an error. An entry that cannot be written is lost, and the error goes to the logs.

`record()` does nothing if `enabled` is `false`, if the action is not in `actions` or if the module is excluded.

## All the parameters

| Parameter | Content |
|-----------|---------|
| `action` | A case of `ActivityAction`: the list is closed |
| `module` | Path of the module, for example `website/pages` |
| `objectClass`, `objectId`, `label` | The item |
| `changes` | `['field' => ['before' => …, 'after' => …]]` |
| `source` | `ActivitySource::Admin` or `ActivitySource::Other` |
| `userId`, `userName` | Replace the signed-in user, for example in a command |
| `createdAt` | Replaces the current date |

## React to the purge

`ActivityEvents::PURGED` (`austral.activity.purged`) is dispatched after a purge, with an `ActivitiesPurgedEvent`: `activities` (number of entries deleted) and `before` (the limit date).
