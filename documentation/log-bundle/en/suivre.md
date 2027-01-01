# Follow the errors

[Contents](README.md)

## The statuses

| Status | Meaning | If the error comes back |
|--------|------|---------------------|
| New | Not looked at yet | Stays new |
| In progress | Someone is taking care of it | Stays in progress |
| Resolved | Fixed | **Becomes new again** |
| Ignored | Known, not important | Stays ignored |
| Archived | Put away | **Becomes new again** |

In every case, the counter goes on. An error that comes back after it was resolved or archived is a **regression**: the date it came back is recorded.

So mark it "Resolved" once the fix is **online**, not before.

## In the back office

With admin-bundle, the menu **Log › Errors** is added by itself:

- the list, the last error seen first, with filters and search;
- the record of an error, with its last 20 occurrences: address, context, path in the code;
- the change of status, the deletion, the CSV and JSON export.

| Action | Role |
|--------|------|
| See the menu | `ROLE_LOG` |
| List | `ROLE_LOG_ERRORS` |
| Record | `ROLE_LOG_ERRORS_SHOW` |
| Change the status | `ROLE_LOG_ERRORS_STATUS` |
| Delete, delete all | `ROLE_LOG_ERRORS_DELETE`, `ROLE_LOG_ERRORS_TRUNCATE` |
| Export | `ROLE_LOG_ERRORS_DOWNLOAD` |

`php bin/console austral:admin:roles` creates these roles.

> An error shows addresses, user identifiers and paths of the code. Keep these roles for technical people.

To remove the menu:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        log:
            children:
                errors: { enabled: false }
```

## In your code

```php
use Austral\LogBundle\Enum\ErrorStatus;

$statusManager->change($error, ErrorStatus::Resolved);
$statusManager->changeAll($errors, ErrorStatus::Archived);   // number of errors changed
```

`change()` returns `false` if the error already had this status.

Always go through `StatusManager`: it records the date of the change, which the purge uses.

## The purge

```bash
php bin/console austral:log:purge
```

Deletes the errors **resolved or archived for more than 90 days**, with their occurrences. The errors that are new, in progress and ignored are never deleted.

The command also deletes the old [submissions refused](antispam.md#configuration) by the antispam.

| Option | Effect |
|--------|-------|
| `--dry-run` | Counts without deleting |
| `--days=30` | Another duration |
| `--status=archived` | A single status |

```yaml
austral_log:
    purge:
        after_days: 90    # 0: no purge
        statuses: [resolved, archived]
```

Example of a cron task, every night:

```
15 3 * * * cd /var/www/site && php bin/console austral:log:purge
```

## The report by email

A single email groups the new errors and the regressions. Nothing is sent when there is nothing new.

```bash
composer require symfony/mailer twig/twig
```

```yaml
austral_log:
    report:
        enabled: true
        frequency: daily         # hourly, daily or weekly
        recipients: [dev@example.com]
        from: site@example.com
        subject: Errors of the site
```

```
0 * * * * cd /var/www/site && php bin/console austral:log:report
```

**Run the command every hour, whatever the frequency**: it checks by itself whether it is time to send.

| Option | Effect |
|--------|-------|
| `--dry-run` | Shows the report without sending it |
| `--force` | Sends without waiting |

- An error is announced **only once**, even if it goes on. It is announced again if it comes back after it was resolved or archived.
- If the sending fails, the errors are taken again at the next run.
- If your emails go through Messenger, the sending is successful as soon as it is queued.

To change the email, copy these templates to `templates/bundles/AustralLogBundle/email/`: `report.html.twig` and `report.txt.twig`. They receive `report` and `subject`.
