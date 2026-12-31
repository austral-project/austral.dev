# log-bundle

`austral/log-bundle` saves the errors of your site in the database, groups them and lets you follow them until they are fixed. It also counts the form submissions refused by the antispam.

To know **who changed what** in the back office, rather see [activity-bundle](../../activity-bundle/en/README.md).

A page that crashes 300 times gives **one** error with a counter, not 300 lines in a file.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, what is saved |
| [Follow the errors](suivre.md) | Everyone | Statuses, back office, purge, report by email |
| [The refused submissions](antispam.md) | Projects with form-bundle | Count what the antispam stops |
| [Save an error](enregistrer.md) | Developers | The logger, grouping, context, masked data |
| [Reference](reference.md) | Everyone | Configuration, services, events, tables |

## Requirements

- PHP 8.4 or later
- Symfony 7.4, with MonologBundle
- Doctrine ORM 3, with [entity-bundle](../../entity-bundle/en/README.md)

## Installation

```bash
composer require austral/log-bundle
```

With the Austral recipes, Symfony Flex declares the bundle, creates the configuration and the entities. Then create the tables:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

That is all: errors are saved from now on. There is nothing to add in `config/packages/monolog.yaml`.

<details>
<summary>Without the recipes</summary>

Declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\LogBundle\AustralLogBundle::class => ['all' => true],
];
```

Then create the two entities:

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\LogBundle;

use Austral\LogBundle\Entity\ErrorLog as BaseErrorLog;
use Austral\LogBundle\Repository\ErrorLogRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_log_error')]
#[ORM\Index(name: 'austral_log_error_status', columns: ['status'])]
#[ORM\Index(name: 'austral_log_error_last_seen', columns: ['last_seen'])]
#[ORM\Entity(repositoryClass: ErrorLogRepository::class)]
class ErrorLog extends BaseErrorLog
{
}
```

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\LogBundle;

use Austral\LogBundle\Entity\ErrorOccurrence as BaseErrorOccurrence;
use Austral\LogBundle\Repository\ErrorOccurrenceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_log_error_occurrence')]
#[ORM\Entity(repositoryClass: ErrorOccurrenceRepository::class)]
class ErrorOccurrence extends BaseErrorOccurrence
{
}
```

The third entity, `AntispamRejection`, is optional: see [The refused submissions](antispam.md#enable-it).

</details>

## What is saved

| Origin | Saved |
|---------|------------|
| Page that crashes (errors 500 and above) | Yes |
| Command that crashes | Yes |
| Failed Messenger message | Yes, after the last attempt |
| `$logger->error()` in your code | Yes |
| `$logger->warning()` and below | No |
| Page not found, access denied (4xx errors) | No, unless asked for |

The log files of Symfony do not change: the bundle comes in addition to them.

To also save some 4xx errors:

```yaml
# config/packages/austral_log.yaml
austral_log:
    capture_client_errors: [403]
```

> Avoid `404` on a public site: robots constantly try addresses that do not exist.

## To plan in production

| Command | When | Effect |
|----------|-------|-------|
| `austral:log:purge` | Every day | [Deletes the old settled errors](suivre.md#the-purge), and the old [refused submissions](antispam.md#configuration) |
| `austral:log:report` | Every hour, if the report is enabled | [Sends the new errors](suivre.md#the-report-by-email) |

## What if the database no longer answers?

Saving never crashes the site. If the database is down, the error stays in the log files, and the bundle does not insist until the next request.

An error that occurs during a cancelled transaction is kept: it is written through a separate connection. So do not delete the log files: they remain your safety net.

## Place in Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  log-bundle  ←  admin-bundle (facultatif)
```
