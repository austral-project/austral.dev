# Référence

[Sommaire](README.md)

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

| Clé | Rôle |
|-----|------|
| `enabled` | Met l'index à jour à chaque enregistrement. La commande et la recherche marchent même avec `false` |
| `index_name` | Nom de l'index |
| `hosts` | Adresses du serveur |
| `logger.enabled` | Écrit chaque requête dans `var/log/elastic-search_<environnement>.log` |

> Le journal est actif par défaut, aussi en production. Il grossit vite et contient les mots cherchés par les visiteurs : mettez `enabled: false`, ou prévoyez sa rotation.

## Attributs

Espace de noms `Austral\ElasticSearchBundle\Attribute`.

| Attribut | Argument | Rôle |
|----------|----------|------|
| `#[ElasticSearch]` | `name` | Nom du type d'entité, dans `object_type` |
| | `fieldAttributes` | Champs sans propriété |
| `#[ElasticSearchField]` | `name` | Nom du champ dans le document |
| | `value` | Valeur fixe |
| | `mappingType` | Type Elasticsearch |
| | `keyname` | Nom de la propriété ou de la méthode, rempli seul ; à donner dans `fieldAttributes` |

## Services

| Alias public | Classe |
|--------------|--------|
| `austral.elastic_search` | `Services\ElasticSearch` |
| `austral.elastic_search.config` | `Configuration\ElasticSearchConfiguration` |

`Austral\ElasticSearchBundle\Services\ElasticSearch` s'injecte dans un constructeur.

| Méthode | Rôle |
|---------|------|
| `searchByQuery()` | [Chercher des mots](rechercher.md#langue-pagination-et-tri) |
| `searchByFiltres()`, `countByFilter()` | [Requête Elasticsearch](rechercher.md#recherche-avancée) |
| `createOrUpdateObject($entity)` | Envoyer une entité, dans toutes ses langues |
| `deleteObject($entity)` | Supprimer une entité, dans toutes ses langues |
| `deleteTranslate($translate)` | Supprimer une seule langue |
| `createIndex()`, `dropIndex()`, `hydrate()` | Ce que fait [la commande](indexer.md#la-commande) |
| `getClient()` | Client officiel |

Les erreurs des méthodes d'indexation ne sont pas levées : elles sont affichées par la commande et écrites dans le journal. Celles de la recherche sont levées.

## Le document

| Champ | Rempli par | Lecture dans `Result` |
|-------|------------|-----------------------|
| `title`, `content` | Vous | `getTitle()`, `getContent()` |
| `ref_h1`, `ref_title`, `ref_description`, `ref_url` | Vous ou seo-bundle | `getRefH1()`, `getRefTitle()`, `getRefDescription()`, `getRefUrl()` |
| `status` | Vous ou seo-bundle | `getSource()['status']` |
| `extra_content` | `DataHydrate` | `getExtraContentByKey('author')` |
| `language` | Le bundle, pour une entité traduite | `getLanguage()` |
| `object_type` | Le bundle | `getSource()['object_type']` |
| `object_id`, `object_classname` | Le bundle | `getObjectId()`, `getObjectClassname()` |
| `update` | Le bundle : date de modification, ou de l'envoi | `getUpdate()` |

Adresse du document : `article_<id>`, ou `page_<id>_<langue>` pour une entité traduite.

## Réglages de l'index

- Mots en minuscules, sans accents, coupés en débuts de 3 à 5 lettres.
- `language` est de type `keyword` : la valeur est comparée telle quelle.
- Les autres champs prennent le type choisi par Elasticsearch, sauf `mappingType`.
