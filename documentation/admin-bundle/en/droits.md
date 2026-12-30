# Rights

[Contents](README.md)

## Three types of users

| Type | Access |
|------|-------|
| Root | Everything, without a role to give |
| Administrator | The back office, then only what their roles allow |
| User | No access to the back office |

An administrator receives their roles from their groups, or directly. This is managed in the **Security** menu, provided by security-bundle: see [In the back office](../../security-bundle/en/administration.md).

## One role per action

The role is `ROLE_`, the path of the module, then the action:

| Action | Role of the module `cooking/recipes` |
|--------|----------------------------------|
| Open the module, see the list | `ROLE_COOKING_RECIPES` |
| Create | `ROLE_COOKING_RECIPES_CREATE` |
| Edit, sort, create a translation, [edit from the site](modifier-depuis-le-site.md) | `ROLE_COOKING_RECIPES_EDIT` |
| Duplicate | `ROLE_COOKING_RECIPES_DUPLICATE` |
| Delete | `ROLE_COOKING_RECIPES_DELETE` |
| Delete all | `ROLE_COOKING_RECIPES_TRUNCATE` |
| Change a value from the list | `ROLE_COOKING_RECIPES_CHANGE` |
| Export | `ROLE_COOKING_RECIPES_DOWNLOAD` |
| Added action `archive` | `ROLE_COOKING_RECIPES_ARCHIVE` |

- An action **also** needs the role of the module: `_EDIT` alone is not enough.
- A container opens as soon as one of its children is allowed. It does not need its own role.
- The dashboard and "My account" are open to every administrator.

> The role comes from the address. Changing `route` or moving a module changes its roles, and the groups lose their access. Fix the base of the role in this case:

```yaml
recipes:
    route: dishes
    security_key: cooking/recipes     # ROLE_COOKING_RECIPES…
```

## Create the roles in the database

```bash
php bin/console austral:admin:roles --dry-run   # shows the missing roles
php bin/console austral:admin:roles             # creates them
```

Run it after you add a module, or during the deployment. It deletes nothing. The form of a group also creates a missing role when you give it.

The name of a role is made with the `name` option of the modules: "Cooking / Recipes - edit". Two roles cannot have the same name: the command then stops without writing anything. Change one of the `name` options.

In the form of a group, each right is a switch, arranged by module. Its text is `roles.<action>`, to translate for your own actions. An administrator can only give the rights they have themselves.

## Add a role that is not an action

Does your code check a right of its own, for example the access to an area of the site? Declare its role in a module, with a name:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        cooking:
            roles:
                ROLE_COOKING_CLUB: club-access
```

```yaml
# translations/austral.en.yaml
roles:
  club-access: Open the club area
```

The command creates it with the others ("Cooking - club-access"), and the form of a group shows it with the rights of the module. With the attribute, write `roles: ['ROLE_COOKING_CLUB' => 'club-access']`.

- `ROLE_COOKING_CLUB: false` removes a role declared by a bundle. A disabled module declares none.
- A role starts with `ROLE_`, followed by capital letters, digits and `_`. `ROLE_ROOT`, `ROLE_ADMIN_ACCESS` and `ROLE_USER_ACCESS` are refused: they come from the type of user.

## Check a right

In an event of the back office:

```php
if ($event->getModule()->isGranted('delete'))
{
  // ...
}
```

Give the entity as second argument when you know it, `isGranted('delete', $recipe)`: the [rights by object](#rights-by-object) are then checked too.

Without an argument, `isGranted()` tests the opening of the module. The answer is `false` for a disabled action, even as root.

In a service, with the path of the module:

```php
$this->modules->create('cooking/recipes')->isGranted('edit');   // Austral\AdminBundle\Module\ModuleFactory
```

Everywhere else, the role is enough: `is_granted('ROLE_COOKING_RECIPES_EDIT')`. See [Check the rights](../../security-bundle/en/droits.md).

## Limit the visible entities

To limit a team to a site or to a language, there is nothing to code: set up its [group](../../security-bundle/en/administration.md#a-team-by-site-or-by-language).

Roles apply to a whole module. To show only certain entities, add the condition in [`configureQuery()`](classe-admin.md#the-query). It applies to the list, editing, deletion, export and your actions: a forbidden entity answers 404, even if someone guesses its address.

## Rights by object

A role opens a whole module. With the rights by object, a user only works on certain items, for example their own recipes. The option is disabled by default:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        recipes:
            objectRights: true
```

