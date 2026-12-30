# Reference

[Contents](README.md)

## Configuration

```yaml
# config/packages/austral_elastic_search.yaml
austral_elastic_search:
    enabled: false
    index_name: elastic-search
    hosts: []
    logger:
        enabled: true
```

| Key | Role |
|-----|------|
| `enabled` | Updates the index at each save. The command and the search work even with `false` |
| `index_name` | Name of the index |
| `hosts` | Addresses of the server |
| `logger.enabled` | Writes each request in `var/log/elastic-search_<environment>.log` |

> The log is active by default, in production too. It grows fast and contains the words searched by the visitors: set `enabled: false`, or plan its rotation.

## Attributes

Namespace `Austral\ElasticSearchBundle\Attribute`.

| Attribute | Argument | Role |
|----------|----------|------|
| `#[ElasticSearch]` | `name` | Name of the type of entity, in `object_type` |
| | `fieldAttributes` | Fields without a property |
| `#[ElasticSearchField]` | `name` | Name of the field in the document |
| | `value` | Fixed value |
| | `mappingType` | Elasticsearch type |
| | `keyname` | Name of the property or of the method, filled in by itself; to give in `fieldAttributes` |

## Services

| Public alias | Class |
|--------------|--------|
| `austral.elastic_search` | `Services\ElasticSearch` |
| `austral.elastic_search.config` | `Configuration\ElasticSearchConfiguration` |

`Austral\ElasticSearchBundle\Services\ElasticSearch` is injected in a constructor.

| Method | Role |
|---------|------|
| `searchByQuery()` | [Search for words](rechercher.md#language-pagination-and-sorting) |
| `searchByFiltres()`, `countByFilter()` | [Elasticsearch query](rechercher.md#advanced-search) |
| `createOrUpdateObject($entity)` | Send an entity, in all its languages |
| `deleteObject($entity)` | Delete an entity, in all its languages |
| `deleteTranslate($translate)` | Delete a single language |
| `createIndex()`, `dropIndex()`, `hydrate()` | What [the command](indexer.md#the-command) does |
| `getClient()` | Official client |

The errors of the indexing methods are not thrown: they are shown by the command and written in the log. Those of the search are thrown.

## The document

| Field | Filled in by | Reading in `Result` |
|-------|------------|-----------------------|
| `title`, `content` | You | `getTitle()`, `getContent()` |
| `ref_h1`, `ref_title`, `ref_description`, `ref_url` | You or seo-bundle | `getRefH1()`, `getRefTitle()`, `getRefDescription()`, `getRefUrl()` |
| `status` | You or seo-bundle | `getSource()['status']` |
| `extra_content` | `DataHydrate` | `getExtraContentByKey('author')` |
| `language` | The bundle, for a translated entity | `getLanguage()` |
| `object_type` | The bundle | `getSource()['object_type']` |
| `object_id`, `object_classname` | The bundle | `getObjectId()`, `getObjectClassname()` |
| `update` | The bundle: date of the change, or of the sending | `getUpdate()` |

Address of the document: `article_<id>`, or `page_<id>_<language>` for a translated entity.

## Settings of the index

- Words in lowercase, without accents, cut into starts of 3 to 5 letters.
- `language` is of type `keyword`: the value is compared as it is.
- The other fields take the type chosen by Elasticsearch, except with `mappingType`.
