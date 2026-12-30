# entity-bundle

`austral/entity-bundle` is the base of the Austral entities. It provides a base entity class, an entity manager that dispatches events, an enriched repository, and a system of attributes and mapping that the other bundles rely on (translations, files, domains, SEO…).

It works without the back office: only Symfony, Doctrine, `austral/contracts` and `austral/tools-bundle` are needed.

## Contents

| Page | Content |
|------|---------|
| This page | Installation, principles, first complete example |
| [Entities](entites.md) | `Entity` class, identifier, dates, reading and writing by field name |
| [The entity manager](entity-manager.md) | Create, save, duplicate, delete |
| [Repository and queries](repository.md) | Search, paginate, count, reusable conditions |
| [Events](evenements.md) | React to creation, saving, duplication, deletion |
| [Attributes and mapping](attributs-et-mapping.md) | Describe an entity with attributes, write your own attribute |
| [Cleaning texts](nettoyage-des-textes.md) | `#[AustralEntitySanitize]`, rules provided, rules of the project |
| [Reference](reference.md) | Commands, services, parameters, events, methods |

## Requirements

This documentation assumes that you know the basics of Symfony (services, autowiring) and of Doctrine (entity, `persist()`, `flush()`, migrations).

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3.7 or later, DoctrineBundle 3.2.2 or later

## Installation

```bash
composer require austral/entity-bundle
```

With Symfony Flex, the bundle is registered automatically. Otherwise, add both bundles in `config/bundles.php`:

```php
return [
    // ...
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
    Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
];
```

The bundle has **no required configuration** nor any option under `austral_entity`. The only setting is a parameter of the container, described in the [reference](reference.md#parameter).

To use migrations, install `doctrine/doctrine-migrations-bundle` in the project: entity-bundle does not impose it.

## How the pieces fit together

| Piece | Role | To write in the project |
|-------|------|-------------------------|
| **Entity** | Holds the data. Extends `Austral\EntityBundle\Entity\Entity` | Yes |
| **Repository** | Contains the queries. Extends `Austral\EntityBundle\Repository\EntityRepository` | Yes, even empty |
| **Entity manager** | Entry point of your code: reads, creates, saves, deletes. Extends `Austral\EntityBundle\EntityManager\EntityManager` | Yes, one per entity |
| **Events** | Let the bundles and the project act around the saving | As needed |
| **Mapping** | Gathers the Austral attributes placed on the entities | As needed |

An Austral entity manager **is not** the entity manager of Doctrine: it uses it, for a given entity class. The entity manager of Doctrine remains available with `getDoctrineEntityManager()`.

## First example

An article with a title, a text and a publication status. With `austral/maker-bundle`, the command `austral:make:entity` generates the three files. Here is how to write them by hand.

### 1. The entity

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

Two points are required:

- **declare `$id` again** with its Doctrine mapping: the `Entity` class does not map it;
- **call `parent::__construct()`** and give a value to `$id`.

### 2. The repository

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

### 3. The entity manager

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

The constructor provides the class of the entity. The service is therefore injected by the autowiring of the application, without YAML.

### 4. The table

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

### 5. Usage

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

`create()` instantiates the object without saving it. It is `update()` that saves, for a new object as well as for an existing one.

## Place in Austral

entity-bundle is in layer 1 (core). The following bundles rely on its mapping:

| Bundle | What it adds |
|--------|-----------------|
| entity-translate-bundle | `#[Translate]`: translated entities |
| entity-file-bundle | `#[Path]`, `#[UploadParameters]`, `#[ImageSize]`, `#[Croppers]`: files and images |
| domain-bundle | `#[DomainFilter]`: entities filtered by domain |
| elastic-search-bundle | `#[ElasticSearch]`, `#[ElasticSearchField]`: indexing |
| content-block-bundle | `#[ContentBlockTarget]`: entities that can be selected in the content blocks |
| seo-bundle | `#[UrlParameterObject]`: entities that have a URL |
