# Reference

[Contents](README.md)

## Complete configuration

```yaml
# config/packages/austral_security.yaml
austral_security:
    entities:
        user:   App\Entity\Austral\SecurityBundle\User
        role:   App\Entity\Austral\SecurityBundle\Role
        group:  App\Entity\Austral\SecurityBundle\Group
        object_right: App\Entity\Austral\SecurityBundle\ObjectRight   # only for the rights by object
        passkey: App\Entity\Austral\SecurityBundle\Passkey           # only for the passkeys
    password_reset:
        lifetime:         3600        # seconds, 60 at least
        request_interval: 60          # seconds between two links for an account, login link included
    two_factor:                       # no effect without SchebTwoFactorBundle
        methods:          [ totp, email ]
        issuer:           Austral     # name shown in the app
        encryption_key:   ~           # 32 random bytes in base64
        required_roles:   [ ]         # accounts that must enable a method
        recovery_codes:   10          # from 1 to 50
        email_code:
            lifetime:     600         # seconds, 60 at least
            interval:     60          # seconds between two codes, less than lifetime
        attempts:
            limit:        5           # attempts per account within the interval
            interval:     900         # seconds, 60 at least
    passkey:                          # no effect without passkey in the firewall
        relying_party_id:   ~         # empty: domain of the page
        relying_party_name: Austral
        phone:                        # login and addition of a passkey with a phone
            lifetime:       120       # seconds, from 60 to 600
            unlock_network: true      # accept a phone on another network
```

The duration of the login link, "Stay signed in" and the limit of password attempts are set in `security.yaml`.

## Commands

### `austral:security:user`

Creates an account or changes its password.

| Option | Role |
|--------|------|
| `--email` | Email of the account. Required |
| `--username`, `-u` | Username of a new account. The email by default. Refused if it already names another account |
| `--password`, `-p` | Password. Asked for if missing, required with `--no-interaction` to create an account |
| `--root`, `--admin` | Type of the account. Neither of them: `user` for a new account, unchanged otherwise |
| `--create`, `-c` | Creates the account. Error if the email exists |
| `--if-not-exist` | With `--create`: does nothing if the email exists |
| `--disabled`, `-d` | Disables the account. Without this option, it is **enabled** |

