# Use the trash

[Contents](README.md)

## In the back office

With admin-bundle, the **Trash** module is added to the menu:

- the list of the deleted items, the last one first: item, module, deleted by, deleted on;
- the filters by module and by date, the search by name of item and of user;
- restore an item or permanently delete it, one by one or for a selection;
- empty the trash.

An item that followed another one is not in the list: it is restored or deleted with it.

The configuration page of the back office also checks that the trash is active, that its table exists and that the paths of the modules are known.

## The rights

| Action | Role |
|--------|------|
| List | `ROLE_TRASH` |
| Restore | `ROLE_TRASH_RESTORE` |
| Permanently delete | `ROLE_TRASH_DELETE` |
| Empty the trash | `ROLE_TRASH_TRUNCATE` |

`php bin/console austral:admin:roles` creates these roles.

They are not enough: a user only sees the items of the modules they can list **and** where they can delete. The restrictions of the module (`configureQuery()`) and the [rights by object](../../admin-bundle/en/droits.md#rights-by-object) apply too. "Empty the trash" only deletes what they see.

An item without a module, or from a module that no longer exists, is only visible to a root user.

## Choose the modules

By default, all the modules whose entity implements `TrashableInterface` have a trash. To choose some:

```yaml
# config/packages/austral_trash.yaml
austral_trash:
    modules:
        include: [website/pages]    # only these ones
        exclude: [blog/tags]        # never these ones
```

These are the paths of the modules, and their children are included. In an excluded module, the deletion is permanent.

## The purge

```bash
php bin/console austral:trash:purge
```

Permanently deletes the items that have been in the trash for more than 30 days, the oldest first.

| Option | Effect |
|--------|-------|
| `--dry-run` | Counts without deleting |
| `--days=7` | Another duration, 1 day at least |

```yaml
austral_trash:
    purge:
        after_days: 30    # 0: no purge
```

Example of a cron task, every night:

```
0 3 * * * cd /var/www/site && php bin/console austral:trash:purge
```

An item that cannot be deleted stays in the trash and is shown. The others are deleted, and the command ends in error (code 1).

## Disable the trash

```yaml
austral_trash:
    enabled: false
```

The deletions are permanent again. The items already in the trash **stay hidden**: restore them or delete them from the Trash module, which still works. The configuration page shows a warning if some remain.

To only remove the module from the menu:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        trash: { enabled: false }
```

## Remove the bundle

> **Empty the trash before you remove the bundle.** Without its filter, all the items of the trash become visible on the site again.
