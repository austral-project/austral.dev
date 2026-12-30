# Reference

[Contents](README.md)

## Configuration

Default values:

```yaml
# config/packages/austral_activity.yaml
austral_activity:
    enabled: true
    actions: [create, update, delete, trash, restore, purge, duplicate, change, sort, batch, login, logout, clear]
    changes:
        enabled: true
        ignored_fields: []
        max_length: 500
    modules:
        exclude: []
    purge:
        after_days: 365
    entities:
        activity: App\Entity\Austral\ActivityBundle\Activity
```

| Key | Role |
|-----|------|
| `enabled` | `false`: nothing is recorded, the entries already there remain readable. The recipe sets it to `false` for the tests |
| `actions` | Actions recorded, at least one. `clear` always is |
| `changes.enabled` | `false`: the actions, without the values before and after |
| `changes.ignored_fields` | More words to [mask](donnees.md#the-masked-values) in the names of fields |
| `changes.max_length` | Characters kept per value, from 50 to 10000 |
| `modules.exclude` | Modules not to record, their children included. No effect on `clear` |
| `purge.after_days` | How long the entries are kept, in days. `0`: no purge |
| `entities.activity` | Your class, if it is elsewhere |

## Command

| Command | Options |
|----------|---------|
| `austral:activity:purge` | `--days`, `--dry-run` |

## Services

| Public alias | Class (`Austral\ActivityBundle\…`) | Role |
|--------------|-------------------------------------|------|
| `austral.activity.recorder` | `Record\ActivityRecorder` | [Add an entry](enregistrer.md) |
| `austral.activity.purger` | `Purge\ActivityPurger` | `count($days)` and `purge($days)` |
| `austral.entity_manager.activity` | `EntityManager\ActivityEntityManager` | Read the entries |

The classes can also be injected in a constructor.

## Event

| Constant | Name | When |
|-----------|-----|--------|
| `ActivityEvents::PURGED` | `austral.activity.purged` | After a purge: `activities`, `before` |

## Table

| Entity | Table | Content |
|--------|-------|---------|
| `Activity` | `austral_activity` | One row per entry: action, module, item, user, source, values, date |

The entity has no setters: an entry is not changed. You can add columns, as long as they accept an empty value or have a default value **in the database**: the bundle writes in SQL.

## An action does not appear?

1. Is `austral_activity.enabled` set to `true` in this environment?
2. Does the table exist? Run the migrations.
3. Is the action in `actions`, and its module absent from `modules.exclude`?
4. Does it come from your code or from `extendActions`? [Record it yourself](enregistrer.md).
5. For `update`: has a value really changed?
6. Can you list this module? [People only read their modules](journal.md#the-rights).
