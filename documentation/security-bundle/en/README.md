# security-bundle

`austral/security-bundle` manages the users of an Austral application: accounts, roles, groups, forgotten password, login link, two-factor authentication and passkeys.

It relies on the security of Symfony: the bundle provides the entities and the services, your project keeps its firewall and its pages. The Austral back office uses it, but it also works without it, for a member area for example.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first member area |
| [Users, roles and groups](utilisateurs.md) | Everyone | Types of accounts, entities of the project, command |
| [Firewall and login](connexion.md) | Everyone | `security.yaml`, sessions, checklist before going live |
| [Forgotten password and login link](liens-par-email.md) | Everyone | The two links sent by email |
| [Check the rights](droits.md) | Everyone | Roles, voters, root account |
| [Two-factor authentication](double-authentification.md) | Everyone | Code of an app or received by email |
| [Passkeys](passkeys.md) | Everyone | Sign in with your fingerprint, your face or your device |
| [Sign in with your phone](connexion-par-telephone.md) | Everyone | A QR code, for a computer without a passkey |
| [In the back office](administration.md) | Projects with admin-bundle | Manage the accounts and the groups, teams by site or by language, rights by object and sharing, "My account" |
| [Reference](reference.md) | Everyone | Configuration, services, commands, events |

## Requirements

- PHP 8.4 or later, with the extensions `mbstring` and `sodium`
- Symfony 7.4
- Doctrine ORM 3.7 or later, with DoctrineBundle
- entity-bundle and entity-file-bundle, installed with the bundle

This documentation assumes that you know the `security.yaml` file of Symfony.

## Installation

```bash
composer require austral/security-bundle
```

The Symfony Flex recipe of Austral registers the bundle, copies the entities and creates `config/packages/austral_security.yaml`.

### Without Symfony Flex

1. Declare the bundles in `config/bundles.php`:

   ```php
   return [
       // ...
       Symfony\Bundle\SecurityBundle\SecurityBundle::class => ['all' => true],
       Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
       Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
       Austral\EntityFileBundle\AustralEntityFileBundle::class => ['all' => true],
       Austral\SecurityBundle\AustralSecurityBundle::class => ['all' => true],
   ];
   ```

2. Copy the entities `User`, `Role` and `Group` to `src/Entity/Austral/SecurityBundle`:

   ```bash
   mkdir -p src/Entity/Austral/SecurityBundle
   cp vendor/austral/security-bundle/src/Skeleton/Entity/*.php src/Entity/Austral/SecurityBundle/
   ```

3. Add the common part of the security:

   ```yaml
   # config/packages/austral_security.yaml
   security:
       role_hierarchy:
           ROLE_ROOT: [ ROLE_ADMIN_ACCESS, ROLE_USER_ACCESS ]

       password_hashers:
           App\Entity\Austral\SecurityBundle\User: 'auto'

       providers:
           austral_security_user:
               id: austral.security.user_provider
   ```

> The recipe sets `two_factor.encryption_key` with an environment variable. Without `SchebTwoFactorBundle`, this setting has no effect: see [Two-factor authentication](double-authentification.md#enable-it) to enable it.

### Create the tables and the first account

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
php bin/console austral:security:user --email=you@example.com --root --create
```

The password is asked for and is not shown.

## First example: a member area

A recipe application, with a page `/account` reserved for members.

### 1. The firewall

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            lazy: true
            provider: austral_security_user
            user_checker: austral.security.user_checker
            form_login:
                login_path: app_login
                check_path: app_login
                default_target_path: app_account
                enable_csrf: true
            logout:
                path: app_logout
                target: app_home

    access_control:
        - { path: ^/account, roles: ROLE_USER_ACCESS }
```

`app_account` and `app_home` are the routes of your `/account` page and of your homepage.

Two services come from the bundle: `austral_security_user` looks for the account, `austral.security.user_checker` refuses a disabled account.

### 2. The login page

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class LoginController extends AbstractController
{
  #[Route('/connexion', name: 'app_login', methods: ['GET', 'POST'])]
  public function login(AuthenticationUtils $authenticationUtils): Response
  {
    return $this->render('security/login.html.twig', [
      'last_username' => $authenticationUtils->getLastUsername(),
      'error' => $authenticationUtils->getLastAuthenticationError(),
    ]);
  }

  #[Route('/deconnexion', name: 'app_logout', methods: ['GET'])]
  public function logout(): never
  {
    throw new \LogicException('The logout is done by the firewall.');
  }
}
```

```twig
{# templates/security/login.html.twig #}
{% if error %}
  <p role="alert">{{ error.messageKey|trans(error.messageData, 'security') }}</p>
{% endif %}

<form method="post" action="{{ path('app_login') }}">
  <label for="username">Email or username</label>
  <input id="username" name="_username" value="{{ last_username }}" autocomplete="username" required>

  <label for="password">Password</label>
  <input id="password" name="_password" type="password" autocomplete="current-password" required>

  <input type="hidden" name="_csrf_token" value="{{ csrf_token('authenticate') }}">
  <button type="submit">Se connecter</button>
</form>
```

### 3. Create a member

```php
<?php

declare(strict_types=1);

namespace App\Member;

use Austral\SecurityBundle\Entity\Interfaces\UserInterface;
use Austral\SecurityBundle\EntityManager\Interfaces\UserEntityManagerInterface;

final class MemberRegistration
{
  public function __construct(private readonly UserEntityManagerInterface $users)
  {
  }

  public function register(string $email, #[\SensitiveParameter] string $plainPassword): UserInterface
  {
    $user = $this->users->create(['email' => $email, 'username' => $email]);
    $user->setTypeUser(UserInterface::USER_TYPE_USER)
      ->setPlainPassword($plainPassword)
      ->setIsActive(true);
    $this->users->updateUser($user);

    return $user;
  }
}
```

`create()` prepares the account, `updateUser()` hashes the password and saves. The member signs in with their email or their username.

> The bundle checks neither the email address, nor the strength of the password: validate them before you call `register()`. An address already taken throws an exception when saving. To show a message in the form, add the [`UniqueLogin`](utilisateurs.md#one-login-one-account) constraint.

Before going live, complete the firewall and follow the [checklist](connexion.md#before-going-live).

## In the back office

With admin-bundle, the login pages already exist, as well as the management of the administrators, the users, the groups and the roles: see [In the back office](administration.md).

## Place in Austral

```
contracts  ←  entity-bundle  ←  entity-file-bundle  ←  security-bundle  ←  admin-bundle, mcp-bundle…
```

The firewall and the pages never belong to the bundle: they are in admin-bundle or in your project.
