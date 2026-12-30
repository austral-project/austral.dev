# Index

[Contents](README.md)

A **document** is what Elasticsearch keeps of an entity: a few fields, chosen by you.

## Choose the fields

`#[ElasticSearch]` on the class makes it searchable, `#[ElasticSearchField]` adds a value to the document:

```php
#[ElasticSearch(name: 'article')]
class Article extends Entity
{
  #[ElasticSearchField(name: 'title')]
  protected string $name = '';

  #[ElasticSearchField(name: 'content')]
  public function searchContent(): string
  {
    return strip_tags((string) $this->body);
  }
}
```

| On | Value sent |
|-----|----------------|
| a property | Its value |
| a method without an argument | What it returns |

- **Always give `name`**: it is the name of the field in the document.
- Prefer a method for a rich text: remove the HTML, otherwise the tags are searched and shown.
- Only send what can be **public**: the search checks no right.

### Known field names

These names have a method in the results and are used to highlight the words found:

| `name` | Use |
|--------|-------|
| `title` | Title |
| `content` | Main text |
| `ref_h1`, `ref_title`, `ref_description` | Page title, title and description for search engines |
| `ref_url` | Address |
| `status` | State |
| `language` | Language; filled in by itself for a translated entity |

Any other name is possible. It is read with `getSource()`.

The names `object_type`, `object_id`, `object_classname` and `update` are filled in by the bundle.

### A fixed value, a type

```php
#[ElasticSearch(name: 'article', fieldAttributes: [
  new ElasticSearchField(name: 'status', keyname: 'status', value: 'published'),
])]
```

`fieldAttributes` adds a field without a property. It needs a different `keyname` for each field.

`mappingType` sets an [Elasticsearch type](https://www.elastic.co/docs/reference/elasticsearch/mapping-reference/field-data-types), useful to sort or filter:

```php
#[ElasticSearchField(name: 'category', mappingType: 'keyword')]
protected string $category = '';
```

> The type of a field cannot be changed in an index that exists. Create the index again after you change it.

### Prepare everything in a method

If the entity has a `getElasticSearchValues()` method, its values are added to the document:

```php
public function getElasticSearchValues(): DataHydrate
{
  return DataHydrate::create($this)
    ->setTitle($this->name)
    ->setContent($this->searchContent())
    ->addExtraContent('author', $this->author);
}
```

A field also declared with an attribute takes the value of the attribute.

## Translated entities

A [translated entity](../../entity-translate-bundle/en/README.md) gives **one document per language**. Place `#[ElasticSearch]` on the main entity, and `#[ElasticSearchField]` on the fields of either class:

```php
#[ElasticSearch(name: 'page')]
#[Translate(relationClass: PageTranslate::class)]
#[ORM\Table(name: 'app_page')]
#[ORM\Entity(repositoryClass: PageRepository::class)]
class Page extends Entity implements TranslateMasterInterface
{
  use EntityTranslateMasterTrait;

  // ...
}
```

```php
#[ORM\Table(name: 'app_page_translate')]
#[ORM\Entity]
class PageTranslate extends Entity implements TranslateChildInterface
{
  use EntityTranslateChildTrait;

  #[ElasticSearchField(name: 'title')]
  #[ORM\Column(name: 'title', type: 'string', length: 255, nullable: true)]
  protected ?string $title = null;

  // ...
}
```

Each document has its `language`. The translated fields are read in this language, the others are repeated in each document.

Removing a language only deletes its document.

## The command

```bash
php bin/console austral:elastic-search --drop --create --hydrate
```

| Option | Effect |
|--------|-------|
| `--drop` | Deletes the index |
| `--create` | Creates the index if it does not exist |
| `--hydrate` | Sends all the searchable entities |
| `--search="word"` | Runs a search and shows it (in debug mode) |

The options can be combined and are run in this order.

To run again in full:

- at the installation, and after an update of the bundle that asks for it;
- when the fields of an entity change;
- after an outage of Elasticsearch or a change made directly in the database.

> Always create the index with `--create`. If you send entities without it, Elasticsearch creates an index without the settings of Austral, and the filter by language does not work.

> With `--drop`, the search is empty until the end of the command.

## The automatic update

When `enabled` is `true`, each creation, change or deletion made with Doctrine updates the index right away.

- **An outage of Elasticsearch does not prevent saving**: the entity is in the database, but the index is no longer up to date. Run the command again.
- The request is sent during the save, which therefore waits for the answer of the server.
- An `UPDATE` or `DELETE` query written in SQL or in DQL is not seen.

To index by hand:

```php
$elasticSearch->createOrUpdateObject($article);
$elasticSearch->deleteObject($article);
```

> `hydrate()` clears the memory of Doctrine: the entities loaded before can no longer be saved. Read them again from the database after the call, or rather run the command.

## The events

### Only index a part of the entities

`EVENT_OBJECTS` comes before each sending, from the command as well as when saving. Remove what must not be searchable:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Article;
use Austral\ElasticSearchBundle\Event\ElasticSearchSelectObjectsEvent;
use Austral\ElasticSearchBundle\Model\ObjectToHydrate;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ElasticSearchSelectObjectsEvent::EVENT_OBJECTS)]
final class PublishedArticleListener
{
  public function __invoke(ElasticSearchSelectObjectsEvent $event): void
  {
    if (Article::class !== $event->getEntityClass())
    {
      return;
    }
    $event->setObjectsToHydrate(array_filter(
      $event->getObjectsToHydrate(),
      static function (ObjectToHydrate $objectToHydrate): bool {
        $article = $objectToHydrate->getObject();

        return $article instanceof Article && $article->isPublished();
      },
    ));
  }
}
```

> An article already in the index stays there when it is unpublished: excluding it here does not delete it. Call `deleteObject()` at that time, or also filter when searching.

### Complete a document

`EVENT_HYDRATE` gives the document just before it is sent:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Article;
use Austral\ElasticSearchBundle\Event\ElasticSearchHydrateObjectEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ElasticSearchHydrateObjectEvent::EVENT_HYDRATE)]
final class ArticleDocumentListener
{
  public function __invoke(ElasticSearchHydrateObjectEvent $event): void
  {
    $article = $event->getObject();
    if ($article instanceof Article)
    {
      $event->addValuesParameter('length', mb_strlen($article->searchContent()));
    }
  }
}
```

### Change the settings of the index

`ElasticSearchEvent::EVENT_CREATE_INDEX` gives the settings sent by `--create`, with `getElasticSearchParameters()` and `setElasticSearchParameters()`.

### All the events

| Constant | Class | When |
|-----------|--------|--------|
| `EVENT_CREATE_INDEX` | `ElasticSearchEvent` | Creation of the index |
| `EVENT_QUERY_BUILDER` | `ElasticSearchSelectObjectsEvent` | Doctrine query of `--hydrate`, once to count then once per page |
| `EVENT_OBJECTS` | `ElasticSearchSelectObjectsEvent` | Entities chosen, before the sending |
| `EVENT_HYDRATE` | `ElasticSearchHydrateObjectEvent` | Document ready |
| `EVENT_FILTER` | `ElasticSearchEvent` | [Before a search](rechercher.md#change-all-the-searches) |

## With seo-bundle

When seo-bundle is installed, an entity that has addresses gives **one document per address** (domain and language), and not one per language. Only the published and public addresses are sent, with their title, their description and their path in `ref_url`.
