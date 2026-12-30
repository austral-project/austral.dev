# Users, roles and groups

[Contents](README.md)

## How the rights are arranged

| Element | Role |
|---------|------|
| **Type** of the account | Says what the account is for: member, administrator, root |
| **Role** | A right, such as `ROLE_RECIPE_MODERATE` |
| **Group** | A set of roles, to give to several accounts |

An account has a single type, and as many roles and groups as needed. `getRoles()` puts all three together.

### The three types

| Type | Constant of `UserInterface` | Role given | Access |
|------|------------------------------|------------|-------|
| `user` | `USER_TYPE_USER` | `ROLE_USER_ACCESS` | The site. Default type |
| `admin` | `USER_TYPE_ADMIN` | `ROLE_ADMIN_ACCESS` | The back office, depending on its roles |
| `root` | `USER_TYPE_ROOT` | `ROLE_ROOT` | [Everything](droits.md#the-root-account) |

`isUser()`, `isAdmin()` and `isSuperAdmin()` test the exact type. These three roles come from the type: do not create them in the database. Giving the role `ROLE_ROOT` to an account does not make it a root account.

## Create and change an account

Inject `UserEntityManagerInterface`:

```php
use Austral\SecurityBundle\Entity\Interfaces\UserInterface;

$user = $this->users->create(['email' => 'jane@example.com', 'username' => 'jane']);
$user->setTypeUser(UserInterface::USER_TYPE_ADMIN)
  ->setPlainPassword($plainPassword)
  ->setIsActive(true);
$this->users->updateUser($user);
```

| Method | Looks for |
|---------|-------------|
| `retrieveByLogin($login)` | Email, or username |
| `retrieveByEmail($email)` | Email, ignoring capital letters |
| `retrieveUserById($id)` | Id |
| `retrieveLoginConflict($value, $id)` | **Another** account whose id, email or username is this value |

They all return `null` if the account does not exist, and also return the disabled accounts. The interface also has the methods of the [entity manager](../../entity-bundle/en/entity-manager.md) of Austral.

Good to know:

- a new account is **disabled**: call `setIsActive(true)`;
- `email` and `username` are required and unique. Without a chosen username, use the email;
- an email or a username cannot be the one of another account: see [One login, one account](#one-login-one-account);
- `setTypeUser()` refuses an unknown type;
- save the emails in lowercase. The login and the check for duplicates ignore capital letters.

> To change a password, use `setPlainPassword()` then `updateUser()`. The password is hashed by `updateUser()` or `update()`, not by a simple `flush()` of Doctrine. `setPassword()` expects a password that is **already hashed**.

### One login, one account

You sign in with your email or your username. For a login to never name two accounts, an email or a username cannot be the id, the email or the username of **another** account. The spaces around it and the capital letters are ignored. An account can have its own email as username.

| Where | What happens |
|----|-----------------|
| Forms of the back office | Message on the field |
| `austral:security:user` | Error, no account created |
| Your code, an API, an import | `LoginConflictException` at the `flush()`, nothing is saved |

In your forms, add the `UniqueLogin` constraint to show the message:

```php
use Austral\SecurityBundle\Validator\UniqueLogin;

$builder->add('email', EmailType::class, [
  'constraints' => [new UniqueLogin(userId: $user->getId())],
]);
```

### The technical identifier

`getUserIdentifier()` returns the **id** of the account, never its email nor its `username`. The session, "Stay signed in", the login link and the trusted devices use it: a user cannot choose a value that names someone else.

To show a person, use their name (`app.user` in Twig), `getUsername()` or `getEmail()`. The debug bar of Symfony shows the `username`.

## Give roles and groups

```php
$role = $this->roles->create()
  ->setRole('ROLE_RECIPE_MODERATE')
  ->setName('Recipes - moderate');
$group = $this->groups->create()
  ->setName('Moderators')
  ->setKeyname('moderators');
$group->addRole($role);
$this->groups->update($group);

$user->addGroup($group);
$this->users->updateUser($user);
```

Here, `$this->roles` is a `RoleEntityManager` and `$this->groups` a `GroupEntityManager`, in `Austral\SecurityBundle\EntityManager`.

| Method | Result |
|---------|----------|
| `RoleEntityManager::selectRoles()` | All the roles, arranged by technical name |
| `GroupEntityManager::retrieveByKeyname('moderators')` | A group |
| `$user->addSecurityRole($role)` | Gives a role without going through a group |

The name and the value of a role are unique. The key (`keyname`) of a group is not unique in the database.

### A group that inherits from another

A group can have parents: it receives their roles, in addition to its own. "Contributor Nantes" inherits from "Contributor" and adds a right. A role given later to "Contributor" goes to both.

```php
$nantes->addParent($contributor);
$this->groups->update($nantes);
```

| Method | Result |
|---------|----------|
| `getRoles()` | The group's own roles |
| `getRolesArray()` | The names of all its roles, parents included |
| `getParents()`, `getAllParents()` | The direct parents, all the parents |

- A group cannot remove a role received from a parent.
- A parent can have parents. A loop is refused: `addParent()` throws a `\LogicException`.
- When a parent is deleted, its children stay and lose the roles it gave.

An account whose roles or groups change is signed out, then receives its new rights: see [Remove a right right away](droits.md#remove-a-right-right-away).

## The entities of the project

The three classes of `src/Entity/Austral/SecurityBundle` are yours. Add your fields to them:

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\SecurityBundle;

use Austral\SecurityBundle\Entity\User as BaseUser;
use Austral\SecurityBundle\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_security_user')]
#[ORM\Entity(repositoryClass: UserRepository::class)]
class User extends BaseUser
{
  #[ORM\Column(name: 'biography', type: 'text', nullable: true)]
  protected ?string $biography = null;

  public function getBiography(): ?string
  {
    return $this->biography;
  }

  public function setBiography(?string $biography): self
  {
    $this->biography = $biography;

    return $this;
  }
}
```

Then create a migration. A repository of your own must extend the one of the bundle (`UserRepository`, `RoleRepository` or `GroupRepository`).

To link one of your entities to an account, target the interface. The bundle replaces it with your class:

```php
#[ORM\ManyToOne(targetEntity: UserInterface::class)]
#[ORM\JoinColumn(name: 'author_id', referencedColumnName: 'id', onDelete: 'SET NULL')]
private ?UserInterface $author = null;
```

To store the classes elsewhere, say where they are:

```yaml
austral_security:
    entities:
        user:   App\Entity\Member
        role:   App\Entity\Role
        group:  App\Entity\Group
```

Then also adapt the key of `password_hashers`.

### Fields already present

| Field | Content |
|-------|---------|
| `email`, `username`, `password` | The login |
| `firstname`, `lastname` | The name. `getInitial()` gives the initials |
| `isActive`, `typeUser` | The state and the type of the account |
| `language`, `interfaceTheme` | Language and theme of the back office |
| `avatar`, `avatarColor` | An [image file](../../entity-file-bundle/en/champs-fichier.md) and a hexadecimal color (`#rgb` or `#rrggbb`). `setAvatarColor()` ignores any other value. They are changed in the back office, in ["My account"](administration.md#my-account) and in the record of an account |
| `passwordReset…`, `twoFactor…` | Used by the bundle. Do not change them |

The columns of the two-factor authentication exist even if it is not enabled.

## On the command line

```bash
# create an account
php bin/console austral:security:user --email=jane@example.com --admin --create

# change its password
php bin/console austral:security:user --email=jane@example.com

# installation script: does nothing if the account exists
php bin/console austral:security:user --email=you@example.com --root --create --if-not-exist
```

All the options are in the [reference](reference.md#australsecurityuser).

> - Without `--create`, an unknown email asks for a confirmation before the account is created.
> - Changing a password **enables** the account again. Add `--disabled` for it to stay disabled.
> - With `--password`, the password stays in the history of the terminal. Prefer the hidden question.
> - With `--no-interaction`, the command asks no question. It fails if the email is unknown without `--create`, if a new account has no `--password`, or if there is nothing to change. Without `--password`, it can still change the type or the state of an account.
