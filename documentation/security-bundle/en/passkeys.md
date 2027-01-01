# Passkeys

[Contents](README.md)

With a passkey, the user signs in with their fingerprint, their face or the code of their device, instead of their password. The two-factor authentication code is not asked for. The password remains, and everyone can have several passkeys.

The option is optional. It works with or without [two-factor authentication](double-authentification.md).

## Enable it

### 1. The entity

With Symfony Flex, the recipe has already copied the `Passkey` entity: only run the migrations. If you do not use passkeys, delete this file.

```bash
cp vendor/austral/security-bundle/src/Skeleton/Entity/Passkey.php src/Entity/Austral/SecurityBundle/
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

A single table is created, `austral_security_passkey`.

### 2. The firewall

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            # ...
            user_checker: austral.security.user_checker
            passkey:
                login_path: app_login
                check_path: app_login_passkey
                default_target_path: app_home
            remember_me:
                # ...
                signature_properties: [ password, isActive, trustedTokenVersion ]
```

```yaml
# config/routes.yaml
app_login_passkey:            # without a controller: the firewall answers
    path: /login/passkey
    methods: [ POST ]
```

`trustedTokenVersion` changes when a passkey is added or removed: the old "Stay signed in" cookies stop. The container refuses to be built if one of these settings is missing.

For the back office, the addresses are different: see [admin-bundle](../../admin-bundle/en/connexion.md#passkeys).

### 3. The domains of the site

```yaml
# config/packages/framework.yaml
framework:
    trusted_hosts: [ '^www\.example\.com$', '^admin\.example\.com$' ]
```

A passkey is linked to a domain. Give yours exactly, never a pattern for every subdomain.

> The pages must be in **HTTPS**, except on `localhost`. Behind a proxy, also set `trusted_proxies`.

### 4. The settings

```yaml
# config/packages/austral_security.yaml
austral_security:
    passkey:
        relying_party_id: ~           # domain of the passkeys; empty: the one of the page
        relying_party_name: Austral   # name of the site, shown by some browsers
```

A passkey only works on the domain where it was created. To share it between `www.example.com` and `admin.example.com`, set `relying_party_id: example.com` **before** the first passkey: after a change, the old ones no longer work.

## The pages

This bundle checks and saves the passkeys. The pages of the back office come from admin-bundle. For a member area, write your own with `PasskeyManager`:

| Method | Role |
|---------|------|
| `startLogin($request)` | Options to give to the browser for the login |
| `startRegistration($user, $request)` | Options to create a passkey |
| `register($user, $request, $response, $name)` | Saves it |
| `selectByUser($user)`, `hasPasskey($user)` | Those of an account |
| `remove($passkey)`, `removeAll($user)` | Removes them |

Adding or removing a passkey closes the other sessions of the account.

> Ask for the current password before `startRegistration()` and before `remove()`: the service does not do it.

## A computer without a passkey

The user can scan a QR code and use the one of their phone: see [Sign in with your phone](connexion-par-telephone.md). They can also [add their passkey there](connexion-par-telephone.md#add-the-passkey-from-the-computer) without signing in on it.

## With required two-factor authentication

A passkey is enough for the roles of [`required_roles`](double-authentification.md#make-it-required). Here is what such an account can do:

| Passkey | Two-factor authentication method | With the password | With the passkey |
|---------|------------------------------------|----------------------|-----------------|
| No | No | Accepted, they must choose a protection | |
| No | Yes | The code is asked for | |
| Yes | Yes | The code is asked for | Accepted, without a code |
| Yes | No | **Refused**: they must use their passkey | Accepted, without a code |

This refusal is on purpose: otherwise, someone who stole the password would get in, then enable their own method.

## Lost device

```bash
php bin/console austral:security:passkey jane@example.com            # their passkeys
php bin/console austral:security:passkey jane@example.com --remove   # removes them all
```

First check the identity of the person. They then sign in again with their password.

> A new password does not remove the passkeys. If an account may have been stolen, remove them too.
