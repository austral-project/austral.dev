# Tools for a bundle

[Contents](README.md)

> This page is for bundle authors. To create a site, you can skip it.

## Read a configuration by key

`BaseConfiguration` turns the configuration of a bundle into a service, read with keys separated by dots.

```php
<?php

declare(strict_types=1);

namespace App;

use Austral\ToolsBundle\Configuration\BaseConfiguration;

final class ShopConfiguration extends BaseConfiguration
{
  protected ?string $prefix = 'shop';

  protected ?int $niveauMax = null;
}
```

```php
$configuration = new ShopConfiguration(['mail' => ['from' => 'boutique@example.com'], 'tva' => 20]);

$configuration->get('mail.from');          // boutique@example.com
$configuration->get('mail.reply', 'aucun'); // aucun
$configuration->all();                     // ['shop.mail.from' => 'boutique@example.com', 'shop.tva' => 20]
$configuration->allConfig();               // the original array
```

| Property | Role |
|-----------|------|
| `$prefix` | Prefix of the keys in `all()`. It is not written in `get()` |
| `$niveauMax` | Depth of the keys. `null`: no limit. **`0`, the default value, flattens nothing** |

With `$niveauMax` at `0`, `get('mail.from')` therefore does not find the value: put `null` in your class.

Then declare the service with the configuration received by the extension of the bundle. `CacheConfiguration`, in cache-bundle, is an example.

## Measure an execution time

`Debug` adds your measurements to the "Performance" tab of the Symfony profiler:

```php
use Austral\ToolsBundle\Services\Debug;

public function __construct(private readonly Debug $debug)
{
}

$this->debug->stopWatchStart('shop.import', 'shop');
// ...
$this->debug->stopWatchStop('shop.import');
```

In production, these calls do nothing: you can leave them in the code.
