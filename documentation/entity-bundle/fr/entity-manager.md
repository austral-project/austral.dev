# L'entity manager

[Sommaire](README.md)

L'entity manager d'Austral regroupe tout ce que votre code fait avec une entité. Il délègue les lectures au [repository](repository.md) et émet des [événements](evenements.md) autour des écritures.

## Un service par entité

```php
<?php

declare(strict_types=1);

namespace App\EntityManager;

use App\Entity\Article;
use App\Repository\ArticleRepository;
use Austral\EntityBundle\EntityManager\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * @extends EntityManager<Article>
 */
class ArticleEntityManager extends EntityManager
{
  public function __construct(EntityManagerInterface $doctrineEntityManager, EventDispatcherInterface $eventDispatcher)
  {
    parent::__construct($doctrineEntityManager, $eventDispatcher, Article::class);
  }

  /**
   * @return array<array-key, Article>
   */
  public function selectPublished(int $limit = 10): array
  {
    return $this->repository instanceof ArticleRepository ? $this->repository->selectPublished($limit) : [];
  }
}
```

Dans un bundle, où les services sont déclarés explicitement :

```yaml
services:
  Acme\BlogBundle\EntityManager\ArticleEntityManager:
    arguments:
      $doctrineEntityManager: '@doctrine.orm.entity_manager'
      $eventDispatcher:       '@event_dispatcher'
```

### Le service générique `austral.entity_manager`

Ce service n'est lié à **aucune classe**. Ses méthodes de lecture ne trouvent donc rien, sans erreur : `selectAll()` renvoie `[]`, `countAll()` renvoie `0`, `retrieveById()` renvoie `null`.

Il sert à obtenir le repository d'une classe connue seulement à l'exécution :

```php
$repository = $entityManager->getRepository(Article::class);
```

N'appelez pas `setClass()` dessus : le service est partagé, et le changement toucherait tout le code qui l'utilise.

## Créer

```php
$article = $articles->create([
  'keyname' => 'accueil',
  'title' => 'Bienvenue',
]);
$articles->update($article);
```

`create()` instancie l'objet, remplit les valeurs données et émet `austral.entity_manager.create`. **Rien n'est enregistré** avant `update()`.

- Les valeurs passent par les setters. Un champ Doctrine sans setter lève une exception.
- Seuls les champs simples sont pris en compte. Les **relations** et les clés inconnues sont ignorées, sans erreur : utilisez le setter de la relation.

## Enregistrer

```php
$articles->update($article);
```

`update()` convient à un nouvel objet comme à un objet existant. Dans l'ordre :

1. l'événement `austral.entity_manager.update` est émis ;
2. l'objet est confié à Doctrine (`persist()`) ;
3. `flush()` enregistre.

### Enregistrer plusieurs objets

Passez `false` en deuxième argument, puis appelez `flush()` une seule fois :

```php
foreach ($rows as $row)
{
  $articles->update($articles->create($row), false);
}
$articles->flush();
```

`flush()` enregistre **toutes** les modifications en attente dans Doctrine, y compris celles faites par un autre entity manager. Les événements `push`, eux, ne concernent que les objets passés par cet entity manager.

### Le troisième argument, `$dispatchToFlush`

Les événements `push.before` et `push.after` sont émis pour une création, une copie et une suppression, mais **pas pour une simple modification**. Pour les recevoir aussi dans ce cas :

```php
$articles->update($article, true, true);
```

## Dupliquer

```php
$copy = $articles->duplicate($article);
$copy->setTitle('Copie de '.$article->getTitle());
$articles->update($copy);
```

La copie n'est pas enregistrée tant que `update()` n'est pas appelé. Ce qui change par rapport à l'original :

| Champ | Résultat |
|-------|----------|
| Identifiant de type texte | Nouvel UUID |
| Champ texte avec `unique: true` | Suffixe aléatoire : `accueil` devient `accueil - o567qs32` |
| Autres champs | Copiés tels quels |

À prévoir dans le projet :

- une unicité déclarée sur **plusieurs colonnes** (`#[ORM\UniqueConstraint]`) n'est pas détectée ;
- le suffixe ajoute 11 caractères : laissez de la marge dans la longueur de la colonne ;
- un champ unique d'un autre type (un nombre, par exemple) est copié à l'identique, et l'enregistrement échouera ;
- les **objets liés** ne sont pas dupliqués. Traitez-les dans un listener de l'événement [`duplicate`](evenements.md#adapter-une-copie).

Les bundles installés complètent la copie : entity-translate-bundle duplique les traductions, entity-file-bundle les fichiers.

## Supprimer

```php
$articles->delete($article);          // un objet
$articles->deletes([$first, $second]); // plusieurs, en un seul flush
```

Ces deux méthodes émettent les événements, contrairement à [`deleteByClosure()`](repository.md#supprimer-par-requête) et à `truncate()`.

### Vider la table

```php
$articles->truncate();
```

`truncate()` supprime **toutes les lignes**, sans confirmation ni événement. Sur MySQL et MariaDB, les clés étrangères sont désactivées pendant l'opération, puis réactivées : des lignes d'autres tables peuvent garder une référence vers un objet disparu. Sur les autres bases, la suppression est faite en cascade quand la plateforme le permet. Avec PostgreSQL, les tables liées sont donc vidées aussi.

## Méthodes Doctrine

| Méthode | Rôle |
|---------|------|
| `flush()` | Enregistre les modifications en attente et émet les événements `push` |
| `refresh($object)` | Recharge l'objet depuis la base |
| `clear()` | Détache tous les objets suivis par Doctrine, pour libérer la mémoire d'un long import |
| `getDoctrineEntityManager()` | L'entity manager de Doctrine |

Un appel direct à `flush()` sur l'entity manager de **Doctrine** enregistre les données, mais n'émet pas les événements `push` d'Austral.
