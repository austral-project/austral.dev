# http-bundle

`austral/http-bundle` takes care of what surrounds each page of an Austral site: the security headers, the language of the request, the compression and the maintenance page.

It is also the base of admin-bundle and website-bundle, which prepare their pages with its events.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, general configuration |
| [Security of the pages](securite.md) | Everyone, production | Headers, Content Security Policy, scripts and styles in the page |
| [Maintenance](maintenance.md) | Everyone, production | Close the site to visitors or to everyone, waiting page |
| [HTTP events](evenements.md) | Advanced developers | Prepare a family of pages as the back office and the site do |
| [Reference](reference.md) | Everyone | Complete configuration, services, events |

**To create a site**, mostly read the page about security: a script written directly in a template can be blocked by the browser.

## Requirements

- PHP 8.4 or later, with the `zlib` extension
- Symfony 7.4
- `APP_SECRET` filled in

## Installation

```bash
composer require austral/http-bundle
```

With the Austral recipes, Symfony Flex creates the configuration and the route. Otherwise, declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\HttpBundle\AustralHttpBundle::class => ['all' => true],
];
```

## What is active as soon as it is installed

| Function | Default |
|----------|------------|
| Security headers | Active on every page |
| Default language | The one of Symfony |
| Compression of the pages of the back office and of the site | Active |
| Content Security Policy | Off. The Austral recipe enables it in report mode |
| Maintenance | Off |

## The default language

```yaml
# config/packages/austral_http.yaml
austral_http:
    default_language: fr
    languages: [fr, en]
```

The language of a page is chosen in this way:

1. `_locale` in the route, for example `/{_locale}/contact`;
2. otherwise, `default_language`;
3. otherwise, the default language of Symfony (`framework.default_locale`).

In most projects, there is therefore nothing to set here.

The [translated entities](../../entity-translate-bundle/en/lire.md) and the translations of Symfony follow this language.

## The environment of the site

The Austral recipe adds a variable in the `.env` file:

```bash
AUSTRAL_HTTP_ENV=prod
```

> **Change it everywhere except in production**, in `.env.local`: `preprod`, `local`… With `prod`, the `robots.txt` file of seo-bundle lets search engines index the site.

Without the recipe:

```yaml
austral_http:
    env:
        current: '%env(AUSTRAL_HTTP_ENV)%'    # prod if the key is missing
        list: [prod, preprod, local]
```

`list` gives the environments offered in the record of a domain (domain-bundle).

This setting is different from `APP_ENV`, which is often `prod` on the staging site too.

## Compression

The pages of the back office and of the site are compressed (gzip or deflate) when the browser accepts it:

```yaml
austral_http:
    compression_gzip:
        default: true
        admin: true       # pages of the back office; default if missing
        website: true     # pages of the site; default if missing
```

- Only the pages that go through the [HTTP events](evenements.md) are concerned. Your other routes are not compressed by the bundle.
- If nginx, Apache or a CDN already compresses, set `false`: it is their job, and they also do it for the CSS and the JavaScript.

## JSON requests

When a request has the type `application/json` and contains an object, its values can be read like those of a form:

```php
// body: {"email": "a@example.com"}
$request->request->get('email');   // a@example.com
```

A list, a simple value or an invalid JSON are ignored, without an error.

## Place in Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  http-bundle  ←  admin-bundle, website-bundle, seo-bundle, domain-bundle…
```

Sites with several domains are handled by domain-bundle.
