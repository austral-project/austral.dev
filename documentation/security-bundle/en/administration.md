# In the back office

[Contents](README.md)

As soon as admin-bundle is enabled, the bundle adds its modules to the back office. There is nothing to declare. The firewall remains to be written: see [Firewall and login](connexion.md#the-firewall-of-the-back-office).

## The modules

| Module | Address, after the path of the back office | Content |
|--------|-------------------------------------|---------|
| Administrators | `/security/admin-users` | `admin` accounts, and `root` ones for a root user |
| Users | `/security/users` | `user` accounts |
| Groups | `/security/groups` | The groups it inherits from, then one switch per right, arranged by module |
| Roles | `/security/roles` | The roles in the database |
| My account | `/me` | The signed-in account |

The lists of accounts can be exported to CSV and JSON. The dashboard offers "Add an administrator" and "Add a user" to those who have the right to.

## Give access to a module

1. Create a group and tick the rights you want.
2. Add the group to the account of the administrator.

### Inherit from another group

With "Inherits from", a group receives the rights of other groups, in addition to its own. Save to see them: a received right is ticked, locked, with the name of the group that gives it. It cannot be removed here, you can only add some.

The complete behavior is in [A group that inherits from another](utilisateurs.md#a-group-that-inherits-from-another).

### A team by site or by language

A group can limit its members to a part of the content:

| Field of the group | Visible when | Effect |
|-----------------|---------------|-------|
| Domains | There are several sites, with [domain-bundle](../../domain-bundle/en/administration.md#one-team-per-site) | They only see these sites and their content |
| Languages | The back office has at least two [content languages](../../admin-bundle/en/classe-admin.md#translated-content) | They only see the content in these languages |

- A group without a choice limits nothing. A member of the groups "Editors" (rights) and "Site A" (a domain) is limited to site A.
- The choices of several groups add up: with "Site B" too, they have sites A and B.
- Only the groups of the account count, not those they inherit from.
- A root account is never limited. A limited account does not see these fields: it cannot give more than it has.

In your code, `UserScopes` gives the choices of the signed-in account, or `null` if it is not limited:

```php
use Austral\SecurityBundle\Security\UserScopes;

$languages = $this->userScopes->get('languages');   // ['fr'], or null
```

### The roles

A role that is missing from the database is created when its switch is ticked. To create all the roles of the modules at once:

```bash
php bin/console austral:admin:roles --dry-run   # list them
php bin/console austral:admin:roles
```

The names follow the address of the module:

| Right | Role for `security/users` |
|-------|----------------------------|
| See the list | `ROLE_SECURITY_USERS` |
| Create, edit, delete | `ROLE_SECURITY_USERS_CREATE`, `_EDIT`, `_DELETE` |
| Enable from the list | `ROLE_SECURITY_USERS_CHANGE` |
| Export | `ROLE_SECURITY_USERS_DOWNLOAD` |

Each action also needs the role of the module.

## What an administrator cannot do

An administrator who is not root:

- does not see the root accounts and does not give this type;
- only gives the roles they have, and the groups whose rights they all have, those of the parents included. Same rule to choose the parent of a group. The other roles and groups of an account are kept;
- does not touch an account more powerful than theirs (see below);
- only sees, in a group, the rights they have;
- does not turn a role into another one they do not have, and does not delete a role they do not have;
- does not change the email of an account that receives its codes by email.

Nobody disables or deletes their own account. The email, the username and the password of your own account are changed in "My account".

### More powerful accounts

An account is more powerful as soon as it has **a role that the administrator does not have**, directly or through a group. `ROLE_USER_ACCESS`, the role of the `user` accounts, does not count.

| On this account, a non-root administrator | Allowed |
|-------------------------------------------|----------|
| Changes the email, the username or the password | No |
| Enables, disables, deletes or duplicates | No |
| Changes the type, the roles or the groups | No, even for a role they have |
| Changes the name, the language and the other fields | Yes |

A group that contains a role they do not have is protected in the same way: they can rename it, but not change its rights, delete it nor duplicate it.

The forbidden fields and buttons are hidden. A request sent by hand is refused too.

> - A group whose rights they **all** have can still be changed, even if a more powerful account is a member of it. The same goes for a role they have. For sensitive accounts, use a separate group, with a right that the other administrators do not have.
> - "Delete all" (`truncate: true`, disabled by default) stops at the first protected account or group. The deletion is done in batches of 100: the batches already processed are deleted.

With the [batch actions](../../admin-bundle/en/actions-en-masse.md), a protected account is ignored and the rest of the selection is processed.

These rules are checked when the page is shown, then when saving.

> **The right to edit the administrators remains sensitive.** With `ROLE_SECURITY_ADMIN_USERS_EDIT`, you can change the password of an administrator who has the same rights or fewer, then sign in in their place. You can also disable or delete this account, with `ROLE_SECURITY_ADMIN_USERS_CHANGE` and `ROLE_SECURITY_ADMIN_USERS_DELETE`. Only give these rights to people you trust.

Prefer the groups to the "Roles" field of an account: a group is changed once for all its members.

An account whose rights change is signed out: see [Remove a right right away](droits.md#remove-a-right-right-away). This is also your case if you change a group you are a member of.

## Rights by object

A role opens a whole module. With the rights by object, a user only works on the items they are the **owner** of, and on those given to one of their **groups**. Nothing changes as long as a module does not enable the option.

### 1. Create the tables

The recipe copies the entity `src/Entity/Austral/SecurityBundle/ObjectRight.php`. Without Flex, take it from `src/Skeleton/Entity/` of the bundle. Then:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

A project that does not use these rights can delete this entity: the bundle works without it.

### 2. Enable the option

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        recipes:
            objectRights: true
```

### 3. Give the `_ALL_OBJECTS` role

It is `ROLE_RECIPES_ALL_OBJECTS`, "See all the objects" in the form of a group. `php bin/console austral:admin:roles` creates it. Give it to those who must see everything.

> **The existing items have no owner.** From step 2, only root users and those who have this role see them. Give them an owner or groups before the others need them.

### What happens next

- Whoever creates or duplicates an item is its owner. The groups of the original are not copied.
- The form has an "Access to this object" block, to choose the owner and the groups. Only those who have `_ALL_OBJECTS` see it, unless you let [the owner share](#let-the-owner-share).
- An item given to a group is also open to the groups that inherit from it. Given to "Contributor", it is open to "Contributor Nantes", but not the other way round.
- **A right gives no role**: the owner of a recipe always needs `ROLE_RECIPES_EDIT` to edit it.
- A right belongs to the item, not to the module: it is the same in every module of this entity.
- When the owner is deleted, the item no longer has one. A deleted group leaves the rights.
- A right is deleted with its item. An item in the [trash](../../trash-bundle/en/README.md) keeps its own.

### Choose the groups offered

Only the groups marked **"Can be used to share"** are offered in this block. The box is unticked by default.

> **Tick it on at least one group, otherwise the list is empty.** Unticking it does not remove the accesses already given.

A group without any right can be used as a team: it only opens the items shared with it.

### Let the owner share

```yaml
austral_admin:
    modules:
        recipes:
            objectRights: true
            objectRightsSharing: true
```

The owner then sees the "Access to this object" block, with the groups only: their own and their parents, if they can be used to share. They do not change the owner.

- The groups added by a person who has `_ALL_OBJECTS` are kept, and a text says that they exist.
- Whoever has access through a group does not change the sharing.

### Give rights with code

For example to the existing items:

```php
use Austral\SecurityBundle\EntityManager\ObjectRightEntityManager;

public function __construct(private readonly ObjectRightEntityManager $rights)
{
}

// $recipe is already saved
$right = $this->rights->retrieveByObject($recipe) ?? $this->rights->create()
  ->setModule('recipes')
  ->setObjectClass($this->rights->objectClass($recipe))
  ->setObjectId((string) $this->rights->objectId($recipe));
$this->rights->update($right->setOwner($user)->addGroup($group));
```

> The entity must have a single identifier, text or integer. With a composite or binary identifier (types `uuid` and `ulid` of Symfony), the first query of the module throws an error: set `objectRights: false` on this module.

The behavior in the pages, the limits and the way to write your own rule are in [Rights](../../admin-bundle/en/droits.md#rights-by-object) of admin-bundle.

## Login and emails

The login page is always there. The others are enabled:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    mail:
        from: admin@example.com
        from_name: My recipes
    security:
        password_reset: true     # "forgotten password" page
        login_link: true         # also needs login_link in the firewall
```

With `symfony/mailer` and `mail.from`, admin-bundle sends the emails. Otherwise, write [the listener](liens-par-email.md#send-the-emails).

The login link is set up in the `austral_admin` firewall:

```yaml
login_link:
    check_route: austral_admin_security_login_link_check
    signature_properties: [ id, email, password, isActive ]
    lifetime: 600
    max_uses: 1
    check_post_only: true
    login_path: austral_admin_security_login
    default_target_path: austral_admin_index
```

## Two-factor authentication

Follow the first three steps of [Enable it](double-authentification.md#enable-it), then:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    security:
        two_factor: true
```

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            # ...
            two_factor:
                auth_form_path: austral_admin_security_two_factor
                check_path: austral_admin_security_two_factor_check
                default_target_path: austral_admin_index
                enable_csrf: true
            remember_me:
                # ...
                signature_properties: [ password, isActive, trustedTokenVersion ]

    access_control:
        # before the rule "login|logout|password"
        - { path: '^%austral_admin.path%/login/2fa', roles: IS_AUTHENTICATED_2FA_IN_PROGRESS }
```

The pages come from admin-bundle: delete `config/routes/scheb_2fa.yaml` if you do not use it for another firewall. The container refuses to be built if `SchebTwoFactorBundle`, `two_factor` in the firewall, or `trustedTokenVersion` with `remember_me` is missing.

People choose their method in "My account". A root user can remove the one of another account from its record. With the [passkeys](passkeys.md), they also have "Remove the passkeys".

## My account

Any user of the back office opens `/me`, without a particular role, and only sees their account there: name, email, username, password, language, theme and avatar.

The avatar is a picture, cropped to a square. Without a picture, it shows the initials on the chosen color. An administrator also sets the picture and the color of another account, when creating it or from its record.

Changing the email or the password asks for the current password. The email is protected because it receives the links and the codes.

The email and the username cannot be those of another account: the form explains it on the field.

## Customize

### Remove a module or an export

```yaml
austral_admin:
    modules:
        security:
            children:
                user: { enabled: false }
                admin-user: { downloadFormats: [ csv ] }
```

The keys are `admin-user`, `user`, `group` and `role`.

### Add a field to the form

Extend the class of the module. `biography` is the field added in [The entities of the project](utilisateurs.md#the-entities-of-the-project):

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\FormBundle\Field\TextField;
use Austral\SecurityBundle\Bridge\Admin\UserAdmin as BaseUserAdmin;

final class UserAdmin extends BaseUserAdmin
{
  public function configureFormMapper(FormAdminEvent $event): void
  {
    parent::configureFormMapper($event);
    $event->getMapper()->addFieldset('generalInformation')
      ->add(TextField::create('biography'));
  }
}
```

```yaml
# config/services.yaml
services:
    App\Admin\UserAdmin:
        parent: Austral\SecurityBundle\Bridge\Admin\UserAdmin
        tags: [ austral.admin ]
```

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        security:
            children:
                user:
                    class: App\Admin\UserAdmin
```

`parent` takes the arguments of the original service. The other classes are `AdminUserAdmin`, `GroupAdmin`, `RoleAdmin` and `AccountAdmin` (module `account`, at the root of `modules`). The fields are described in [form-bundle](../../form-bundle/en/champs.md).

> If you override `getEvents()`, keep the events of the original class: they carry the security checks of the saving.
