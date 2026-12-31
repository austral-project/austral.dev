# Refused submissions

[Contents](README.md)

The [antispam of form-bundle](../../form-bundle/en/antispam.md) refuses the submissions of robots. log-bundle counts them, so that you know which forms are targeted and whether the protection is well set.

## What is saved

One row per **form, check, masked IP address and day**, with the number of submissions and the time of the first and of the last one. A hundred submissions of the same robot during the day give one row.

The content that was sent is never kept, nor is the whole IP address.

## Enable it

You need form-bundle and the entity `AntispamRejection`. The Austral recipe creates it; otherwise, write it:

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\LogBundle;

use Austral\LogBundle\Entity\AntispamRejection as BaseAntispamRejection;
use Austral\LogBundle\Repository\AntispamRejectionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_log_antispam_rejection')]
#[ORM\Index(name: 'austral_log_antispam_rejection_day', columns: ['day'])]
#[ORM\Index(name: 'austral_log_antispam_rejection_last_seen', columns: ['last_seen'])]
#[ORM\Entity(repositoryClass: AntispamRejectionRepository::class)]
class AntispamRejection extends BaseAntispamRejection
{
}
```

Then create the table with a migration. Without this entity, nothing is counted, and the forms stay protected.

## In the back office

The menu **Log › Antispam rejections** is added by itself: the list, the last refusal first, with a filter by check and by date, and a search by form or IP address.

| Action | Role |
|--------|------|
| See the menu | `ROLE_LOG` |
| List | `ROLE_LOG_ANTISPAM` |
| Delete, delete all | `ROLE_LOG_ANTISPAM_DELETE`, `ROLE_LOG_ANTISPAM_TRUNCATE` |
| Export | `ROLE_LOG_ANTISPAM_DOWNLOAD` |

`php bin/console austral:admin:roles` creates these roles.

### Read the list

| You see | It means |
|------------|----------------|
| Many "Honeypot" or "Proof of work" | Robots, properly stopped |
| "Too many submissions" from many addresses | The limit may be too low |
| A single IP address for everyone | `framework.trusted_proxies` is missing |
| Regular "Token of the form" | A page is kept in the cache for too long |

## Configuration

```yaml
# config/packages/austral_log.yaml
austral_log:
    antispam:
        enabled: true
        retention_days: 30
        layers: []
        excluded_forms: []
```

| Key | Role |
|-----|------|
| `enabled` | `false`: nothing is counted, and the menu disappears |
| `retention_days` | Days kept. `0`: no purge |
| `layers` | Checks to count, all of them if the list is empty: `honeypot`, `token`, `delay`, `rate_limit`, `content`, `challenge` |
| `excluded_forms` | Names of the forms not to count |

The command `austral:log:purge`, to run [every day](suivre.md#the-purge), also deletes the rows that are too old. Its options `--days` and `--status` only apply to the errors.
