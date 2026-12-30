# Forgotten password and login link

[Contents](README.md)

| | Forgotten password | Login link |
|---|---------------------|-------------------|
| Effect | Lets the user choose a new password | Signs in without a password |
| Service | `PasswordResetManager` | `LoginLinkRequester` |
| Settings | `austral_security.password_reset` | `login_link` of the firewall |
| Default duration | 1 hour | 10 minutes (Symfony) |

In both cases, the bundle creates the link and dispatches an event. **Your project provides the pages and sends the email.** For the back office, admin-bundle does both: see [In the back office](administration.md#login-and-emails).

The examples of this page need `symfony/mailer` and `symfony/rate-limiter`.

## Send the emails

A single listener is enough:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\SecurityBundle\Event\LoginLinkRequestedEvent;
use Austral\SecurityBundle\Event\PasswordResetRequestedEvent;
use Austral\SecurityBundle\Event\SecurityEvents;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class SecurityMailListener
{
  public function __construct(private readonly MailerInterface $mailer)
  {
  }

  #[AsEventListener(SecurityEvents::PASSWORD_RESET_REQUESTED)]
  public function onPasswordReset(PasswordResetRequestedEvent $event): void
  {
    $this->send($event->getUser()->getEmail(), 'Your new password', $event->getUrl(), $event->getExpiresAt());
  }

  #[AsEventListener(SecurityEvents::LOGIN_LINK_REQUESTED)]
  public function onLoginLink(LoginLinkRequestedEvent $event): void
  {
    $this->send($event->getUser()->getEmail(), 'Your login link', $event->getUrl(), $event->getExpiresAt());
  }

  private function send(string $to, string $subject, string $url, \DateTimeImmutable $expiresAt): void
  {
    $this->mailer->send(new Email()
      ->from('recipes@example.com')
      ->to($to)
      ->subject($subject)
      ->text("Open this link before {$expiresAt->format('H:i')}:\n{$url}"));
  }
}
```

Nothing is dispatched for an unknown or disabled account.

> **Send these emails in the background.** Otherwise, the page answers more slowly, or fails if the email server is down, only when the account exists: this reveals it. With Messenger:
>
> ```yaml
> # config/packages/messenger.yaml
> framework:
>     messenger:
>         routing:
>             Symfony\Component\Mailer\Messenger\SendEmailMessage: async
> ```
>
> The example assumes an `async` transport. The queue then contains the links: protect it like the database.

## Limit the requests

For each of the two links, the bundle only sends one per minute and per account. This duration is set with [`request_interval`](#forgotten-password). Add a limit by IP address to both pages:

```yaml
# config/packages/rate_limiter.yaml
framework:
    rate_limiter:
        security_mail:
            policy: sliding_window
            limit: 5
            interval: '15 minutes'
```

The argument `RateLimiterFactoryInterface $securityMailLimiter` of the following controllers receives this limit.

## Forgotten password

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Austral\SecurityBundle\Exception\InvalidPasswordResetTokenException;
use Austral\SecurityBundle\Password\PasswordResetManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class PasswordController extends AbstractController
{
  private const string PASSWORD_PATTERN = '#^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}$#';

  public function __construct(
    private readonly PasswordResetManager $passwordReset,
    private readonly RateLimiterFactoryInterface $securityMailLimiter,
  ) {
  }

  #[Route('/password/forgot', name: 'app_password_forgot', methods: ['GET', 'POST'])]
  #[IsCsrfTokenValid('password_forgot', methods: ['POST'])]
  public function forgot(Request $request): Response
  {
    $sent = $request->isMethod('POST');
    if ($sent && $this->securityMailLimiter->create($request->getClientIp())->consume()->isAccepted())
    {
      $this->passwordReset->request(
        $request->request->getString('login'),
        fn (string $token): string => $this->generateUrl('app_password_reset', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL),
      );
    }

    return $this->render('security/password-forgot.html.twig', ['sent' => $sent]);
  }

  #[Route('/password/reset/{token}', name: 'app_password_reset', methods: ['GET', 'POST'])]
  #[IsCsrfTokenValid('password_reset', methods: ['POST'])]
  public function reset(Request $request, string $token): Response
  {
    if (null === $this->passwordReset->verify($token))
    {
      return $this->page(['valid' => false], Response::HTTP_NOT_FOUND);
    }
    if (!$request->isMethod('POST'))
    {
      return $this->page(['valid' => true]);
    }
    $password = $request->request->getString('password');
    if (!preg_match(self::PASSWORD_PATTERN, $password))
    {
      return $this->page(['valid' => true, 'refused' => true], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
    try
    {
      $this->passwordReset->reset($token, $password);
    }
    catch (InvalidPasswordResetTokenException)
    {
      return $this->page(['valid' => false], Response::HTTP_NOT_FOUND);
    }

    return $this->redirectToRoute('app_login');
  }

  /**
   * @param array<string, bool> $vars
   */
  private function page(array $vars, int $status = Response::HTTP_OK): Response
  {
    $response = $this->render('security/password-reset.html.twig', $vars, new Response(status: $status));
    $response->headers->set('Referrer-Policy', 'no-referrer');

    return $response;
  }
}
```

```twig
{# templates/security/password-forgot.html.twig #}
{% if sent %}
  <p>If an account exists, an email has just been sent.</p>
{% endif %}
<form method="post">
  <label for="login">Email or username</label>
  <input id="login" name="login" required>
  <input type="hidden" name="_token" value="{{ csrf_token('password_forgot') }}">
  <button type="submit">Receive a link</button>
</form>
```

```twig
{# templates/security/password-reset.html.twig #}
{% if not valid %}
  <p>This link is no longer valid. <a href="{{ path('app_password_forgot') }}">Ask for a new link</a></p>
{% else %}
  {% if refused|default(false) %}
    <p role="alert">8 characters at least, with a capital letter, a lowercase letter and a digit.</p>
  {% endif %}
  <form method="post">
    <label for="password">New password</label>
    <input id="password" name="password" type="password" autocomplete="new-password" required>
    <input type="hidden" name="_token" value="{{ csrf_token('password_reset') }}">
    <button type="submit">Enregistrer</button>
  </form>
{% endif %}
```

| Method | Effect |
|---------|-------|
| `request($login, $url)` | Creates the token and dispatches `PASSWORD_RESET_REQUESTED`. `$url` turns the token into an address |
| `verify($token)` | Returns the account, or `null` if the link is no longer valid |
| `reset($token, $password)` | Changes the password, cancels the link, dispatches `PASSWORD_RESET` |

- Always show the same answer, whether the account exists or not.
- The header `Referrer-Policy: no-referrer` avoids sending the token to another site. Do not load an external script on this page.
- A new request replaces the previous link.
- The user is not signed in automatically, and their open sessions are closed.
- `reset()` refuses an empty password, but does not check its strength.

The durations are set in this way:

```yaml
austral_security:
    password_reset:
        lifetime:         1800   # seconds, 60 at least
        request_interval: 120    # seconds between two links for the same account
```

`request_interval` also applies to the [login link](#login-link).

Keep `request_interval` shorter than `lifetime`.

## Login link

### 1. Enable it in the firewall

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            # ...
            login_link:
                check_route: app_login_link_check
                signature_properties: [ id, email, password, isActive ]
                lifetime: 600              # secondes
                max_uses: 1
                check_post_only: true
                login_path: app_login      # return in case of failure
                default_target_path: app_account
```

- `signature_properties`: the link no longer works as soon as one of these values changes.
- `max_uses`: without this line, the link can be used as many times as wanted until it expires.
- `check_post_only`: opening the link shows a button, and it is the button that signs in. Otherwise, an antivirus that opens the links of the emails would use the link before its recipient.

### 2. The pages

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Austral\SecurityBundle\LoginLink\LoginLinkRequester;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class LoginLinkController extends AbstractController
{
  private const string FIREWALL = 'main';

  public function __construct(
    private readonly LoginLinkRequester $loginLinks,
    private readonly RateLimiterFactoryInterface $securityMailLimiter,
  ) {
  }

  #[Route('/connexion/lien', name: 'app_login_link', methods: ['GET', 'POST'])]
  #[IsCsrfTokenValid('login_link', methods: ['POST'])]
  public function ask(Request $request): Response
  {
    $sent = $request->isMethod('POST');
    if ($sent && $this->securityMailLimiter->create($request->getClientIp())->consume()->isAccepted())
    {
      $this->loginLinks->request(self::FIREWALL, $request->request->getString('login'), $request);
    }

    return $this->render('security/login-link.html.twig', ['sent' => $sent]);
  }

  #[Route('/connexion/lien/verifier', name: 'app_login_link_check', methods: ['GET', 'POST'])]
  public function check(): Response
  {
    $response = $this->render('security/login-link-check.html.twig');
    $response->headers->set('Referrer-Policy', 'no-referrer');

    return $response;
  }
}
```

```twig
{# templates/security/login-link.html.twig #}
{% if sent %}
  <p>If an account exists, an email has just been sent.</p>
{% endif %}
<form method="post">
  <label for="login">Email or username</label>
  <input id="login" name="login" required>
  <input type="hidden" name="_token" value="{{ csrf_token('login_link') }}">
  <button type="submit">Receive a link</button>
</form>
```

```twig
{# templates/security/login-link-check.html.twig #}
<form method="post" action="{{ path('app_login_link_check') }}">
  {% for name in ['user', 'expires', 'hash'] %}
    <input type="hidden" name="{{ name }}" value="{{ app.request.query.get(name) }}">
  {% endfor %}
  <button type="submit">Se connecter</button>
</form>
```

A request made too soon sends nothing, and `request()` does not say so: always show the same answer. The delay is the one of `password_reset.request_interval`. The date of the last link is in the `cache.app` cache of Symfony: with several servers, use a shared cache, such as Redis.

`request()` throws a `LogicException` if the firewall has no `login_link`. `isEnabled('main')` lets you know it beforehand, to show the link to the page or not.

> The login link is worth a password: whoever reads the mailbox can get in. If this is not suitable, require [two-factor authentication](double-authentification.md) with an app.

## Notify after a change

`SecurityEvents::PASSWORD_RESET` comes after a successful change. Use it to write to the user:

```php
#[AsEventListener(SecurityEvents::PASSWORD_RESET)]
public function onPasswordChanged(PasswordResetEvent $event): void
{
  $this->mailer->send(new Email()
    ->from('recipes@example.com')
    ->to($event->getUser()->getEmail())
    ->subject('Your password has changed')
    ->text("If it was not you, contact us."));
}
```

It comes once the password is saved, whether the link comes from the back office or from your member area. It only concerns the "forgotten password" link, not a change made in a form.

[mcp-bundle](../../mcp-bundle/en/jetons.md#forgotten-or-changed-password) uses it to cut the accesses of the AIs to the account.
