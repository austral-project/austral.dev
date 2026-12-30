# Read the log

[Contents](README.md)

## In the back office

With admin-bundle, the menu **Log › Activity** is added, next to the errors of log-bundle. An entry is neither created nor changed by hand. You find there:

- the list of the entries, the last one first: date, action, item, module, user;
- the filters by action, module, user, source and date, the search by name and identifier of item;
- the record of an entry: the details, the values before and after, and a link to the item if you can edit it;
- the CSV and JSON export, **without** the values before and after;
- the [deletion](#delete-entries) of one entry or of all of them.

The configuration page of the back office checks that the recording is active, that the table exists and that the purge is set.

## The rights

| Action | Role |
|--------|------|
| See the menu | `ROLE_LOG` |
| List | `ROLE_LOG_ACTIVITY` |
| Record, with the values | `ROLE_LOG_ACTIVITY_SHOW` |
| Export | `ROLE_LOG_ACTIVITY_DOWNLOAD` |
| Delete an entry | `ROLE_LOG_ACTIVITY_DELETE` |
| Delete all | `ROLE_LOG_ACTIVITY_TRUNCATE` |

`php bin/console austral:admin:roles` creates these roles. Give them only to the people who can see what the others do, and the last two to nobody, unless there is a particular need: a root user can already delete.

Then, people only read what concerns their modules:

| Entry | Read by |
|--------|---------|
| Of a module | Those who can list this module |
| Of a module with the [rights by object](../../admin-bundle/en/droits.md#rights-by-object) | Those who also have its `_ALL_OBJECTS` role. The others read none of them |
| Without a module or an item (login, free entry) | All those who have `ROLE_LOG_ACTIVITY` |
| With an item but without a module, or of a module that has disappeared | A root user |

## Delete entries

An entry is deleted from the list, and "Delete all" empties the log. People only delete the entries they can read. Keep these two rights for root users, who have them without a role to give.

A deletion always leaves a trace: a single entry "Log entries deleted" (`clear`) per operation. It keeps who, when, the number of entries deleted and their period, for example `230 (2026-01-02 10:00 - 2026-08-19 10:00)`. The deleted content is not kept.

- The trace is written even if `clear` is not in `actions` or if the `log` module is excluded. Only `enabled: false` prevents it.
- All those who have `ROLE_LOG_ACTIVITY` read this trace.
- It is **locked**: nobody can delete it in the back office, not even a root user. "Delete all" leaves it in place. Only the [purge](#the-purge) deletes it, with the other entries that are too old.

To forbid the deletion to everyone, root included:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        log:
            children:
                activity:
                    disabledActions: [create, edit, duplicate, toggle, sort, delete, truncate]
```

## Remove the menu

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        log:
            children:
                activity: { enabled: false }
```

The recording goes on. To stop it too:

```yaml
# config/packages/austral_activity.yaml
austral_activity:
    enabled: false
```

The entries already there remain readable.

## Change the record

Copy the template to `templates/bundles/AustralActivityBundle/admin/activity.html.twig`.

## The purge

```bash
php bin/console austral:activity:purge
```

Deletes the entries that are more than 365 days old.

| Option | Effect |
|--------|-------|
| `--dry-run` | Counts without deleting |
| `--days=90` | Another duration, 1 day at least |

```yaml
austral_activity:
    purge:
        after_days: 365    # 0: no purge
```

Example of a cron task, every night:

```
30 3 * * * cd /var/www/site && php bin/console austral:activity:purge
```

Deleting a user or an item does not delete its entries: they stay until the purge, or until they are deleted in the back office. The purge leaves no entry in the log.
