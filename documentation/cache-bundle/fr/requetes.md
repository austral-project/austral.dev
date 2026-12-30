# Garder une requête

[Sommaire](README.md)

`ResultCache` garde les lignes lues en base. Doctrine en refait des entités normales, que l'on peut modifier et enregistrer.

## Quand s'en servir

| Besoin | Cache |
|--------|-------|
| Afficher du HTML | [RenderCache](rendus.md), qui évite aussi le template |
| Des entités lues à chaque page et rarement modifiées : domaines, menus, réglages | `ResultCache` |
| Une recherche, une liste avec beaucoup de filtres | Aucun |

## Exemple

```php
<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Article;
use Austral\CacheBundle\Cache\ResultCache;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * @extends ServiceEntityRepository<Article>
 */
#[AutoconfigureTag('austral.cache.result_key', ['key' => 'app.latest_articles', 'class' => Article::class])]
final class ArticleRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry, private readonly ResultCache $resultCache)
  {
    parent::__construct($registry, Article::class);
  }

  /**
   * @return list<Article>
   */
  public function findLatest(int $limit = 5): array
  {
    $query = $this->createQueryBuilder('root')
      ->where('root.isPublished = true')
      ->orderBy('root.created', 'DESC')
      ->setMaxResults($limit)
      ->getQuery();
    $this->resultCache->apply($query, 'app.latest_articles');

    return $query->getResult();
  }
}
```

Deux choses à faire :

1. `apply()`, avant `getResult()`, donne une **clé** à la requête ;
2. le tag `austral.cache.result_key` dit quelle entité vide cette clé.

Quand un article est créé, modifié ou supprimé, la clé est supprimée, et la requête suivante lit la base.

> **Sans le tag, rien ne vide la clé** : avec `ttl: 0`, l'ancien résultat reste jusqu'au prochain vidage.

## Déclarer la clé en YAML

Dans un bundle, ou sans attribut :

```yaml
services:
    App\Repository\ArticleRepository:
        tags:
            - { name: austral.cache.result_key, key: 'app.latest_articles', class: 'App\Entity\Article' }
```

- `class` accepte une classe, une classe parente ou une interface.
- Une requête qui lit plusieurs entités demande **un tag par classe**, avec la même clé. Pour une entité traduite, la classe principale suffit.
- Préfixez la clé : elle est partagée par toute l'application.

## Paramètres de la requête

Une même clé convient à la même requête avec des paramètres différents : chaque résultat est gardé à part, et tous sont supprimés ensemble.

## Durée

```php
$this->resultCache->apply($query, 'app.latest_articles', 600);   // 10 minutes
```

Une durée est nécessaire quand le résultat dépend de l'heure : un article à publier à midi n'est enregistré par personne à midi.

## Vider à la main

```php
$resultCache->delete('app.latest_articles');
```
