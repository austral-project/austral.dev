# Outils pour un bundle

[Sommaire](README.md)

> Cette page s'adresse aux auteurs de bundles. Pour créer un site, vous pouvez la sauter.

## Lire une configuration par clé

`BaseConfiguration` transforme la configuration d'un bundle en service, lisible avec des clés séparées par des points.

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
$configuration->allConfig();               // le tableau d'origine
```

| Propriété | Rôle |
|-----------|------|
| `$prefix` | Préfixe des clés dans `all()`. On ne l'écrit pas dans `get()` |
| `$niveauMax` | Profondeur des clés. `null` : sans limite. **`0`, la valeur par défaut, n'aplatit rien** |

Avec `$niveauMax` à `0`, `get('mail.from')` ne trouve donc pas la valeur : mettez `null` dans votre classe.

Déclarez ensuite le service avec la configuration reçue par l'extension du bundle. `CacheConfiguration`, dans cache-bundle, en est un exemple.

## Mesurer un temps d'exécution

`Debug` ajoute vos mesures à l'onglet « Performance » du profiler de Symfony :

```php
use Austral\ToolsBundle\Services\Debug;

public function __construct(private readonly Debug $debug)
{
}

$this->debug->stopWatchStart('shop.import', 'shop');
// ...
$this->debug->stopWatchStop('shop.import');
```

En production, ces appels ne font rien : vous pouvez les laisser dans le code.
