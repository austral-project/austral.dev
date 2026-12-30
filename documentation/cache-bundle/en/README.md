# cache-bundle

`austral/cache-bundle` keeps in memory what is expensive to prepare: the HTML of a piece of a page, or the result of a query in the database.

You do not have to clear it: when an entity is saved, what depends on it is deleted by itself.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, choice of the storage, clearing |
| [Keep a piece of a page](rendus.md) | Developers | HTML cache, related entities, contexts |
| [Keep a query](requetes.md) | Developers | Cache of the Doctrine results |
| [In the back office](administration.md) | Everyone | See what is kept, clear it |
| [Reference](reference.md) | Everyone | Configuration, services, events |

**To create a site**, there is often nothing to write: content-block-bundle and domain-bundle already use this cache. Mostly read [Choose the storage](#choose-the-storage) before going live.

## What it does not do

- It does not keep whole pages. For that, use the HTTP cache of Symfony or a CDN.
- It does not replace the internal cache of Symfony nor the one of Twig.

## Requirements

- PHP 8.4 or later
- Symfony 7.4, with FrameworkBundle
- Doctrine ORM 3
- admin-bundle, optional, for the [cache page](administration.md)

## Installation

```bash
composer require austral/cache-bundle
```

With the Austral recipes, Symfony Flex declares the bundle and creates the configuration. Otherwise, add it in `config/bundles.php`:

```php
return [
    // ...
    Austral\CacheBundle\AustralCacheBundle::class => ['all' => true],
];
```

The cache is active as soon as it is installed, without any setting.

## Choose the storage

```yaml
# config/packages/austral_cache.yaml
austral_cache:
    adapter: filesystem
```

| `adapter` | Storage | When |
|-----------|----------|-------|
| `filesystem` | Files of the server, in `var/cache/` | A single server. It is the default choice |
| `redis` | Redis | Several servers |
| `pool` | A Symfony cache of your application | Another storage (Memcached, APCu…) |

> **With several servers, do not use `filesystem`**: a page edited on one would stay old on the others.

### Redis

```yaml
austral_cache:
    adapter: redis
    dsn: '%env(REDIS_URL)%'
```

### A cache of your application

```yaml
# config/packages/cache.yaml
framework:
    cache:
        pools:
            app.austral_pool:
                adapter: cache.adapter.memcached
```

```yaml
# config/packages/austral_cache.yaml
austral_cache:
    adapter: pool
    pool: app.austral_pool
```

> Give a cache **reserved for Austral**. `austral:cache:rebuild` clears the whole cache given: with `cache.app`, your other data would go too.

## Clear the cache

```bash
php bin/console austral:cache:rebuild
```

| Option | Clears |
|--------|------|
| none | Everything |
| `--render` | The pieces of pages |
| `--result` | The results of queries |

One click is also enough, [in the back office](administration.md). The command must be run:

- **at each deployment**: a changed template is not an entity, the old HTML would still be shown, especially with Redis;
- after a change made in SQL or with an `UPDATE` or `DELETE` query in DQL, which Doctrine does not report.

## During development

To always see your latest templates, turn the cache off:

```yaml
when@dev:
    austral_cache:
        enabled: false
```

Your code does not have to change: without a cache, everything is calculated again each time.

## Place in Austral

```
contracts  ←  tools-bundle  ←  cache-bundle  ←  content-block-bundle, domain-bundle
```
