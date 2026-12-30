# cache-bundle

`austral/cache-bundle` garde en mémoire ce qui coûte cher à préparer : le HTML d'un morceau de page, ou le résultat d'une requête en base.

Vous n'avez pas à le vider : quand une entité est enregistrée, ce qui dépend d'elle est supprimé tout seul.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, choix du stockage, vidage |
| [Garder un morceau de page](rendus.md) | Développeurs | Cache du HTML, entités liées, contextes |
| [Garder une requête](requetes.md) | Développeurs | Cache des résultats Doctrine |
| [Dans l'administration](administration.md) | Tous | Voir ce qui est gardé, le vider |
| [Référence](reference.md) | Tous | Configuration, services, événements |

**Pour créer un site**, il n'y a souvent rien à écrire : content-block-bundle et domain-bundle se servent déjà de ce cache. Lisez surtout [Choisir le stockage](#choisir-le-stockage) avant la mise en production.

## Ce qu'il ne fait pas

- Il ne garde pas les pages entières. Pour cela, utilisez le cache HTTP de Symfony ou un CDN.
- Il ne remplace pas le cache interne de Symfony ni celui de Twig.

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4, avec FrameworkBundle
- Doctrine ORM 3
- admin-bundle, facultatif, pour la [page du cache](administration.md)

## Installation

```bash
composer require austral/cache-bundle
```

Avec les recettes Austral, Symfony Flex déclare le bundle et crée la configuration. Sinon, ajoutez-le dans `config/bundles.php` :

```php
return [
    // ...
    Austral\CacheBundle\AustralCacheBundle::class => ['all' => true],
];
```

Le cache est actif dès l'installation, sans réglage.

## Choisir le stockage

```yaml
# config/packages/austral_cache.yaml
austral_cache:
    adapter: filesystem
```

| `adapter` | Stockage | Quand |
|-----------|----------|-------|
| `filesystem` | Fichiers du serveur, dans `var/cache/` | Un seul serveur. C'est le choix par défaut |
| `redis` | Redis | Plusieurs serveurs |
| `pool` | Un cache Symfony de votre application | Un autre stockage (Memcached, APCu…) |

> **Avec plusieurs serveurs, n'utilisez pas `filesystem`** : une page modifiée sur l'un resterait ancienne sur les autres.

### Redis

```yaml
austral_cache:
    adapter: redis
    dsn: '%env(REDIS_URL)%'
```

### Un cache de votre application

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

> Donnez un cache **réservé à Austral**. `austral:cache:rebuild` vide tout le cache indiqué : avec `cache.app`, vos autres données partiraient aussi.

## Vider le cache

```bash
php bin/console austral:cache:rebuild
```

| Option | Vide |
|--------|------|
| aucune | Tout |
| `--render` | Les morceaux de page |
| `--result` | Les résultats de requêtes |

Un clic suffit aussi, [dans l'administration](administration.md). La commande est à lancer :

- **à chaque déploiement** : un template modifié n'est pas une entité, l'ancien HTML resterait affiché, surtout avec Redis ;
- après une modification faite en SQL ou par une requête `UPDATE` ou `DELETE` en DQL, que Doctrine ne signale pas.

## Pendant le développement

Pour toujours voir vos derniers templates, éteignez le cache :

```yaml
when@dev:
    austral_cache:
        enabled: false
```

Votre code n'a pas à changer : sans cache, tout est recalculé à chaque fois.

## Place dans Austral

```
contracts  ←  tools-bundle  ←  cache-bundle  ←  content-block-bundle, domain-bundle
```
