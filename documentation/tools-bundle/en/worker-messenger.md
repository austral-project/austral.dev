# The Messenger worker

[Contents](README.md)

email-bundle and notify-bundle can send their messages in the background, so that the page does not have to wait. For this, a Symfony worker must be running:

```bash
php bin/console messenger:consume async
```

If the worker is stopped, the messages would stay stuck. These bundles therefore first ask tools-bundle **whether the worker is active**: if so, the message goes through it; otherwise, it is sent right away.

## How it works

1. The worker saves a signal in a cache when it starts, then every 5 seconds or so.
2. When it stops normally, it erases this signal.
3. If it is killed abruptly, its signal expires after `ttl` seconds (30 by default).

There is **nothing more to run** than the worker. The monitoring is enabled as soon as `symfony/messenger` is installed.

## The worker and the site in two containers

This is the usual case with Docker. The default cache, `cache.app`, is a folder local to each container: the site **never sees** the signal of the worker, and everything is sent right away, without an error message.

Use a cache shared by both, in the database:

```yaml
# config/packages/austral_tools.yaml
framework:
    cache:
        pools:
            austral.status.cache:
                adapter: cache.adapter.doctrine_dbal

austral_tools:
    status:
        cache_pool: austral.status.cache
```

or in Redis:

```yaml
framework:
    cache:
        pools:
            austral.status.cache:
                adapter: cache.adapter.redis
                provider: '%env(REDIS_URL)%'
```

With the database, the `cache_items` table is created at the first use, or added to your migrations by `doctrine:migrations:diff`.

## Check that everything works

```php
use Austral\ToolsBundle\Services\ServicesStatusChecker;

public function __construct(private readonly ServicesStatusChecker $statusChecker)
{
}

// true if the worker is active
$this->statusChecker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER);
```

The method never throws an exception. If the cache cannot be reached, it returns `false` and the error is written in the logs.

## Special cases

| Situation | Effect | What to do |
|-----------|-------|-----------|
| A message takes longer than `ttl` | The worker seems stopped until the end of the message | Increase `ttl` |
| Several workers, one of them stops | The signal disappears, then comes back in about 5 seconds | Nothing |
| The cache is cleared | The signal comes back in about 5 seconds | Nothing |

## Follow another command

A long command of the project can signal its presence in the same way:

```php
$this->statusChecker->beat('app:sync');   // to repeat more often than ttl
$this->statusChecker->stop('app:sync');   // at the end

$this->statusChecker->getServiceIsRunByCommand('app:sync');
```
