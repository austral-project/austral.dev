# trash-bundle

`austral/trash-bundle` adds a trash: a deleted item disappears from the site and from the back office, then it is restored with its links, or permanently deleted.

The back office shows who deleted what, and when.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, choose the entities |
| [Use the trash](corbeille.md) | Everyone | Back office, rights, purge, disable it, remove the bundle |
| [Linked objects](objets-lies.md) | Developers | What follows the item, what blocks the deletion, limits |
| [In your code](dans-le-code.md) | Developers | Move to the trash, restore, events |
| [Reference](reference.md) | Everyone | Configuration, command, services, table |

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3, with [entity-bundle](../../entity-bundle/en/README.md)

## Installation

```bash
composer require austral/trash-bundle
```

With the Austral recipes, Symfony Flex declares the bundle, creates the configuration and the entity. Then create the table:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

> **In production, run the migration before you put the new code online.** Each query on an entity that has a trash reads the table `austral_trash_item`, on the site too. Without this table, these queries fail.

There is no Doctrine filter to declare: the bundle adds its own.

<details>
<summary>Without the recipes</summary>

Declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\TrashBundle\AustralTrashBundle::class => ['all' => true],
];
```

Then create the entity `src/Entity/Austral/TrashBundle/TrashItem.php`:

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\TrashBundle;

use Austral\TrashBundle\Entity\TrashItem as BaseTrashItem;
use Austral\TrashBundle\Repository\TrashItemRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: BaseTrashItem::TABLE)]
#[ORM\UniqueConstraint(name: 'austral_trash_item_object', columns: ['object_class', 'object_id'])]
#[ORM\Index(name: 'austral_trash_item_deleted_at', columns: ['deleted_at'])]
#[ORM\Entity(repositoryClass: TrashItemRepository::class)]
class TrashItem extends BaseTrashItem
{
}
```

</details>

## Choose the entities

Nothing goes to the trash as long as an entity does not implement `TrashableInterface`. This interface has no method and adds no column:

```php
use Austral\Contracts\Trash\TrashableInterface;

class Recipe extends Entity implements TrashableInterface
{
  // ...
}
```

Also add it to the entities deleted with this one, for example the steps of a recipe: see [Linked objects](objets-lies.md).

The entity must be in the default entity manager and have a single identifier: text, GUID or integer.

> An entity with a composite or binary identifier (type `uuid` of Symfony) never goes to the trash: it is really deleted, without a warning.

That is all. In the back office, the confirmation now says that the item goes to the trash, and for how many days.

## What happens at the deletion

The item **does not change** in its table. A row is added to the trash: the item, its name, its module, the date and the user. A Doctrine filter then hides it from all the queries: DQL, `find()`, collections and joins.

| Deletion | Result |
|-------------|----------|
| Delete, delete all, batch deletion in the back office | Trash |
| `$entityManager->remove()` in your code | **Permanent**: use [`TrashManager`](dans-le-code.md) |
| SQL query written by hand | Permanent |

## To plan in production

| Command | When | Effect |
|----------|-------|-------|
| `austral:trash:purge` | Every day | [Permanently deletes the items that are too old](corbeille.md#the-purge) |

Without this command, nothing is deleted automatically.

## With the other Austral bundles

Nothing to configure: each link is enabled when the bundle is installed.

| Bundle | Effect |
|--------|-------|
| [admin-bundle](../../admin-bundle/en/README.md) | The deletions go to the trash, the Trash module is added |
| [seo-bundle](../../seo-bundle/en/README.md) | The published URLs of the item are unpublished, then published again when it is restored, except those whose state has changed in the meantime |
| [cache-bundle](../../cache-bundle/en/README.md) | The cached renders and results of the item are cleared |
| [elastic-search-bundle](../../elastic-search-bundle/en/README.md) | The item leaves the search index, then comes back to it when it is restored |
| [activity-bundle](../../activity-bundle/en/README.md) | Moves to the trash, restorations and permanent deletions are recorded in the log |

## Place in Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  trash-bundle  ←  admin-bundle (facultatif)
```
