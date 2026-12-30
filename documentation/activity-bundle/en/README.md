# activity-bundle

`austral/activity-bundle` keeps the log of the back office: who did what, when, on which item, with the values before and after.

Not to be confused with [log-bundle](../../log-bundle/en/README.md), which saves the **technical errors** of the site.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, what is recorded |
| [Read the log](journal.md) | Everyone | Back office, rights, purge |
| [Values and personal data](donnees.md) | Everyone | Before and after, masked values, what to plan |
| [Record your actions](enregistrer.md) | Developers | Add an entry from your code |
| [Reference](reference.md) | Everyone | Configuration, command, services, table |

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3, with [entity-bundle](../../entity-bundle/en/README.md)

## Installation

```bash
composer require austral/activity-bundle
```

With the Austral recipes, Symfony Flex declares the bundle, creates the configuration and the entity. Then create the table:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

> **Recording starts right away**, with the names of the people. Read [Personal data](donnees.md#personal-data) before you go online.

<details>
<summary>Without the recipes</summary>

Declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\ActivityBundle\AustralActivityBundle::class => ['all' => true],
];
```

Create the entity `src/Entity/Austral/ActivityBundle/Activity.php`:

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\ActivityBundle;

use Austral\ActivityBundle\Entity\Activity as BaseActivity;
use Austral\ActivityBundle\Repository\ActivityRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_activity')]
#[ORM\Index(name: 'austral_activity_created_at', columns: ['created_at'])]
#[ORM\Index(name: 'austral_activity_object', columns: ['object_class', 'object_id'])]
#[ORM\Index(name: 'austral_activity_user', columns: ['user_id'])]
#[ORM\Entity(repositoryClass: ActivityRepository::class)]
class Activity extends BaseActivity
{
}
```

And turn off the recording during your tests, as the recipe does:

```yaml
# config/packages/austral_activity.yaml
when@test:
    austral_activity:
        enabled: false
```

</details>

## What is recorded

| Action | When |
|--------|-------|
| `create`, `update` | A form of the back office is saved. `update` only if a value has changed |
| `delete` | An item is deleted. One entry per item for a selection or a whole list |
| `trash`, `restore`, `purge` | With [trash-bundle](../../trash-bundle/en/README.md): moved to the trash, restored, permanently deleted |
| `duplicate` | An item is duplicated: the entry is about the copy |
| `change` | A value is changed from the list (switch, status) |
| `sort` | The order of a list changes: a single entry, with the positions |
| `batch` | A batch action of your application: one entry per item |
| `login`, `logout` | Login to the back office (firewall `austral_admin`). With two-factor authentication, after the code |
| `clear` | Entries of the log are deleted in the back office: [a single entry](journal.md#delete-entries), with their number and their period |

Each entry keeps the action, the module, the item, the user, the source and the date. The item and the user are kept **as text**: the entry remains readable when they are deleted.

With domain-bundle, an account [limited to some sites](../../domain-bundle/en/administration.md#one-team-per-site) only reads the entries of their content.

The source is "Administration" for a page of the back office, "Other" for the rest: MCP server, command, your code.

## What is not recorded

- **Your own code**: a command or a controller must [record its actions itself](enregistrer.md).
- **The actions added to a module** with `extendActions`: the bundle does not know what they do.
- **The button that creates a translation**. The changes saved afterwards in the form are recorded.
- **The IP address.**
- An action that was not saved in the database: if the form fails, there is no entry.

## What if the log breaks down?

It never blocks an action. The entry is lost and the error is written in the logs.

> The log is not a proof: a person who has access to the database can change it, and a user who has the role can [delete entries](journal.md#delete-entries).

## To plan in production

| Command | When | Effect |
|----------|-------|-------|
| `austral:activity:purge` | Every day | [Deletes the entries that are too old](journal.md#the-purge) |

Without this command, the entries are kept without a limit.

## Place in Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  activity-bundle  ←  admin-bundle, trash-bundle (facultatifs)
```
