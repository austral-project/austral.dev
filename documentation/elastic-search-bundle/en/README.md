# elastic-search-bundle

`austral/elastic-search-bundle` adds a search engine to an Austral site, with [Elasticsearch](https://www.elastic.co/fr/elasticsearch).

You say which entities can be searched and which fields to send. The index then follows each save by itself.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first example |
| [Index](indexer.md) | Everyone | Choose the fields, translations, command, events |
| [Search](rechercher.md) | Everyone | Search page, language, pagination, filters |
| [Reference](reference.md) | Everyone | Configuration, attributes, services, fields of a result |

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- an Elasticsearch 8 or 9 server
- [entity-bundle](../../entity-bundle/en/README.md) installed

## Installation

```bash
composer require austral/elastic-search-bundle
```

The PHP client installed must have the **same major version as your server**. For an Elasticsearch 8 server:

```bash
composer require elasticsearch/elasticsearch:^8.19
```

With the Austral recipes, Symfony Flex declares the bundle and creates the configuration. Otherwise, add it in `config/bundles.php`:

```php
return [
    // ...
    Austral\ElasticSearchBundle\AustralElasticSearchBundle::class => ['all' => true],
];
```

## Configuration

```yaml
# config/packages/austral_elastic_search.yaml
austral_elastic_search:
    enabled: true
    index_name: my-site
    hosts:
        - '%env(ELASTICSEARCH_URL)%'
```

```bash
# .env
ELASTICSEARCH_URL=http://localhost:9200
```

- **`enabled` is `false` by default**, in the recipe too: nothing is sent as long as you do not enable it.
- Give an `index_name` that is **different for each site and each environment** that shares the same server.
- A server protected by a password is written `https://user:password@server:9200`, in `.env.local`.

## First example

### 1. Make an entity searchable

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ArticleRepository;
use Austral\ElasticSearchBundle\Attribute\ElasticSearch;
use Austral\ElasticSearchBundle\Attribute\ElasticSearchField;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

#[ElasticSearch(name: 'article', fieldAttributes: [
  new ElasticSearchField(name: 'status', keyname: 'status', value: 'published'),
])]
#[ORM\Table(name: 'app_article')]
#[ORM\Entity(repositoryClass: ArticleRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Article extends Entity
{
  use EntityTimestampableTrait;

  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  #[ElasticSearchField(name: 'title')]
  #[ORM\Column(name: 'name', type: 'string', length: 255)]
  protected string $name = '';

  #[ORM\Column(name: 'body', type: 'text', nullable: true)]
  protected ?string $body = null;

  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  #[ElasticSearchField(name: 'content')]
  public function searchContent(): string
  {
    return strip_tags((string) $this->body);
  }

  // ... getters and setters
}
```

### 2. Create the index

```bash
php bin/console austral:elastic-search --create --hydrate
```

### 3. Search

```php
$results = $elasticSearch->searchByQuery('beach');

$results->getNbResults();                       // 1
$results->getSearchObjects()[0]->getTitle();    // Café at the beach
```

That is all: an article created, changed or deleted afterwards is updated in the index.

## Place in Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  elastic-search-bundle  ←  seo-bundle (facultatif)
```

With seo-bundle, an entity that has addresses is saved once per public address. See [With seo-bundle](indexer.md#with-seo-bundle).
