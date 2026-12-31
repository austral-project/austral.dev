# Maintenance

[Contents](README.md)

During an update, visitors see a waiting page. When you are signed in to the back office, you see the normal site, with a banner that reminds you of the maintenance.

## Put the site in maintenance

| Where | What is closed | For |
|----|------------------|------|
| An environment variable | Every site of the application | A deployment |
| The record of a domain, with [domain-bundle](../../domain-bundle/en/administration.md#the-record-of-a-domain) | This site and its languages | Preparing a new site |
| The command [`austral:http:close`](#close-the-whole-site) | Everything, back office included | Restoring or migrating the database |

The environment variable wins over the domains:

```yaml
# config/packages/austral_http.yaml
austral_http:
    maintenance:
        enabled: '%env(bool:default::AUSTRAL_MAINTENANCE)%'
        retry_after: 3600                    # expected return, in seconds; 0: not shown
        except: [ '^/healthcheck$' ]         # chemins toujours ouverts
```

```bash
AUSTRAL_MAINTENANCE=1
```

`except` contains regular expressions. The address of the back office, the files of `/build/`, `/bundles/` and `/assets/` and the profiler always stay open: you do not have to add them.

## What the visitor receives

- A 503 response, with the `Retry-After` header. Search engines understand that the stop is temporary, and the waiting page is neither indexed nor cached.
- The waiting page, or a JSON when the request asks for `application/json`: `{"status": 503, "error": "maintenance", "retryAfter": 3600}`.

A user signed in to the back office (`ROLE_ADMIN_ACCESS`) sees the site. They must be signed in on the same domain name as the site. Their pages are never cached. The dashboard tells whether the site is open to visitors.

### The page reloads itself

The waiting page asks every 5 to 10 seconds whether the site is back, then reloads. A hidden tab asks nothing: it checks as soon as you come back to it. Without JavaScript, the page reloads every 30 seconds.

- With a [Content Security Policy](securite.md#the-content-security-policy) of your own, keep `'self'` in `connect-src`. Otherwise, the page never reloads.
- A visitor who was sending a form loses what they typed.
- To stop it, empty the `script` block of the [waiting page](#the-colors-and-the-logo). A page written without `extends` does not have this reloading.

## Close the whole site

Maintenance lets administrators in, and can read the database. During a restore or a migration, close everything instead:

```bash
php bin/console austral:http:close --retry-after=600   # expected return, in seconds, optional
php bin/console austral:http:open
```

Each page then answers 503, back office and API included, without reading the database. Nobody gets through, even signed in. Visitors see the same waiting page, which reloads itself after `austral:http:open`.

> The site does **not** open again by itself at the end of the duration. It only informs the visitors.

### In a deployment script

```bash
set -e
php bin/console austral:http:close --retry-after=600
# stop the workers and the scheduled tasks here
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console austral:http:open
# start the workers and the scheduled tasks again
```

With `set -e`, a migration that fails stops the script, and the site stays closed.

### The closing file

The site is closed as long as a file exists, `var/austral-closed.json` by default. Change its path, always absolute, when several containers serve the site or when the deployment replaces the container:

```yaml
# config/packages/austral_http.yaml
austral_http:
    maintenance:
        closed_file: '/shared/austral-closed.json'
```

`/shared` is a volume shared by all the PHP containers. Share the **folder**, not the file. PHP must be able to read it: otherwise, it believes the site is open.

### What you should know

| Subject | Behavior |
|-------|--------------|
| Commands, workers, scheduled tasks | Continue: stop them yourself |
| Files served by the web server, pages kept by a CDN | Remain visible |
| Health check of the container | Receives 503 if it goes through Symfony. Accept this code, otherwise the container can be restarted |
| Your waiting page | Must not read the database. If it fails, a simple page, in English, replaces it |
| Language of the page | The one of the address (`/en/…`), then the one of the browser: see [The language](#the-language) |
| Your Twig extensions | No reading of the database in their constructor, otherwise the response is a 500 error |

In PHP, inject `Austral\HttpBundle\Maintenance\SiteClosure`: `close($seconds)`, `open()`, `isClosed()`, `getRetryAfter()`.

## Change the waiting page

### The texts

```yaml
# translations/austral.en.yaml
maintenance:
    text: "We are installing a new version of the site, see you very soon!"
```

| Key | Text |
|-----|-------|
| `maintenance.badge`, `.title`, `.text` | The top of the page |
| `maintenance.back_in` | The expected return, with `%duration%` |
| `maintenance.reload`, `.auto_reload`, `.thanks` | The link, the automatic reloading and the thanks |
| `maintenance.banner` | The banner of the administrators |

### The language

The page is shown in a language of `austral_http.languages`, chosen in this order:

1. the one of the address, such as `/en/recettes`;
2. the one of the domain, with [domain-bundle](../../domain-bundle/en/administration.md);
3. those of the browser;
4. `austral_http.default_language`.

When the [whole site is closed](#close-the-whole-site), the database is not read: the language of the domain is ignored. The texts of the bundle exist in French and in English.

### The colors and the logo

Extend the page of the bundle and only change its blocks:

```twig
{# templates/bundles/AustralHttpBundle/maintenance.html.twig #}
{% extends '@!AustralHttp/maintenance.html.twig' %}

{% block theme %}
  {{ parent() }}
  :root { --maintenance-accent: #0f766e; }
{% endblock %}

{% block brand %}
  <div class="brand"><img src="{{ asset('build/images/logo.svg') }}" alt="My recipes"></div>
{% endblock %}
```

| Block | Content |
|------|---------|
| `title` | Title of the tab |
| `theme` | Colors, as CSS variables |
| `style`, `head` | The rest of the CSS, the end of the `<head>` |
| `brand` | Top of the card, empty at first |
| `script` | The automatic reloading |
| `illustration` | The gears |
| `content`, `footer` | The texts, the thanks |

The colors are `--maintenance-accent`, `--maintenance-text`, `--maintenance-muted`, `--maintenance-background` and `--maintenance-card`. The font is `--maintenance-font`.

> A `<style>` or a `<script>` added in a block needs the [nonce](securite.md#write-a-script-or-a-style-in-a-template).

For a page entirely of your own, write this same file without `extends`, or give another template with `maintenance.template`. The one of the banner is changed with `maintenance.banner_template`.

## Close or open with your own rule

| Interface (`Austral\HttpBundle\Maintenance\…`) | Method | Role |
|-----------------------------------------------|---------|------|
| `MaintenanceSwitchInterface` | `isEnabled(Request $request): bool` | Put in maintenance |
| `MaintenanceBypassInterface` | `bypasses(Request $request): bool` | Let someone through |

Example: let the IP address of the office through.

```php
<?php

declare(strict_types=1);

namespace App\Maintenance;

use Austral\HttpBundle\Maintenance\MaintenanceBypassInterface;
use Symfony\Component\HttpFoundation\Request;

final class OfficeBypass implements MaintenanceBypassInterface
{
  public function bypasses(Request $request): bool
  {
    return '203.0.113.10' === $request->getClientIp();
  }
}
```

With the autoconfiguration of Symfony, the class is enough. Behind a proxy, set `framework.trusted_proxies`: otherwise, the address read is the one of the proxy.
