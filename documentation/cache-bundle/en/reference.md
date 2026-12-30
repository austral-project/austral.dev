# Reference

[Contents](README.md)

## Configuration

Default values:

```yaml
# config/packages/austral_cache.yaml
austral_cache:
    enabled: true
    adapter: filesystem
    dsn: ~
    pool: ~
    ttl: 0
```

| Key | Role |
|-----|------|
| `enabled` | `false` turns off all the Austral caches |
| `adapter` | `filesystem`, `redis` or `pool`. See [Choose the storage](README.md#choose-the-storage) |
| `dsn` | Address of Redis, required with `redis` |
| `pool` | Service of the cache, required with `pool` |
| `ttl` | Duration in seconds. `0`: no limit, only a change clears the cache |

Some bundles also have their own setting, such as `austral_domain.cache`. Both must be active.

## Services

| Public alias | Class (`Austral\CacheBundle\…`) |
|--------------|----------------------------------|
| `austral.cache.render` | `Cache\RenderCache` |
| `austral.cache.result` | `Cache\ResultCache` |
| `austral.cache.config` | `Configuration\CacheConfiguration` |
| `austral.cache.inspector` | `Inspector\CacheInspector` |

The classes can also be injected in a constructor.

### RenderCache

| Method | Role |
|---------|------|
| `get($name, $id, $callback, $entities, $tags, $ttl)` | Read or prepare a piece |
| `invalidate($name, $id = null)` | Delete a piece, or a whole kind |
| `invalidateTags($tags)` | Delete what has one of these tags |
| `disable()` | Do without the cache until the end of the request |
| `isEnabled()` | Is the cache in use at the moment? |
| `key($name, $id)` | Key in the current context |
| `clear()` | Delete everything |

### ResultCache

| Method | Role |
|---------|------|
| `apply($query, $key, $ttl = null)` | Keep the result of a query |
| `delete($key)`, `deleteMultiple($keys)` | Delete one or several keys |
| `isEnabled()`, `clear()` | As above |

### CacheInspector

It counts and lists what is kept. It reads nothing before the call.

```php
use Austral\CacheBundle\Cache\CacheTag;
use Austral\CacheBundle\Inspector\CacheInspector;

$contents = $inspector->inspect(CacheInspector::RENDER, [CacheTag::forRender('article_card').'.'], 50);
```

| Method | Content |
|---------|---------|
| `getCount()` | Number of valid entries |
| `getStale()` | Number of outdated entries |
| `getGroups()` | Both numbers, by type |
| `getEntries()` | The first entries, 50 in the example |

`CacheInspector::RESULT` reads the queries. `inspect()` returns `null` when the cache [cannot be read](administration.md#the-entries-of-this-cache-cannot-be-read-here). All the entries are read at each call: do not call it in a page of the site.

### CacheTag

| Method | Tag |
|---------|-----|
| `forClass($class)` | Any entity of this class |
| `forClassAndId($class, $id)` | One entity, without loading it |
| `ofEntity($entity)` | One entity |
| `forEntity($entity)` | List: its class, then itself |
| `forRender($name, $id = null)` | A piece, or a kind of piece |

## Service tags

| Tag | Role |
|-----|------|
| `austral.cache.result_key` | [Entity that clears a key](requetes.md#declare-the-key-in-yaml), with `key` and `class` |
| `austral.cache.context_provider` | [Context](rendus.md#one-version-per-context), added by itself in the application, to write in a bundle |

## Events

| Constant | Name | When |
|-----------|-----|--------|
| `CacheInvalidatedEvent::EVENT_INVALIDATED` | `austral.cache.invalidated` | After a save, once the cache is cleared |
| `CacheRebuildEvent::EVENT_REBUILD` | `austral.cache.rebuild` | `austral:cache:rebuild`, once the cache is cleared |

`CacheInvalidatedEvent` is used to prepare the cache right away, before the next visitor:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Article;
use App\Repository\ArticleRepository;
use Austral\CacheBundle\Event\CacheInvalidatedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: CacheInvalidatedEvent::EVENT_INVALIDATED)]
final class ArticleCacheListener
{
  public function __construct(private readonly ArticleRepository $articleRepository)
  {
  }

  public function __invoke(CacheInvalidatedEvent $event): void
  {
    if ($event->hasClass(Article::class))
    {
      $this->articleRepository->findLatest();
    }
  }
}
```

`hasClass()` also accepts a parent class or an interface. `getClasses()`, `getTags()`, `getKeys()` and `hasKey()` give the details.

A listener of `CacheRebuildEvent` has a priority lower than 1024, otherwise it comes before the clearing. `isRender()` and `isResult()` say what is cleared.

To clear everything from your code:

```php
$eventDispatcher->dispatch(new CacheRebuildEvent(), CacheRebuildEvent::EVENT_REBUILD);
```

## The two caches in Symfony

With `filesystem` and `redis`, they are named `austral_cache.render` and `austral_cache.result`:

```bash
php bin/console cache:pool:clear austral_cache.render
```
