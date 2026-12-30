# In your code

[Contents](README.md)

Only the back office moves items to the trash by itself. In your code, `$entityManager->remove()` remains a permanent deletion.

## Move to the trash and restore

`TrashManager` is injected in a constructor:

```php
<?php

declare(strict_types=1);

namespace App\Recipe;

use App\Entity\Recipe;
use Austral\TrashBundle\Exception\TrashRefusedException;
use Austral\TrashBundle\Trash\TrashManager;
use Symfony\Contracts\Translation\TranslatorInterface;

final class RecipeRemover
{
  public function __construct(
    private readonly TrashManager $trash,
    private readonly TranslatorInterface $translator,
  ) {
  }

  /**
   * @return string|null Message of the refusal, null when the recipe is in the trash
   */
  public function remove(Recipe $recipe): ?string
  {
    try
    {
      $this->trash->trash($recipe, 'recipes');
    }
    catch (TrashRefusedException $exception)
    {
      return $this->translator->trans($exception->getReason(), $exception->getParameters(), 'austral');
    }

    return null;
  }
}
```

The second argument is the path of the back office module. **Give it**: without it, only a root user sees the item in the trash.

| Method | Effect |
|---------|-------|
| `supports($objectOrClass)` | Can the entity go to the trash? |
| `trash($object, $module)` | Moves it to the trash, with what depends on it |
| `restore($item)` | Restores the object and its links, and returns it |
| `purge($item)` | Permanently deletes the object and what followed it |
| `getItem($object)` | The trash row of an object, or `null` |
| `isTrashed($object)` | Is the object in the trash? |
| `getObject($item)` | The object of a row, hidden from the other queries |

`trash()`, `restore()` and `purge()` **save by themselves**: no `flush()` to add. They throw a `TrashRefusedException` in case of refusal: `getReason()` is a translation key of the `austral` domain, to use with `getParameters()`.

`trash()` also throws an `\InvalidArgumentException` if the entity has no trash: test with `supports()` when in doubt.

> Save a new object before you move it to the trash. An Austral entity receives its identifier as soon as it is created: `trash()` does not see that it is not in the database yet.

## Really delete

A real deletion does not see the items of the trash that use the object: the database refuses it, or deletes them with it without saying anything. Call `DeletionGuard` before:

```php
use Austral\TrashBundle\Trash\DeletionGuard;

$guard->prepare($category);            // TrashRefusedException if an item of the trash needs it
$entityManager->remove($category);
$entityManager->flush();
```

The back office already does it.

## Keep your own data

Five events are dispatched, for the object and for each of those that follow it:

| Constant of `TrashEvents` | Name | When |
|----------------------------|-----|--------|
| `TRASHING` | `austral.trash.trashing` | Before the move to the trash is saved |
| `TRASHED` | `austral.trash.trashed` | The object is in the trash |
| `RESTORING` | `austral.trash.restoring` | Before the restoration is saved |
| `RESTORED` | `austral.trash.restored` | The object is restored |
| `PURGED` | `austral.trash.purged` | The object is permanently deleted |

Example: a featured recipe loses this place in the trash, then gets it back:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Recipe;
use Austral\TrashBundle\Event\TrashEvent;
use Austral\TrashBundle\Event\TrashEvents;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class FeaturedRecipeListener
{
  #[AsEventListener(event: TrashEvents::TRASHING)]
  public function trashing(TrashEvent $event): void
  {
    if ($event->object instanceof Recipe)
    {
      $event->item->setData('recipe', ['featured' => $event->object->getIsFeatured()]);
      $event->object->setIsFeatured(false);
    }
  }

  #[AsEventListener(event: TrashEvents::RESTORING)]
  public function restoring(TrashEvent $event): void
  {
    if ($event->object instanceof Recipe)
    {
      $event->object->setIsFeatured($event->item->getData('recipe')['featured'] ?? false);
    }
  }
}
```

- `$event->item` is the trash row, `$event->object` the object. For `PURGED`, the object is `null` if it no longer existed.
- `$event->isRoot()` is `true` for the object deleted by the user, `false` for those that followed it.
- `setData()` keeps simple values, saved in JSON.
