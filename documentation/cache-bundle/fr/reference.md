# Référence

[Sommaire](README.md)

## Configuration

Valeurs par défaut :

```yaml
# config/packages/austral_cache.yaml
austral_cache:
    enabled: true
    adapter: filesystem
    dsn: ~
    pool: ~
    ttl: 0
```

| Clé | Rôle |
|-----|------|
| `enabled` | `false` éteint tous les caches d'Austral |
| `adapter` | `filesystem`, `redis` ou `pool`. Voir [Choisir le stockage](README.md#choisir-le-stockage) |
| `dsn` | Adresse de Redis, obligatoire avec `redis` |
| `pool` | Service du cache, obligatoire avec `pool` |
| `ttl` | Durée en secondes. `0` : pas de limite, seul un changement vide le cache |

Certains bundles ont en plus leur propre réglage, comme `austral_domain.cache`. Les deux doivent être actifs.

## Services

| Alias public | Classe (`Austral\CacheBundle\…`) |
|--------------|----------------------------------|
| `austral.cache.render` | `Cache\RenderCache` |
| `austral.cache.result` | `Cache\ResultCache` |
| `austral.cache.config` | `Configuration\CacheConfiguration` |
| `austral.cache.inspector` | `Inspector\CacheInspector` |

Les classes s'injectent aussi dans un constructeur.

### RenderCache

| Méthode | Rôle |
|---------|------|
| `get($name, $id, $callback, $entities, $tags, $ttl)` | Lire ou préparer un morceau |
| `invalidate($name, $id = null)` | Supprimer un morceau, ou toute une sorte |
| `invalidateTags($tags)` | Supprimer ce qui porte un de ces tags |
| `disable()` | Se passer du cache jusqu'à la fin de la requête |
| `isEnabled()` | Le cache sert-il en ce moment ? |
| `key($name, $id)` | Clé dans le contexte actuel |
| `clear()` | Tout supprimer |

### ResultCache

| Méthode | Rôle |
|---------|------|
| `apply($query, $key, $ttl = null)` | Garder le résultat d'une requête |
| `delete($key)`, `deleteMultiple($keys)` | Supprimer une ou plusieurs clés |
| `isEnabled()`, `clear()` | Comme ci-dessus |

### CacheInspector

Il compte et liste ce qui est gardé. Il ne lit rien avant l'appel.

```php
use Austral\CacheBundle\Cache\CacheTag;
use Austral\CacheBundle\Inspector\CacheInspector;

$contents = $inspector->inspect(CacheInspector::RENDER, [CacheTag::forRender('article_card').'.'], 50);
```

| Méthode | Contenu |
|---------|---------|
| `getCount()` | Nombre d'entrées valables |
| `getStale()` | Nombre d'entrées périmées |
| `getGroups()` | Les deux nombres, par type |
| `getEntries()` | Les premières entrées, 50 dans l'exemple |

`CacheInspector::RESULT` lit les requêtes. `inspect()` renvoie `null` quand le cache [ne peut pas être lu](administration.md#-les-entrées-de-ce-cache-ne-peuvent-pas-être-lues-). Toutes les entrées sont lues à chaque appel : ne l'appelez pas dans une page du site.

### CacheTag

| Méthode | Tag |
|---------|-----|
| `forClass($class)` | Toute entité de cette classe |
| `forClassAndId($class, $id)` | Une entité, sans la charger |
| `ofEntity($entity)` | Une entité |
| `forEntity($entity)` | Liste : sa classe, puis elle-même |
| `forRender($name, $id = null)` | Un morceau, ou une sorte de morceau |

## Tags de service

| Tag | Rôle |
|-----|------|
| `austral.cache.result_key` | [Entité qui vide une clé](requetes.md#déclarer-la-clé-en-yaml), avec `key` et `class` |
| `austral.cache.context_provider` | [Contexte](rendus.md#une-version-par-contexte), ajouté seul dans l'application, à écrire dans un bundle |

## Événements

| Constante | Nom | Moment |
|-----------|-----|--------|
| `CacheInvalidatedEvent::EVENT_INVALIDATED` | `austral.cache.invalidated` | Après un enregistrement, une fois le cache vidé |
| `CacheRebuildEvent::EVENT_REBUILD` | `austral.cache.rebuild` | `austral:cache:rebuild`, une fois le cache vidé |

`CacheInvalidatedEvent` sert à préparer le cache tout de suite, avant le prochain visiteur :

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

`hasClass()` accepte aussi une classe parente ou une interface. `getClasses()`, `getTags()`, `getKeys()` et `hasKey()` donnent le détail.

Un écouteur de `CacheRebuildEvent` a une priorité inférieure à 1024, sinon il passe avant le vidage. `isRender()` et `isResult()` disent ce qui est vidé.

Pour tout vider depuis votre code :

```php
$eventDispatcher->dispatch(new CacheRebuildEvent(), CacheRebuildEvent::EVENT_REBUILD);
```

## Les deux caches dans Symfony

Avec `filesystem` et `redis`, ils s'appellent `austral_cache.render` et `austral_cache.result` :

```bash
php bin/console cache:pool:clear austral_cache.render
```
