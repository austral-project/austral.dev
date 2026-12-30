# Two-factor authentication

[Contents](README.md)

After the password or the login link, the user gives a code. They choose one method, never both:

| Method | Code |
|---------|------|
| `totp` | 6 digits given by an app (Google Authenticator, Bitwarden…) |
| `email` | 6 digits received by email |

They also receive **recovery codes**, shown only once. Each one replaces a code, once.

The steps of the login come from [scheb/2fa-bundle](https://github.com/scheb/2fa), installed with the bundle.

## Enable it

### 1. The bundle

```php
// config/bundles.php
Scheb\TwoFactorBundle\SchebTwoFactorBundle::class => ['all' => true],
```

### 2. The key

```bash
openssl rand -base64 32
```

Put the result in `AUSTRAL_TWO_FACTOR_KEY`, in `.env.local` or in the secrets of the server, **never in the repository**. Keep a safe copy of it: [losing it](#lost-or-changed-key) locks accounts. `APP_SECRET` must also be defined.

### 3. The configuration

```yaml
# config/packages/austral_security.yaml
austral_security:
    two_factor:
        issuer: My recipes          # name shown in the app
        encryption_key: '%env(default::AUSTRAL_TWO_FACTOR_KEY)%'
```

The other settings are in the [reference](reference.md#complete-configuration).

### 4. The firewall

For the back office, follow [this part](administration.md#two-factor-authentication). For your own firewall:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            # ...
            two_factor:
                auth_form_path: 2fa_login
                check_path: 2fa_login_check
                default_target_path: app_account
                enable_csrf: true
            remember_me:
                # ...
                signature_properties: [ password, isActive, trustedTokenVersion ]

    access_control:
        - { path: ^/2fa, roles: IS_AUTHENTICATED_2FA_IN_PROGRESS }   # en premier
        # ...
```

```yaml
# config/routes/scheb_2fa.yaml
2fa_login:
    path: /2fa
    controller: 'scheb_two_factor.form_controller::form'
2fa_login_check:
    path: /2fa_check
```

The page shown is the one of scheb/2fa-bundle. To change it, create `templates/bundles/SchebTwoFactorBundle/Authentication/form.html.twig`.

`trustedTokenVersion` cancels the "Stay signed in" cookies when the method changes.

> Each entry counts. If two firewalls share the same `context` and only one asks for the code, the other one lets people bypass it.

### 5. Sending the codes by email

The `email` method is only offered if a listener sends the codes:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\SecurityBundle\Event\SecurityEvents;
use Austral\SecurityBundle\Event\TwoFactorEmailCodeRequestedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[AsEventListener(SecurityEvents::TWO_FACTOR_EMAIL_CODE_REQUESTED)]
final class TwoFactorMailListener
{
  public function __construct(private readonly MailerInterface $mailer)
  {
  }

  public function __invoke(TwoFactorEmailCodeRequestedEvent $event): void
  {
    $this->mailer->send(new Email()
      ->from('recipes@example.com')
      ->to($event->getUser()->getEmail())
      ->subject('Your login code')
      ->text("Code: {$event->getCode()}, valid until {$event->getExpiresAt()->format('H:i')}"));
  }
}
```

Without sending emails, keep to the app: `methods: [ totp ]`.

## Let the user choose their method

admin-bundle has this page. Elsewhere, write it with `TwoFactorManager`:

```php
// 1. Start
$setup = $this->twoFactor->startTotp($user); // $setup->uri: content of the QR code, $setup->secret: key to copy
// or
$this->twoFactor->startEmail($user);         // sends a first code

// 2. Confirm with the first code
try
{
  $recoveryCodes = $this->twoFactor->confirm($user, TwoFactorManager::METHOD_TOTP, $code);
}
catch (InvalidTwoFactorCodeException)
{
  // wrong, expired or already used code
}
catch (TooManyTwoFactorAttemptsException $exception)
{
  // too many attempts: wait for $exception->getInterval() seconds
}
```

The method is only active after `confirm()`. It then replaces the previous one. Show `$recoveryCodes` right away: they can no longer be read again.

> - **Ask for the current password** before `startTotp()`, `startEmail()`, `regenerateRecoveryCodes()` and `disable()`. The service does not do it.
> - Create the image of the QR code on your server or in the page. Do not send it to an external service: it contains the secret.
> - The other sessions of the account are closed when the method changes.

All the methods are in the [reference](reference.md#twofactormanager).

## Make it required

```yaml
austral_security:
    two_factor:
        required_roles: [ ROLE_ADMIN_ACCESS ]
```

The role hierarchy is taken into account. The user can no longer disable their method. A [passkey](passkeys.md#with-required-two-factor-authentication) is enough too: they then have no method to choose.

> **This option does not block an account without a method on its own.** admin-bundle redirects it to "My account". On another firewall, test `isSetupRequired($user)`, for example in a `kernel.request` listener, and redirect to your choice page.

## Limits of attempts and trusted devices

- 5 codes in 15 minutes per account, all sessions together. An accepted code resets the counter.
- A code is used only once. A new code by email waits 60 seconds.
- "Trusted device" avoids the code for 30 days.
- A new password **keeps** the trusted devices. Call `forgetTrustedDevices($user)` to forget them, after you have saved the account.

To change the duration of a trusted device, in seconds:

```yaml
# config/packages/scheb_2fa.yaml
scheb_two_factor:
    trusted_device:
        lifetime: 604800
```

## Lost phone

The user signs in with a recovery code. If they have none left, check their identity, then:

```bash
php bin/console austral:security:two-factor --email=jane@example.com           # status
php bin/console austral:security:two-factor --email=jane@example.com --reset   # removes the method
```

`--reset` also removes the recovery codes and the trusted devices, and closes their sessions.

## Lost or changed key

The key encrypts the secrets of the apps and is used for the fingerprints of the codes. There is neither a replacement key nor an automatic new encryption.

| Situation | Consequence |
|-----------|-------------|
| Missing or badly written key | The accounts with a method can no longer sign in. The error is in the logs, at the `critical` level |
| New key, `totp` method | Login impossible. Run `--reset` for each of these accounts |
| New key, `email` method | The login works. The recovery codes have to be created again |

## Good to know

The `email` method and the [login link](liens-par-email.md#login-link) go through the same mailbox: whoever reads it passes both steps. For sensitive accounts, keep `methods: [ totp ]` or do not enable the link.

Removing a method from `methods` prevents it from being chosen, but those who already have it keep it. Only the accounts with a role in `required_roles` must choose another one.
