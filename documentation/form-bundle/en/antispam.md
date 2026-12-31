# Antispam

[Contents](README.md)

A public form soon receives submissions from robots. form-bundle stops them without an external service, without an extra cookie and without an image to decipher. Nothing is sent to Google.

No form is protected at the start: you choose which ones.

## Protect a form

Any Symfony form has the `antispam` option:

```php
public function configureOptions(OptionsResolver $resolver): void
{
  $resolver->setDefaults(['antispam' => true]);
}
```

With an Austral mapper:

```php
$mapper->setAntispam(true);
```

| Value | Protection | JavaScript |
|-------|------------|------------|
| `false` | None, by default | |
| `'low'` | Trap field, minimum delay, number of submissions | No |
| `'medium'` or `true` | The same, with a calculation done by the browser | Yes |
| `'high'` | The same, with a longer calculation | Yes |

The option is read on the main form only, not on its sub-forms.

## Install the script

`medium` and `high` need a route and a script. `low` does not.

1. The route. The Austral recipe creates this file; otherwise, write it:

   ```yaml
   # config/routes/austral_form.yaml
   austral_form:
       resource: '@AustralFormBundle/config/routes.yaml'
   ```

   The address `/_austral/form/antispam/challenge` must stay public in `access_control`.

2. The npm package, delivered with the bundle:

   ```json
   {
     "devDependencies": {
       "@austral/form": "file:vendor/austral/form-bundle"
     }
   }
   ```

3. The script, in an entry loaded by the pages that have a protected form:

   ```js
   import "@austral/form/antispam";
   ```

4. The build: `npm install`, then `npm run build`.

A Content Security Policy with `script-src 'self'` and `connect-src 'self'` is enough. If you set `worker-src`, add `'self'` to it. Serve the scripts from the domain of the site, not from a CDN.

## Show it

`form_end(form)` shows the protection with the remaining fields. To choose its place:

```twig
{% if form.antispam is defined %}{{ form_row(form.antispam) }}{% endif %}
```

Keep this test: `form.antispam` does not exist when the protection is off.

| `display` | What the visitor sees |
|-----------|-------------------------|
| `invisible` (by default) | Nothing. The calculation starts as soon as they use the form |
| `checkbox` | A box "I am not a robot", then the progress |

With the theme of [design-bundle](../../design-bundle/en/formulaires-et-listes.md), the box and the messages have the look of the design system. The messages are read by screen readers.

## What is checked

The checks follow each other in this order. The first one that fails refuses the submission.

| Check | Refuses |
|----------|--------|
| `honeypot` | A hidden field that was filled in |
| `token` | A form that the site did not show, or showed more than 12 hours ago |
| `delay` | A submission less than 3 seconds after the form is shown |
| `rate_limit` | More than 10 submissions in 10 minutes, per IP address and per form |
| `content` | Too many links, a forbidden word, a disposable email. Nothing is checked at the start |
| `challenge` | A calculation that is missing, wrong or already used (`medium` and `high`) |

The visitor sees the same message in every case, and what they typed stays in place. To change this text, use the key `errors.antispam`, `validators` domain.

## Adjust a form

```php
$mapper->setAntispam([
  'level' => 'medium',
  'display' => 'checkbox',
  'min_delay' => 5,
  'rate_limit' => ['limit' => 3, 'interval' => '1 hour'],   // false: no limit
  'content' => ['max_links' => 2, 'forbidden_words' => ['casino']],
]);
```

The other settings keep the value of the configuration. An unknown key throws an error.

> The trap field is named `website_url`. If your form already has a field with this name, give another one with `honeypot_name`. The names `antispam`, `_antispam_token` and `_antispam_solution` are reserved.

## Configuration

Everything is optional. Default values:

```yaml
# config/packages/austral_form.yaml
austral_form:
    antispam:
        enabled: true
        default_level: medium
        display: invisible
        min_delay: 3
        token_ttl: 43200
        challenge_ttl: 600
        honeypot_name: website_url
        rate_limit: { limit: 10, interval: '10 minutes' }
        challenge_rate_limit: { limit: 30, interval: '1 minute' }
        content:
            max_links: ~
            forbidden_words: []
            disposable_domains: []
        cache_pool: cache.app
        log_level: notice
        provider: ~
        secret: ~

when@test:
    austral_form:
        antispam:
            enabled: false
```

| Key | Role |
|-----|------|
| `enabled` | `false`: no form is protected. Keep it this way for the tests |
| `default_level` | Level of `antispam: true` |
| `min_delay`, `token_ttl` | Seconds before and during which a form that is shown can be sent |
| `challenge_ttl` | Seconds to use a calculation, only once |
| `rate_limit` | Submissions per IP address and per form |
| `challenge_rate_limit` | Calculations given to an IP address, all forms together |
| `cache_pool` | Cache of the counters and of the calculations already used |
| `log_level` | Level of the refusals in the `austral_antispam` channel |
| `provider` | [Another service](#use-another-service) than the calculation |
| `secret` | Signs the tokens. Without a value, the secret of the application |

`levels.low`, `levels.medium` and `levels.high` change the checks of each level: `honeypot`, `delay`, `rate_limit`, `challenge`, and `max_number`, which sets the length of the calculation.

## See what is refused

With [log-bundle](../../log-bundle/en/antispam.md), the back office shows the refused submissions: form, check, masked IP address and number.

Without it, read the `austral_antispam` channel of Monolog, or listen to the event:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\FormBundle\Event\AntispamRejectedEvent;
use Austral\FormBundle\Event\FormEvents;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FormEvents::ANTISPAM_REJECTED)]
final class AntispamListener
{
  public function __construct(private readonly LoggerInterface $logger)
  {
  }

  public function __invoke(AntispamRejectedEvent $event): void
  {
    $this->logger->info('Form {form} refused by {layer}', [
      'form' => $event->getForm(),
      'layer' => $event->getLayer()->value,
    ]);
  }
}
```

The content that was sent is never kept. The IP address is always masked.

## Use another service

Turnstile, reCAPTCHA or another service can replace the calculation. Write a class that implements `AntispamProviderInterface`:

| Method | Role |
|---------|------|
| `getViewVars()` | Gives its variables to the template, such as the public key |
| `verify()` | Answers `true` if the solution is right |

```yaml
austral_form:
    antispam:
        provider: App\Antispam\TurnstileProvider
```

You also have to show its widget, in the Twig block `austral_antispam_challenge`, and allow its domains in the [CSP](../../http-bundle/en/securite.md). A complete example is in the [README of the bundle](https://github.com/austral-project/form-bundle#another-provider).

## In production

- **Behind a proxy**, set `framework.trusted_proxies`. Otherwise all the visitors have the same IP address, so the same limit.
- **With several servers**, share `cache_pool` and `framework.lock`, with Redis for example.
- **If the cache no longer answers**, the submissions in `medium` and `high` are refused, and an error is written in the logs.
- **A cached page** must not be kept longer than `token_ttl`.

## Good to know

- Without JavaScript, a form in `medium` or `high` cannot be sent. A message says so. Choose `low` if these visitors matter.
- In a script, submit with `form.requestSubmit()`, not with `form.submit()`: the protection cannot wait for the end of the calculation.
- The antispam stops the mass of robots, not a determined person who drives a real browser.
- It replaces neither the [CSRF token](traitement.md#the-csrf-token), nor the limit of attempts of a login page.

## Were you using `RecaptchaField`?

This field of version 3.1 no longer exists. Replace it with `$mapper->setAntispam(true)`, then remove the Google script, its keys and its domains from your CSP.
