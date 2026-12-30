# Rechercher

[Sommaire](README.md)

## Une page de recherche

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
  <p>La recherche est indisponible pour le moment.</p>
{% elseif results %}
  <p>{{ results.nbResults }} résultat(s)</p>
  {% for result in results.searchObjects %}
    <h2>{{ result.getHightLightByKey('title')|raw }}</h2>
    <p>{{ result.getHightLightByKey('content')|raw }}</p>
  {% endfor %}
{% endif %}
```

> `searchByQuery()` lève une exception si le serveur ne répond pas ou si l'index n'existe pas. Attrapez-la, comme ici, pour ne pas afficher une page d'erreur.

> Pour créer l'adresse d'un résultat, servez-vous de `getObjectId()`, ou de `getRefUrl()` avec seo-bundle.

## Comment les mots sont cherchés

`searchByQuery()` accepte ce que le visiteur tape, même mal écrit.

| Saisie | Trouve « Été à la plage » |
|--------|---------------------------|
| `plage`, `PLAGE`, `ete` | Oui : majuscules et accents ne comptent pas |
| `pla` | Oui : le début d'un mot suffit |
| `été à la plage` | Oui : les mots de moins de 3 lettres sont ignorés |
| `"plage`, `plage !` | Oui : la ponctuation est ignorée |
| `la` | Non : il faut au moins 3 lettres |
| `lage` | Non : seul le début d'un mot est cherché |
| `plage montagne` | Non : tous les mots sont demandés, dans un même champ |

Tous les champs du document sont cherchés, y compris les vôtres.

La recherche est large : elle compare les 3 à 5 premières lettres. « plage » trouve donc aussi « plaque » ; les résultats les plus proches viennent en premier.

## Langue, pagination et tri

```php
$results = $elasticSearch->searchByQuery(
  'plage',
  offset: 20,
  limit: 10,
  language: 'fr',
  sort: [['update' => 'desc']],
);
```

| Argument | Par défaut | Rôle |
|----------|------------|------|
| `query` | | Les mots cherchés |
| `offset` | `0` | Nombre de résultats passés |
| `limit` | `20` | Nombre de résultats demandés |
| `language` | toutes | Ne garde que cette langue |
| `keyname` | `null` | Nom libre, donné à l'[événement](#modifier-toutes-les-recherches) |
| `sort` | pertinence | Tri, au format d'Elasticsearch |
| `body` | `[]` | Autres options d'Elasticsearch, comme `highlight` |

- **Avec `language`, une entité non traduite n'est pas trouvée**, sauf si elle remplit elle-même le champ `language`.
- On trie sur un nombre, une date ou un champ `keyword`, pas sur un texte. Pour trier par titre : `title.keyword`.
- Elasticsearch refuse d'aller au-delà de 10 000 résultats avec `offset`.

`getNbResults()` donne le nombre total de résultats, pas seulement ceux de la page.

## Lire un résultat

`getSearchObjects()` donne une liste de `Result` :

```php
foreach ($results->getSearchObjects() as $result)
{
  $result->getTitle();             // Été à la plage
  $result->getObjectId();          // identifiant de l'entité
  $result->getObjectClassname();   // App\Entity\Article
  $result->getSource();            // tout le document
}
```

Un champ absent du document donne `null`.

`getObject()` est toujours vide : le bundle ne relit pas les entités en base. Pour les charger :

```php
$ids = array_map(fn (Result $result) => $result->getObjectId(), $results->getSearchObjects());
$articles = $articleRepository->findBy(['id' => $ids]);
```

### Mettre en avant les mots trouvés

`getHightLightByKey()` donne un extrait où chaque mot trouvé est entouré d'une balise `<span class="value">`. Il existe pour `title`, `ref_h1`, `ref_title` et `content`.

Le reste du texte est protégé (`<` devient `&lt;`) : `|raw` est donc sans danger **sur cette valeur seulement**.

Pour d'autres balises ou d'autres champs, donnez votre `highlight`, en gardant `encoder` :

```php
$elasticSearch->searchByQuery('plage', body: [
  'highlight' => [
    'encoder' => 'html',
    'pre_tags' => ['<mark>'],
    'post_tags' => ['</mark>'],
    'fields' => ['title' => ['number_of_fragments' => 0]],
  ],
]);
```

## Recherche avancée

`searchByFiltres()` accepte n'importe quelle [requête Elasticsearch](https://www.elastic.co/docs/reference/query-languages/querydsl) :

```php
$results = $elasticSearch->searchByFiltres([
  'bool' => [
    'must' => [['match' => ['title' => 'plage']]],
    'filter' => [['term' => ['object_type.keyword' => 'article']]],
  ],
]);
```

`countByFilter($filtres)` donne seulement le nombre.

> N'y mettez pas la saisie d'un visiteur dans un `query_string` : un simple guillemet oublié donne une erreur.

Pour tout le reste, `getClient()` donne le [client officiel](https://www.elastic.co/docs/reference/elasticsearch/clients/php).

## Modifier toutes les recherches

`EVENT_FILTER` arrive avant chaque recherche. Il est utile pour ajouter une règle partout :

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

Il est appelé deux fois par recherche : une fois pour compter, une fois pour lire. `getKeyname()` reconnaît une recherche précise.