Read the [traps of this command](utilisateurs.md#on-the-command-line).

### `austral:security:two-factor`

Shows the two-factor authentication of an account (`--email`), or removes it (`--reset`). Only exists with `SchebTwoFactorBundle`.

### `austral:security:passkey`

Shows the passkeys of an account, given by its email or its username. `--remove` removes them all.

## Services

| Public alias | Class (`Austral\SecurityBundle\…`) |
|--------------|-------------------------------------|
| `austral.entity_manager.user` | `EntityManager\UserEntityManager` |
| `austral.entity_manager.role` | `EntityManager\RoleEntityManager` |
| `austral.entity_manager.group` | `EntityManager\GroupEntityManager` |
| `austral.entity_manager.object_right` | `EntityManager\ObjectRightEntityManager`, if the `ObjectRight` entity exists |
| `austral.security.user_provider` | `Security\UserProvider` |
| `austral.security.user_checker` | `Security\UserChecker` |
| `austral.security.password_updater` | `Password\PasswordUpdater` |
| `austral.security.password_reset` | `Password\PasswordResetManager` |
| `austral.security.login_link` | `LoginLink\LoginLinkRequester` |
| `austral.security.two_factor` | `TwoFactor\TwoFactorManager`, with `SchebTwoFactorBundle` |
| `austral.security.passkey` | `Passkey\PasskeyManager`, if the `Passkey` entity exists. See [Passkeys](passkeys.md#the-pages) |
| `austral.security.phone_login` | `Passkey\PhoneLoginManager`, if the `Passkey` entity exists. See [Sign in with your phone](connexion-par-telephone.md#write-your-pages) |
| `austral.security.phone_registration` | `Passkey\PhoneRegistrationManager`, if the `Passkey` entity exists. See [Add the passkey from the computer](connexion-par-telephone.md#add-the-passkey-from-the-computer) |

Autowiring by class works. For the users, rather ask for `EntityManager\Interfaces\UserEntityManagerInterface`.

### Parameters

| Parameter | Value |
|-----------|--------|
| `austral.entity.user.class`, `.role.class`, `.group.class` | Classes of the project |
| `austral_security.password_reset.lifetime`, `.request_interval` | Settings of the same name |

### TwoFactorManager

| Method | Effect |
|---------|-------|
| `getMethods()` | Methods that can be enabled |
| `isRequired($user)` | A role of the account requires a method |
| `isSetupRequired($user)` | It is required, and the account has neither a valid method nor a passkey |
| `isPasskeyRequired($user)` | It is required, and the account only has a passkey: its password is refused |
| `startTotp($user)` | Prepares an app, returns a `TotpSetup` (`secret`, `uri`) |
| `getPendingTotp($user)` | The app prepared and not confirmed, or `null` |
| `startEmail($user)`, `sendEmailCode($user)` | Sends a code. `false` if the last one is too recent |
| `confirm($user, $method, $code)` | Enables the method, returns the recovery codes |
| `verify($user, $code)` | Checks and uses up a code |
| `useRecoveryCode($user, $code)` | Checks and uses up a recovery code |
| `regenerateRecoveryCodes($user)` | New recovery codes. The old ones no longer work |
| `forgetTrustedDevices($user)` | Asks for the code everywhere again, closes the other sessions |
| `disable($user)` | Removal by the user. Refused if the method is required |
| `reset($user)` | Removal by an administrator |

### Exceptions

In `Austral\SecurityBundle\Exception`:

| Exception | Cause |
|-----------|-------|
| `InvalidPasswordResetTokenException` | New password link expired, used or wrong |
| `InvalidTwoFactorCodeException` | Code refused by `confirm()` |
| `TooManyTwoFactorAttemptsException` | Too many attempts. `getInterval()` in seconds |
| `LoginConflictException` | Email or username that is already the one of another account, at the `flush()` |
| `InvalidPasskeyException` | Passkey refused |
| `InvalidPhoneLoginException` | Answer of the phone refused |
| `TooManyPhoneLoginsException` | Too many requests from this network. `getInterval()` gives the waiting time |
| `InvalidPhoneRegistrationException` | Step refused while adding a passkey with a phone |
| `TooManyPhoneRegistrationsException` | Too many additions requested from this network. `getInterval()` gives the waiting time |
| `TwoFactorKeyException` | `encryption_key` missing, badly written or changed |

## Events

The names are constants of `Austral\SecurityBundle\Event\SecurityEvents`. All the objects have `getUser()`.

| Constant | Object | When |
|-----------|-------|--------|
| `PASSWORD_RESET_REQUESTED` | `PasswordResetRequestedEvent`: `getUrl()`, `getToken()`, `getExpiresAt()` | A link must be sent |
| `PASSWORD_RESET` | `PasswordResetEvent` | The password was changed through this link |
| `LOGIN_LINK_REQUESTED` | `LoginLinkRequestedEvent`: `getUrl()`, `getExpiresAt()` | A login link must be sent |
| `TWO_FACTOR_EMAIL_CODE_REQUESTED` | `TwoFactorEmailCodeRequestedEvent`: `getCode()`, `getExpiresAt()` | A code must be sent |
| `TWO_FACTOR_ENABLED` | `TwoFactorEvent`: `getMethod()`, `getPreviousMethod()` | A method is enabled or replaced |
| `TWO_FACTOR_DISABLED` | `TwoFactorEvent` | The method is removed. `getMethod()` is `null` |
| `PASSKEY_ADDED`, `PASSKEY_REMOVED` | `PasskeyEvent` | A passkey is added, removed |

> Never write these addresses, tokens or codes in the logs.

The bundle listens to `austral.entity_manager.update` to hash the password.

## Tables

| Table | Content |
|-------|---------|
| `austral_security_user`, `austral_security_role`, `austral_security_group` | The entities. Name to change in your classes |
| `austral_security_user_role`, `austral_security_user_group`, `austral_security_role_group` | The links between them |
| `austral_security_group_parent` | The parents of the groups |

With the `Passkey` entity: `austral_security_passkey`.

With the `ObjectRight` entity: `austral_security_object_right` and `austral_security_object_right_group`, for the [rights by object](administration.md#rights-by-object).

## Avatar

The bundle declares the upload rule `avatar` of entity-file-bundle (10 MB, JPEG, PNG, GIF, SVG) and a square crop of the same name. To change them, see its [reference](../../entity-file-bundle/en/reference.md).

## Constraint

`Validator\UniqueLogin` checks that an email or a username does not name another account. Options: `userId` (the id of the account that has the value, empty for a new one) and `message` (`errors.login.used`, `validators` domain).

## Routes, Twig and texts

The bundle has neither a route, nor a Twig function, nor a template. Its texts are in the domains `austral` (back office) and `validators` (form errors), in French and in English. The error messages of the login come from the `security` domain of Symfony.

## Migrate from 3.1

The incompatible changes are in the `UPGRADE-4.0.md` file of the repository. To remember:

- the columns change. The link between accounts and groups needs a renaming **before** the automatic migration, otherwise the groups of the accounts are lost;
- the passwords no longer have a salt;
- the login page is in admin-bundle;
- `getUserIdentifier()` returns the id, no longer the username used to sign in. A column filled with this value has to be migrated. The "Stay signed in" cookies, the current login links and the trusted devices are refused once;
- two accounts can no longer share a login. The file gives the SQL query that finds the conflicts to fix before the update;
- `isGranted('IS_AUTHENTICATED_FULLY')` is no longer always true for a root account.
