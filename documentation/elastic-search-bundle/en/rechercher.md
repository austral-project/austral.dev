# Search

[Contents](README.md)

## A search page

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Austral\ElasticSearchBundle\Services\ElasticSearch;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SearchController extends AbstractController
{
  #[Route('/recherche', name: 'app_search', methods: ['GET'])]
  public function __invoke(Request $request, ElasticSearch $elasticSearch): Response
  {
    $query = trim($request->query->getString('q'));
    $results = null;
    $error = false;
    if ('' !== $query)
    {
      try
      {
        $results = $elasticSearch->searchByQuery($query, limit: 10);
      }
      catch (\Exception)
      {
        $error = true;
      }
    }

    return $this->render('search.html.twig', ['query' => $query, 'results' => $results, 'error' => $error]);
  }
}
```

```twig
<form action="{{ path('app_search') }}">
  <input type="search" name="q" value="{{ query }}" aria-label="Rechercher">
  <button>Rechercher</button>
</form>

{% if error %}
  <p>The search is not available at the moment.</p>
{% elseif results %}
  <p>{{ results.nbResults }} result(s)</p>
  {% for result in results.searchObjects %}
    <h2>{{ result.getHightLightByKey('title')|raw }}</h2>
    <p>{{ result.getHightLightByKey('content')|raw }}</p>
  {% endfor %}
{% endif %}
```

> `searchByQuery()` throws an exception if the server does not answer or if the index does not exist. Catch it, as here, so as not to show an error page.

> To create the address of a result, use `getObjectId()`, or `getRefUrl()` with seo-bundle.

## How the words are searched

`searchByQuery()` accepts what the visitor types, even badly written.

| Typed | Finds "Café at the beach" |
|--------|---------------------------|
| `beach`, `BEACH`, `cafe` | Yes: capital letters and accents do not count |
| `bea` | Yes: the start of a word is enough |
| `café at the beach` | Yes: the words of less than 3 letters are ignored |
| `"beach`, `beach !` | Yes: the punctuation is ignored |
| `at` | No: at least 3 letters are needed |
| `each` | No: only the start of a word is searched |
| `beach mountain` | No: all the words are required, in the same field |

All the fields of the document are searched, including yours.

The search is broad: it compares the first 3 to 5 letters. "beach" therefore also finds "beard"; the closest results come first.

## Language, pagination and sorting

```php
$results = $elasticSearch->searchByQuery(
  'beach',
  offset: 20,
  limit: 10,
  language: 'fr',
  sort: [['update' => 'desc']],
);
```

| Argument | Default | Role |
|----------|------------|------|
| `query` | | The words searched |
| `offset` | `0` | Number of results skipped |
| `limit` | `20` | Number of results requested |
| `language` | all | Only keeps this language |
| `keyname` | `null` | Free name, given to the [event](#change-all-the-searches) |
| `sort` | relevance | Sorting, in the format of Elasticsearch |
| `body` | `[]` | Other options of Elasticsearch, such as `highlight` |

- **With `language`, an entity that is not translated is not found**, unless it fills in the `language` field itself.
- You sort on a number, a date or a `keyword` field, not on a text. To sort by title: `title.keyword`.
- Elasticsearch refuses to go beyond 10,000 results with `offset`.

`getNbResults()` gives the total number of results, not only those of the page.

## Read a result

`getSearchObjects()` gives a list of `Result`:

```php
foreach ($results->getSearchObjects() as $result)
{
  $result->getTitle();             // Café at the beach
  $result->getObjectId();          // identifier of the entity
  $result->getObjectClassname();   // App\Entity\Article
  $result->getSource();            // the whole document
}
```

A field missing from the document gives `null`.

`getObject()` is always empty: the bundle does not read the entities from the database again. To load them:

```php
$ids = array_map(fn (Result $result) => $result->getObjectId(), $results->getSearchObjects());
$articles = $articleRepository->findBy(['id' => $ids]);
```

### Highlight the words found

`getHightLightByKey()` gives an excerpt where each word found is surrounded by a `<span class="value">` tag. It exists for `title`, `ref_h1`, `ref_title` and `content`.

The rest of the text is protected (`<` becomes `&lt;`): `|raw` is therefore safe **on this value only**.

For other tags or other fields, give your `highlight`, and keep `encoder`:

```php
$elasticSearch->searchByQuery('beach', body: [
  'highlight' => [
    'encoder' => 'html',
    'pre_tags' => ['<mark>'],
    'post_tags' => ['</mark>'],
    'fields' => ['title' => ['number_of_fragments' => 0]],
  ],
]);
```

## Advanced search

`searchByFiltres()` accepts any [Elasticsearch query](https://www.elastic.co/docs/reference/query-languages/querydsl):

```php
$results = $elasticSearch->searchByFiltres([
  'bool' => [
    'must' => [['match' => ['title' => 'beach']]],
    'filter' => [['term' => ['object_type.keyword' => 'article']]],
  ],
]);
```

`countByFilter($filters)` only gives the number.

> Do not put what a visitor types in a `query_string`: a single forgotten quotation mark gives an error.

For everything else, `getClient()` gives the [official client](https://www.elastic.co/docs/reference/elasticsearch/clients/php).

## Change all the searches

`EVENT_FILTER` comes before each search. It is useful to add a rule everywhere:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\ElasticSearchBundle\Event\ElasticSearchEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ElasticSearchEvent::EVENT_FILTER)]
final class SearchFilterListener
{
  public function __invoke(ElasticSearchEvent $event): void
  {
    if ('articles' !== $event->getKeyname())
    {
      return;
    }
    $parameters = $event->getElasticSearchParameters();
    $parameters['body']['query'] = ['bool' => [
      'must' => [$parameters['body']['query'] ?? ['match_all' => new \stdClass()]],
      'filter' => [['term' => ['object_type.keyword' => 'article']]],
    ]];
    $event->setElasticSearchParameters($parameters);
  }
}
```

It is called twice per search: once to count, once to read. `getKeyname()` recognizes a precise search.
