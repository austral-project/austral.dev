# Login

[Contents](README.md)

The back office provides the login pages. The `austral_admin` firewall stays in your `security.yaml`: see the [installation](README.md#2-the-firewall). How the accounts, the links and the codes work is described in [security-bundle](../../security-bundle/en/README.md).

## The steps of the login

| What is enabled | Login page |
|-------------------|-------------------|
| The password, and at most one other method | The username and the password together |
| At least two other methods: [passkey](#passkeys), [phone](#sign-in-with-your-phone), [link by email](#login-link-by-email) | The username, then the choice of the method, then the password if it is the one chosen |

You have nothing to set up. The choices are the same for every username: the page therefore reveals neither whether an account exists, nor how it is protected. "My phone" is not offered on a phone. Without JavaScript, all the steps are shown.

## The emails

The forgotten password, the login link and the code by email need `symfony/mailer`, with its `MAILER_DSN`, and a sender:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    mail:
        from:       admin@example.com
        from_name:  My recipes
        # layout:   centered      # empty: the default layout
```

If `mailer` is not configured in Symfony, the cache is not built. Without `from`, no email is sent, and the page does not say so. The configuration page then shows a warning.

They have the logo and the name of the site, a button and a text version. Their layout is a [layout of design-bundle](../../design-bundle/en/emails.md). The logo is the one of the [domain](../../domain-bundle/en/administration.md#the-logo-of-the-emails), or the one of your configuration.

With email-bundle, you can [change their texts in the back office](../../email-bundle/en/emails-systeme.md), and each email sent is recorded in the history.

If sending a link fails, the page answers as usual, so as not to reveal that the account exists. The error is in the logs.

> [Send these emails in the background](../../security-bundle/en/liens-par-email.md#send-the-emails): otherwise, the page answers more slowly when the account exists. Also think of [limiting the requests](../../security-bundle/en/liens-par-email.md#limit-the-requests).

## Forgotten password

```yaml
austral_admin:
    security:
        password_reset: true
```

A link appears on the login page. The answer is the same whether the account exists or not. The link lasts one hour, which can be changed in [security-bundle](../../security-bundle/en/reference.md#complete-configuration) (`austral_security.password_reset.lifetime`). The new password has at least 8 characters, with a lowercase letter, a capital letter and a digit.

## Login link by email

The option goes with a part of the firewall:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    security:
        login_link: true
```

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            # ...
            login_link:
                check_route: austral_admin_security_login_link_check
                signature_properties: [ id, email, password, isActive ]
                lifetime: 600
                max_uses: 1
                check_post_only: true
                login_path: austral_admin_security_login
                default_target_path: austral_admin_index
```

If one of the two is missing, the cache is not built. The link opens a page with a button: an antivirus that visits the links of an email therefore does not use it up.

## Two-factor authentication

After the password, the user gives a code. They choose between an app (Google Authenticator, Bitwarden…) and a code by email.

1. Enable the bundle, if Flex did not do it:

   ```php
   Scheb\TwoFactorBundle\SchebTwoFactorBundle::class => ['all' => true],
   ```

   If Flex created `config/routes/scheb_2fa.yaml`, delete this file: the pages are those of the back office.

2. Create a key with `openssl rand -base64 32`, and put it in the `AUSTRAL_TWO_FACTOR_KEY` variable, outside the repository. If you lose it, everyone has to start again.

3. Set up both bundles:

   ```yaml
   # config/packages/austral_security.yaml
   austral_security:
       two_factor:
           issuer: My recipes
           encryption_key: '%env(default::AUSTRAL_TWO_FACTOR_KEY)%'
           # required_roles: [ ROLE_ADMIN_ACCESS ]   # make it required
   ```

   ```yaml
   # config/packages/austral_admin.yaml
   austral_admin:
       security:
           two_factor: true
   ```

4. Complete the firewall. The `/login/2fa` rule comes **before** the others:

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
           - { path: '^%austral_admin.path%/login/2fa', roles: IS_AUTHENTICATED_2FA_IN_PROGRESS }
           - { path: '^%austral_admin.path%/(login|logout|password)', roles: PUBLIC_ACCESS }
           - { path: '^%austral_admin.path%', roles: ROLE_ADMIN_ACCESS }
   ```

The attempts, the trusted devices and the loss of the key are explained in [Two-factor authentication](../../security-bundle/en/double-authentification.md).

People then enable it in "My account" and receive recovery codes, shown only once. With `required_roles`, a user without protection is sent to "My account". A dialog that they cannot close explains why and guides them: they choose the app, the email or a [passkey](#passkeys).

Once a method is enabled, "My account" only shows its status. "Change" opens a dialog to change the method or the phone, create new recovery codes or disable everything, with the current password.

A root user can remove the two-factor authentication of someone else from their record. As a last resort:

```bash
php bin/console austral:security:two-factor --email=you@example.com --reset
```

> The login link and the code by email arrive in the same mailbox: whoever reads it passes both steps. To avoid this, leave `login_link` at `false`, or only accept the app with `austral_security.two_factor.methods: [ totp ]`.

## Passkeys

The user signs in with their fingerprint, their face or the code of their device. Their password remains.

1. Create the entity and its table: [step 1 of security-bundle](../../security-bundle/en/passkeys.md#1-the-entity).

2. Enable the option:

   ```yaml
   # config/packages/austral_admin.yaml
   austral_admin:
       security:
           passkey: true
   ```

3. Complete the firewall. `access_control` does not change:

   ```yaml
   # config/packages/security.yaml
   security:
       firewalls:
           austral_admin:
               # ...
               user_checker: austral.security.user_checker
               passkey:
                   login_path: austral_admin_security_login
                   check_path: austral_admin_security_passkey_check
                   default_target_path: austral_admin_index
               remember_me:
                   # ...
                   signature_properties: [ password, isActive, trustedTokenVersion ]
   ```

4. Give the [domains of the site](../../security-bundle/en/passkeys.md#3-the-domains-of-the-site), then run `npm run build`.

| Page | What is added |
|------|-----------------|
| Login | The passkey, among the [methods offered](#the-steps-of-the-login). The browser also offers them in the username field |
| "My account" | Add and delete your passkeys, with the current password. Also [the one of your phone](#add-the-passkey-of-your-phone) |
| Record of a user | "Remove the passkeys", for a root user |

An email tells the user about each addition and each deletion, if `mail.from` is set.

> With `required_roles`, a user who only has a passkey can no longer sign in with their password. Advise them to also enable the two-factor authentication, in case they lose their device. The other cases are in [security-bundle](../../security-bundle/en/passkeys.md#with-required-two-factor-authentication).

## Sign in with your phone

For a computer without a passkey, the login page can offer "My phone". The user scans a QR code, and uses the passkey of their phone.

1. First enable the [passkeys](#passkeys), then the option:

   ```yaml
   # config/packages/austral_admin.yaml
   austral_admin:
       security:
           passkey: true
           passkey_phone: true
   ```

2. Add `passkey_phone` to the firewall. `access_control` does not change:

   ```yaml
   # config/packages/security.yaml
   security:
       firewalls:
           austral_admin:
               # ... with passkey
               passkey_phone:
                   login_path: austral_admin_security_login
                   check_path: austral_admin_security_phone_login_check
                   default_target_path: austral_admin_index
   ```

3. Behind a proxy, set [`trusted_proxies`](../../security-bundle/en/connexion-par-telephone.md#2-the-proxy).

4. Run `npm run build`.

| Device | What it shows |
|----------|-----------------|
| Computer | The QR code, a two-digit number, the time left, "New code". It signs in by itself |
| Phone | The browser and the IP address of the computer, three numbers, and "This wasn’t me" |

The user must first have a passkey on their phone. They add it [from the computer](#add-the-passkey-of-your-phone), or by opening "My account" on the phone.

> Read [what this login does not block](../../security-bundle/en/connexion-par-telephone.md#what-this-login-does-not-block) before you enable it on a sensitive site.

### Add the passkey of your phone

With `passkey_phone: true`, "My account" offers "On my phone" when you add a passkey. The user does not sign in on the phone:

1. On the computer, they give their password and choose "On my phone". A QR code appears.
2. On the phone, they scan the code, check the account and continue. A two-digit number appears.
3. On the computer, they choose this number among three.
4. On the phone, they create the passkey, with their fingerprint, their face or their code.
5. On the computer, they give it a name. **This is what saves it.**

A wrong number, or "It is not my phone", cancels everything. The computer stays signed in, the other devices are signed out.

> If the user does not give a name in time, the passkey stays on their phone but does not work. They must delete it in the settings of the phone, then start again.

A user who must protect their account (`required_roles`) has the same choice in the dialog that guides them.

## My account

`/austral-admin/me` is open to every administrator: name, email, language, light or dark theme, avatar (picture or color), password. To change its fields, extend its class:

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\SecurityBundle\Bridge\Admin\AccountAdmin as BaseAccountAdmin;

final class AccountAdmin extends BaseAccountAdmin
{
  public function configureFormMapper(FormAdminEvent $event): void
  {
    parent::configureFormMapper($event);
    $event->getMapper()->remove('username');
  }
}
```

```yaml
austral_admin:
    modules:
        account: { class: App\Admin\AccountAdmin }
```

## The login page

```yaml
austral_admin:
    security:
        background: /images/kitchen.jpg       # null: no image
        website_url: https://www.example.com/ # null: no back link
        credits: { label: ~ }                 # removes "Powered by"
```

## Change the address, or use a subdomain

```yaml
austral_admin:
    path: /gestion
```

For `admin.example.com`, at the root:

```yaml
austral_admin:
    host: admin.example.com
    path: /
    security:
        website_url: https://www.example.com/
```

`path: /` is only accepted with `host`. The back office then answers 404 on the other domains. Add the domain to the firewall and to **each** access rule of the back office:

```yaml
security:
    firewalls:
        austral_admin:
            pattern: ^%austral_admin.path%
            host: '%austral_admin.host%'
            # ...
    access_control:
        - { path: '^%austral_admin.path%/(login|logout|password)', host: '%austral_admin.host%', roles: PUBLIC_ACCESS }
        - { path: '^%austral_admin.path%', host: '%austral_admin.host%', roles: ROLE_ADMIN_ACCESS }
```

> With `path: /`, a rule without `host` applies to the whole site: your visitors would have to sign in. In production, also set `framework.trusted_hosts`.

### Share the login with the site

The site and the back office each have their session. With the same `context`, a user signed in to the back office is also recognized on the site:

```yaml
security:
    firewalls:
        austral_admin:
            context: austral
            # ...
        main:
            context: austral
            provider: austral_security_user
            # ...
```

This is needed to [edit from the site](modifier-depuis-le-site.md). Between subdomains, `framework.session.cookie_domain` is needed too. All the subdomains then receive the cookie: only do it if they are all yours. With two-factor authentication, each firewall of the same `context` that signs users in must also ask for it; otherwise, the cache is not built.
