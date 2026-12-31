# Reference

[Contents](README.md)

## Configuration

Default values:

```yaml
# config/packages/austral_log.yaml
austral_log:
    enabled: true
    level: error
    capture_client_errors: []
    connection: default
    occurrences_limit: 50
    purge:
        after_days: 90
        statuses: [resolved, archived]
    antispam:
        enabled: true
        retention_days: 30
        layers: []
        excluded_forms: []
    report:
        enabled: false
        frequency: daily
        recipients: []
        from: ~
        subject: Errors of the site
        limit: 50
    entities:
        error: App\Entity\Austral\LogBundle\ErrorLog
        occurrence: App\Entity\Austral\LogBundle\ErrorOccurrence
        antispam_rejection: App\Entity\Austral\LogBundle\AntispamRejection
```

| Key | Role |
|-----|------|
| `enabled` | `false`: nothing is saved. The recipe sets it to `false` for the tests |
| `level` | Minimum level: `error`, `critical`, `alert` or `emergency` |
| `capture_client_errors` | 4xx codes to save too |
| `connection` | Doctrine connection of the tables |
| `occurrences_limit` | Occurrences kept per error, from 1 to 1000 |
| `purge.*` | [The purge](suivre.md#the-purge) |
| `antispam.*` | [The refused submissions](antispam.md#configuration) |
| `report.*` | [The report](suivre.md#the-report-by-email). `limit`: errors listed, the others are counted |
| `entities` | Your classes, if they are elsewhere |

`recipients` and `from` are required when the report is enabled.

## Commands

| Command | Options |
|----------|---------|
| `austral:log:purge` | `--days`, `--status`, `--dry-run` |
| `austral:log:report` | `--force`, `--dry-run`. Only exists if the report is enabled |

## Services

| Public alias | Class (`Austral\LogBundle\…`) | Role |
|--------------|--------------------------------|------|
| `austral.log.status_manager` | `Status\StatusManager` | Change a status |
| `austral.log.purger` | `Purge\ErrorPurger` | `count()` and `purge()` |
| `austral.log.reporter` | `Report\ErrorReporter` | Prepare and send the report |
| `austral.log.recorder` | `Record\ErrorRecorder` | Write in the database. `getLastFailure()` says why a write failed |
| `austral.entity_manager.error_log` | `EntityManager\ErrorLogEntityManager` | Read and delete the errors |

The classes can also be injected in a constructor.

## Events

| Constant | Name | When |
|-----------|-----|--------|
| `LogEvents::STATUS_CHANGED` | `austral.log.status_changed` | After a change of status |
| `LogEvents::PURGED` | `austral.log.purged` | After a purge: `errors`, `occurrences`, `before`, `statuses` |

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\LogBundle\Enum\ErrorStatus;
use Austral\LogBundle\Event\ErrorStatusChangedEvent;
use Austral\LogBundle\Event\LogEvents;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: LogEvents::STATUS_CHANGED)]
final class ErrorResolvedListener
{
  public function __construct(private readonly LoggerInterface $logger)
  {
  }

  public function __invoke(ErrorStatusChangedEvent $event): void
  {
    if (ErrorStatus::Resolved === $event->getStatus())
    {
      $this->logger->info('Error resolved: {message}', ['message' => $event->error->getMessage()]);
    }
  }
}
```

`previousStatus` gives the old status.

> A regression dispatches **no event**: the error is written directly in SQL. To know about it, use the report or `getRegressedAt()`.

## Tables

| Entity | Table | Content |
|--------|-------|---------|
| `ErrorLog` | `austral_log_error` | One row per error: message, file, status, counter, dates |
| `ErrorOccurrence` | `austral_log_error_occurrence` | One row per occurrence kept |
| `AntispamRejection` | `austral_log_antispam_rejection` | [The refused submissions](antispam.md), optional |

You can add fields, as long as they accept an empty value or have a default value **in the database**. Do not rename the existing columns: the bundle writes them by their name.

## No error appears?

1. Is `austral_log.enabled` set to `true` in this environment?
2. Do the tables exist? Run the migrations.
3. Is it a 4xx error, or a `warning`? They are not saved.
4. Otherwise, `getLastFailure()` of the service `austral.log.recorder` gives the reason.
