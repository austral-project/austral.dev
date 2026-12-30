# entity-bundle

`austral/entity-bundle` est le socle des entités d'Austral. Il fournit une classe d'entité de base, un entity manager qui émet des événements, un repository enrichi, et un système d'attributs et de mapping sur lequel s'appuient les autres bundles (traductions, fichiers, domaines, SEO…).

Il fonctionne sans l'admin : seuls Symfony, Doctrine, `austral/contracts` et `austral/tools-bundle` sont nécessaires.

## Sommaire

| Page | Contenu |
|------|---------|
| Cette page | Installation, principes, premier exemple complet |
| [Les entités](entites.md) | Classe `Entity`, identifiant, dates, lecture et écriture par nom de champ |
| [L'entity manager](entity-manager.md) | Créer, enregistrer, dupliquer, supprimer |
| [Repository et requêtes](repository.md) | Rechercher, paginer, compter, conditions réutilisables |
| [Les événements](evenements.md) | Réagir à la création, l'enregistrement, la duplication, la suppression |
| [Attributs et mapping](attributs-et-mapping.md) | Décrire une entité par attributs, écrire son propre attribut |
| [Nettoyage des textes](nettoyage-des-textes.md) | `#[AustralEntitySanitize]`, règles fournies, règles du projet |
| [Référence](reference.md) | Commandes, services, paramètres, événements, méthodes |

## Prérequis

Cette documentation suppose que vous connaissez les bases de Symfony (services, autowiring) et de Doctrine (entité, `persist()`, `flush()`, migrations).

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3.7 ou plus, DoctrineBundle 3.2.2 ou plus

## Installation

```bash
composer require austral/entity-bundle
```

Avec Symfony Flex, le bundle est enregistré automatiquement. Sinon, ajoutez les deux bundles dans `config/bundles.php` :

```php
return [
    // ...
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
    Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
];
```

Le bundle n'a **aucune configuration obligatoire** ni aucune option sous `austral_entity`. Le seul réglage est un paramètre du conteneur, décrit dans la [référence](reference.md#paramètre).

Pour utiliser les migrations, installez `doctrine/doctrine-migrations-bundle` dans le projet : entity-bundle ne l'impose pas.

## Comment les pièces s'assemblent

| Pièce | Rôle | À écrire dans le projet |
|-------|------|-------------------------|
| **Entité** | Porte les données. Étend `Austral\EntityBundle\Entity\Entity` | Oui |
| **Repository** | Contient les requêtes. Étend `Austral\EntityBundle\Repository\EntityRepository` | Oui, même vide |
| **Entity manager** | Point d'entrée de votre code : lit, crée, enregistre, supprime. Étend `Austral\EntityBundle\EntityManager\EntityManager` | Oui, un par entité |
| **Événements** | Permettent aux bundles et au projet d'agir autour de l'enregistrement | Au besoin |
| **Mapping** | Rassemble les attributs Austral posés sur les entités | Au besoin |

Un entity manager Austral **n'est pas** l'entity manager de Doctrine : il l'utilise, pour une classe d'entité donnée. L'entity manager de Doctrine reste accessible avec `getDoctrineEntityManager()`.

## Premier exemple

Un article avec un titre, un texte et un état de publication. Avec `austral/maker-bundle`, la commande `austral:make:entity` génère les trois fichiers. Voici comment les écrire à la main.

### 1. L'entité

`src/Entity/Article.php`

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ArticleRepository;
use Austral\EntityBundle\Attribute\AustralEntitySanitize;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * @extends Entity<object>
 */
#[ORM\Table(name: 'app_article')]
#[ORM\Entity(repositoryClass: ArticleRepository::class)]
class Article extends Entity
{
  use EntityTimestampableTrait;

  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  #[ORM\Column(name: 'keyname', type: 'string', length: 255, unique: true)]
  protected ?string $keyname = null;

  #[AustralEntitySanitize('text')]
  #[ORM\Column(name: 'title', type: 'string', length: 255, nullable: true)]
  protected ?string $title = null;

  #[AustralEntitySanitize('html')]
  #[ORM\Column(name: 'body', type: 'text', nullable: true)]
  protected ?string $body = null;

  #[ORM\Column(name: 'is_published', type: 'boolean')]
  protected bool $isPublished = false;

  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  public function __toString(): string
  {
    return (string) $this->title;
  }

  public function arrayObject(): array
  {
    return ['id' => $this->id, 'title' => $this->title, 'isPublished' => $this->isPublished];
  }

  public function getKeyname(): ?string
  {
    return $this->keyname;
  }

  public function setKeyname(?string $keyname): self
  {
    $this->keyname = $keyname;

    return $this;
  }

  public function getTitle(): ?string
  {
    return $this->title;
  }

  public function setTitle(?string $title): self
  {
    $this->title = $title;

    return $this;
  }

  public function getBody(): ?string
  {
    return $this->body;
  }

  public function setBody(?string $body): self
  {
    $this->body = $body;

    return $this;
  }

  public function getIsPublished(): bool
  {
    return $this->isPublished;
  }

  public function setIsPublished(bool $isPublished): self
  {
    $this->isPublished = $isPublished;

    return $this;
  }
}
```

Deux points sont obligatoires :

- **redéclarer `$id`** avec son mapping Doctrine : la classe `Entity` ne le mappe pas ;
- **appeler `parent::__construct()`** et donner une valeur à `$id`.

### 2. Le repository

`src/Repository/ArticleRepository.php`

```php
<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Article;
use Austral\EntityBundle\ORM\AustralQueryBuilder;
use Austral\EntityBundle\Repository\EntityRepository;

/**
 * @extends EntityRepository<Article>
 */
class ArticleRepository extends EntityRepository
{
  /**
   * @return array<array-key, Article>
   */
  public function selectPublished(int $limit): array
  {
    return $this->selectByClosure(function (AustralQueryBuilder $queryBuilder) use ($limit): void {
      $queryBuilder->andWhere('root.isPublished = :isPublished')
        ->setParameter('isPublished', true)
        ->orderBy('root.created', 'DESC')
        ->setMaxResults($limit);
    });
  }
}
```

### 3. L'entity manager

`src/EntityManager/ArticleEntityManager.php`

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

Le constructeur fournit la classe de l'entité. Le service est donc injecté par l'autowiring de l'application, sans YAML.

### 4. La table

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### 5. L'utilisation

```php
use App\EntityManager\ArticleEntityManager;

final class ArticleImporter
{
  public function __construct(private readonly ArticleEntityManager $articles)
  {
  }

  public function import(string $keyname, string $title): void
  {
    $article = $this->articles->retrieveByKey('keyname', $keyname)
      ?? $this->articles->create(['keyname' => $keyname]);

    $article->setTitle($title);
    $this->articles->update($article);
  }
}
```

`create()` instancie l'objet sans l'enregistrer. C'est `update()` qui enregistre, pour un nouvel objet comme pour un objet existant.

## Place dans Austral

entity-bundle est dans la couche 1 (cœur). Les bundles suivants s'appuient sur son mapping :

| Bundle | Ce qu'il ajoute |
|--------|-----------------|
| entity-translate-bundle | `#[Translate]` : entités traduites |
| entity-file-bundle | `#[Path]`, `#[UploadParameters]`, `#[ImageSize]`, `#[Croppers]` : fichiers et images |
| domain-bundle | `#[DomainFilter]` : entités filtrées par domaine |
| elastic-search-bundle | `#[ElasticSearch]`, `#[ElasticSearchField]` : indexation |
| content-block-bundle | `#[ContentBlockTarget]` : entités sélectionnables dans les blocs de contenu |
| seo-bundle | `#[UrlParameterObject]` : entités qui ont une URL |
