# Firewall and login

[Contents](README.md)

The firewall is written in the `security.yaml` of your project. The bundle never adds one.

## A complete firewall

```yaml
# config/packages/security.yaml
security:
    firewalls:
        dev:
            pattern: ^/(_profiler(/|$)|(_wdt|assets|build)/)
            security: false

        main:
            lazy: true
            provider: austral_security_user
            user_checker: austral.security.user_checker
            form_login:
                login_path: app_login
                check_path: app_login
                default_target_path: app_account
                enable_csrf: true
            login_throttling:
                max_attempts: 5
                interval: '15 minutes'
            remember_me:
                secret: '%kernel.secret%'
                lifetime: 604800                            # one week, in seconds
                signature_properties: [ password, isActive ]
            logout:
                path: app_logout
                target: app_home

    access_control:
        - { path: ^/account, roles: ROLE_USER_ACCESS }
```

| Line | Why |
|-------|----------|
| `provider` | Looks for the account by id, then by email or username |
| `user_checker` | Refuses a disabled account. **Without this line, it can sign in** |
| `enable_csrf` | Refuses a form sent by another site |
| `login_throttling` | Slows down password attempts. Needs `symfony/rate-limiter` |
| `remember_me` | Keeps the login if the `_remember_me` box is ticked |
| `signature_properties` | Cancels this cookie when the password changes or the account is disabled |

The recipe places `provider`, `password_hashers` and `role_hierarchy` in `austral_security.yaml`. Symfony merges both files, but all the firewalls must stay in a single one.

To add the box to the form:

```twig
<label><input type="checkbox" name="_remember_me"> Stay signed in</label>
```

## The firewall of the back office

It is named `austral_admin` and is placed **before** `main`: Symfony takes the first firewall that matches the address.

```yaml
security:
    firewalls:
        austral_admin:
            pattern: ^%austral_admin.path%
            lazy: true
            provider: austral_security_user
            user_checker: austral.security.user_checker
            form_login:
                login_path: austral_admin_security_login
                check_path: austral_admin_security_login
                default_target_path: austral_admin_index
                enable_csrf: true
            login_throttling:
                max_attempts: 5
                interval: '15 minutes'
            logout:
                path: austral_admin_security_logout
                target: austral_admin_security_login
        main:
            # ...

    access_control:
        - { path: '^%austral_admin.path%/(login|logout|password)', roles: PUBLIC_ACCESS }
        - { path: '^%austral_admin.path%', roles: ROLE_ADMIN_ACCESS }
        - { path: ^/account, roles: ROLE_USER_ACCESS }
```

The starter project of Austral already contains this firewall. Both areas use the same accounts, but signing in to one does not open the other.

## What happens at the login

1. The account is looked for by email, ignoring capital letters, then by username.
2. A disabled account is refused with the same message as a wrong password.
3. If the hashing method has changed, the password is hashed again and saved.

The session keeps the id, the email, the username, the type, the state, the roles and a fingerprint of the hashed password. It contains neither the password nor the tokens.

## When a session is closed

The account is read again in the database at each request of a protected page. The user is signed out when:

- their password changes;
- their rights change: type, roles, groups, roles of a group or of its parents;
- their account is disabled or deleted;
- their two-factor authentication method is enabled, replaced or removed;
- a [passkey](passkeys.md) is added or removed, on their other devices.

A new email or a new username keeps the session open: it is linked to the id of the account.

The user who was signed out signs in again with their new rights: see [Remove a right right away](droits.md#remove-a-right-right-away).

## What the bundle protects

| Risk | Protection |
|--------|------------|
| Theft of the database | Passwords hashed by Symfony. Only the fingerprint of the tokens and the codes is kept. The secrets of the two-factor authentication apps are encrypted |
| Password changed after a theft | The other sessions are closed, the current "forgotten password" link is cancelled |
| Disabled account | Login, session and links refused |
| Impersonating someone with their email as username | The value is [refused](utilisateurs.md#one-login-one-account), and the session is linked to the id |
| Right removed | The open sessions of the account are closed |
| Searching for existing accounts | The services of the [links by email](liens-par-email.md) never say whether an account exists |
| Link intercepted later | Limited duration. A new password link is used only once |
| Attempts at two-factor authentication codes | Limited number of attempts, all sessions together |

## Before going live

The rest is up to the project:

1. **`user_checker`** in each firewall that signs in Austral accounts.

2. **HTTPS** everywhere, and secure session cookies. The security headers are in [http-bundle](../../http-bundle/en/securite.md).

3. **`APP_SECRET`** defined, long, random and outside the repository. It signs the cookies and the login links.

4. **Allowed domains.** The links of the emails use the domain of the request. Without this list, an attacker can have a link sent that leads to their own site:

   ```yaml
   # config/packages/framework.yaml
   framework:
       trusted_hosts: [ '^www\.example\.com$' ]
   ```

   Behind a proxy, also set `trusted_proxies`: the limit by IP address depends on it.

5. **Limits of attempts**: `login_throttling` on the login, and a [limit on the pages that send emails](liens-par-email.md#limit-the-requests).

6. **Strength of the passwords**: to check in your forms. Only those of the back office do it.

7. **`access_control`**: only the first rule that matches is applied. Place the most precise ones first, and also check the rights [in the controllers](droits.md).

8. **Root accounts**: as few as possible, each for one person, with [two-factor authentication](double-authentification.md) or a [passkey](passkeys.md).

## Common errors

| Message or symptom | Cause |
|---------------------|-------|
| A disabled account signs in | `user_checker` forgotten |
| Login refused with the right password | Account disabled, or password saved with `flush()` instead of `updateUser()` |
| `The repository of the user class … must extend …` | Your repository does not extend `UserRepository` |
