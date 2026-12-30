# Reference

[Contents](README.md)

## Configuration

Default values:

```yaml
# config/packages/austral_trash.yaml
austral_trash:
    enabled: true
    modules:
        include: []
        exclude: []
    purge:
        after_days: 30
    entities:
        item: App\Entity\Austral\TrashBundle\TrashItem
```

| Key | Role |
|-----|------|
| `enabled` | `false`: the deletions of the back office are permanent again. [What stays hidden](corbeille.md#disable-the-trash) |
| `modules.include` | Only these modules and their children. Empty: all those whose entity implements `TrashableInterface` |
| `modules.exclude` | Never these modules, nor their children |
| `purge.after_days` | Days in the trash before the permanent deletion. `0`: no purge |
| `entities.item` | Your class, if it is elsewhere |

## Command

| Command | Options | Exit code |
|----------|---------|----------------|
| `austral:trash:purge` | `--days`, `--dry-run` | `1` if an item could not be deleted |

## Services

| Public alias | Class (`Austral\TrashBundle\…`) | Role |
|--------------|----------------------------------|------|
| `austral.trash.manager` | `Trash\TrashManager` | [Move to the trash, restore, delete](dans-le-code.md) |
| `austral.trash.deletion_guard` | `Trash\DeletionGuard` | [Check before a real deletion](dans-le-code.md#really-delete) |
| `austral.trash.purger` | `Purge\TrashPurger` | `count($days)` and `purge($days)`, which returns a `TrashPurgeResult` (`purged`, `failures`) |
| `austral.entity_manager.trash_item` | `EntityManager\TrashItemEntityManager` | Read the rows of the trash |

The classes can also be injected in a constructor.

## Events

Five events, with a `TrashEvent`: see [Keep your own data](dans-le-code.md#keep-your-own-data).

## Table

| Entity | Table | Content |
|--------|-------|---------|
| `TrashItem` | `austral_trash_item` | One row per item in the trash: class and identifier of the object, module, name, date, user, links to give back, data of the events |

You can add columns to your entity. Rename neither the table nor its columns: the filter reads them by their name.

The user is kept as text (identifier and name): the row remains readable if they are deleted.

## Doctrine filter

The `austral_trash` filter is added to the default entity manager and is always active.

> Do not disable it in your code: the items of the trash would become visible again. To read the object of a row, use `getObject()` of `TrashManager`.

## A deleted item does not go to the trash?

1. Does its entity implement `TrashableInterface`?
2. Is its identifier a text, a GUID or an integer? A binary or composite identifier is not supported.
3. Is it in the default entity manager?
4. Is its module excluded by `modules`, or is `enabled` set to `false`?
5. Does the deletion come from your code? `remove()` is always permanent.