With the attribute: `#[AsAdminModule(…, objectRights: true)]`.

The rule is provided by [security-bundle](../../security-bundle/en/administration.md#rights-by-object): each item has an **owner** and **groups**. You can also [write your own](#write-your-rule). Without any rule, the cache is not built.

- The roles of the module remain necessary: a rule only removes rights.
- The module gains the role `_ALL_OBJECTS` (`ROLE_RECIPES_ALL_OBJECTS`), "See all the objects" in the form of a group. Whoever has it is not limited. A root user always has it.
- A forbidden item does not exist for the user: absent from the list and from the export, 404 on its form.
- A visible item whose action is refused does not have the button, and the action answers 403.
- With [mcp-bundle](../../mcp-bundle/en/README.md), the AI of a user has the same limits as the user.

> **The existing items have no owner.** As soon as the option is enabled, only root users and those who have `_ALL_OBJECTS` see them. Give this role beforehand.

### Share your items

`objectRightsSharing: true`, with `objectRights: true`, lets the owner of an item open it to their own groups. Without this option, only those who have `_ALL_OBJECTS` give an item to a group. The cache is not built if `objectRights` is missing.

With the attribute: `#[AsAdminModule(…, objectRights: true, objectRightsSharing: true)]`. The groups offered are chosen in [security-bundle](../../security-bundle/en/administration.md#choose-the-groups-offered).

### For every module

`austral_admin.object_rights: true` enables the option **everywhere**, including on users, roles, email templates and domains. Exclude what must not have it:

```yaml
austral_admin:
    object_rights: true
    modules:
        security:
            children:
                admin-user: { objectRights: false }
                user:       { objectRights: false }
                group:      { objectRights: false }
                role:       { objectRights: false }
```

"My account" is not concerned.

### Write your rule

```php
<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Recipe;
use Austral\AdminBundle\Module\Module;
use Austral\AdminBundle\Security\ObjectRightRuleInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

final class AuthorRule implements ObjectRightRuleInterface
{
  public function __construct(private readonly Security $security)
  {
  }

  public function restrict(Module $module, QueryBuilder $queryBuilder, string $rootAlias, string $context): void
  {
    if (Recipe::class !== $module->getEntityClass())
    {
      return;
    }
    $queryBuilder
      ->andWhere("{$rootAlias}.author = :author_rule")
      ->setParameter('author_rule', $this->security->getUser()?->getUserIdentifier());
  }

  public function isGranted(Module $module, string $action, object $object): bool
  {
    return !$object instanceof Recipe || $object->getAuthor() === $this->security->getUser()?->getUserIdentifier();
  }
}
```

- The class is recognized as a service by itself.
- Here, `author` contains the **id** of the account: this is what [`getUserIdentifier()`](../../security-bundle/en/utilisateurs.md#the-technical-identifier) returns.
- `restrict()` limits the queries, with `andWhere()` only. `isGranted()` answers for one item and one action. Both must say the same thing.
- **Each rule is a veto**: they must all agree. They are called for every module that has the option: return right away for an entity that does not concern you.
- If you do not use the owners and the groups, delete the `ObjectRight` entity from the project. Otherwise both rules apply.

### What is not limited

- The choices of an `EntityField` or an `EntityFilter`, the numbers of the dashboard and your own queries. They can show the **name** of a forbidden item: use their `query_builder` option.
- In a list with sub-items, a child whose parent is hidden is not shown, even if the user has the right to it.
- Sorting by hand is refused without `_ALL_OBJECTS`, because it changes the position of every item.

## Limit an action depending on the entity

Does your rule concern a single action? For a deletion, refuse it with a message:

```php
use Austral\AdminBundle\Event\DeleteAdminEvent;

public function getEvents(): array
{
  return [AdminEvents::DELETE => 'refusePublished'];
}

protected function refusePublished(DeleteAdminEvent $event): void
{
  $recipe = $event->getObject();
  if ($recipe instanceof Recipe && $recipe->getIsPublished())
  {
    $event->refuse('recipes.refused.published');    // translation key, austral domain
  }
}
```

In a deletion of several items, the others are deleted and the refusals are counted.

For another action, hide its button and check again when it is executed.

> Hiding a button or a link of the menu is never a protection. Only the role, `configureQuery()`, the rights by object and the check at the time of the action count.
