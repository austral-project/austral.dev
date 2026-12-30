# Indexer

[Sommaire](README.md)

Un **document** est ce qu'Elasticsearch garde d'une entité : quelques champs, choisis par vous.

## Choisir les champs

`#[ElasticSearch]` sur la classe la rend cherchable, `#[ElasticSearchField]` ajoute une valeur au document :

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

| Sur | Valeur envoyée |
|-----|----------------|
| une propriété | Sa valeur |
| une méthode sans argument | Ce qu'elle retourne |

- **Donnez toujours `name`** : c'est le nom du champ dans le document.
- Préférez une méthode pour un texte riche : retirez le HTML, sinon les balises sont cherchées et affichées.
- N'envoyez que ce qui peut être **public** : la recherche ne vérifie aucun droit.

### Noms de champs connus

Ces noms ont une méthode dans les résultats et servent à la mise en avant des mots trouvés :

| `name` | Usage |
|--------|-------|
| `title` | Titre |
| `content` | Texte principal |
| `ref_h1`, `ref_title`, `ref_description` | Titre de page, titre et description pour les moteurs de recherche |
| `ref_url` | Adresse |
| `status` | État |
| `language` | Langue ; remplie seule pour une entité traduite |

Tout autre nom est possible. Il se lit avec `getSource()`.

Les noms `object_type`, `object_id`, `object_classname` et `update` sont remplis par le bundle.

### Une valeur fixe, un type

```php
#[ElasticSearch(name: 'article', fieldAttributes: [
  new ElasticSearchField(name: 'status', keyname: 'status', value: 'published'),
])]
```

`fieldAttributes` ajoute un champ sans propriété. Il demande un `keyname` différent pour chaque champ.

`mappingType` impose un [type Elasticsearch](https://www.elastic.co/docs/reference/elasticsearch/mapping-reference/field-data-types), utile pour trier ou filtrer :

```php
#[ElasticSearchField(name: 'category', mappingType: 'keyword')]
protected string $category = '';
```

> Le type d'un champ ne se change pas dans un index qui existe. Recréez l'index après l'avoir modifié.

### Tout préparer dans une méthode

Si l'entité a une méthode `getElasticSearchValues()`, ses valeurs sont ajoutées au document :

```php
public function getElasticSearchValues(): DataHydrate
{
  return DataHydrate::create($this)
    ->setTitle($this->name)
    ->setContent($this->searchContent())
    ->addExtraContent('author', $this->author);
}
```

Un champ déclaré aussi par un attribut prend la valeur de l'attribut.

## Entités traduites

Une [entité traduite](../../entity-translate-bundle/fr/README.md) donne **un document par langue**. Placez `#[ElasticSearch]` sur l'entité principale, et `#[ElasticSearchField]` sur les champs de l'une ou l'autre classe :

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

Chaque document a sa `language`. Les champs traduits sont lus dans cette langue, les autres sont répétés dans chaque document.

Retirer une langue ne supprime que son document.

## La commande

```bash
php bin/console austral:elastic-search --drop --create --hydrate
```

| Option | Effet |
|--------|-------|
| `--drop` | Supprime l'index |
| `--create` | Crée l'index s'il n'existe pas |
| `--hydrate` | Envoie toutes les entités cherchables |
| `--search="mot"` | Lance une recherche et l'affiche (en mode debug) |

Les options se combinent et s'exécutent dans cet ordre.

À relancer en entier :

- à l'installation, et après une mise à jour du bundle qui le demande ;
- quand les champs d'une entité changent ;
- après une panne d'Elasticsearch ou une modification faite directement en base.

> Créez toujours l'index avec `--create`. Si vous envoyez des entités sans lui, Elasticsearch crée un index sans les réglages d'Austral, et le filtre par langue ne marche pas.

> Avec `--drop`, la recherche est vide jusqu'à la fin de la commande.

## La mise à jour automatique

Quand `enabled` vaut `true`, chaque création, modification ou suppression faite avec Doctrine met l'index à jour aussitôt.

- **Une panne d'Elasticsearch n'empêche pas l'enregistrement** : l'entité est bien en base, mais l'index n'est plus à jour. Relancez la commande.
- La requête part pendant l'enregistrement, qui attend donc la réponse du serveur.
- Une requête `UPDATE` ou `DELETE` écrite en SQL ou en DQL n'est pas vue.

Pour indexer à la main :

```php
$elasticSearch->createOrUpdateObject($article);
$elasticSearch->deleteObject($article);
```

> `hydrate()` vide la mémoire de Doctrine : les entités chargées avant ne peuvent plus être enregistrées. Relisez-les en base après l'appel, ou lancez plutôt la commande.

## Les événements

### N'indexer qu'une partie des entités

`EVENT_OBJECTS` arrive avant chaque envoi, par la commande comme à l'enregistrement. Retirez ce qui ne doit pas être cherchable :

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

> Un article déjà dans l'index y reste quand il est dépublié : l'écarter ici ne le supprime pas. Appelez `deleteObject()` à ce moment-là, ou filtrez aussi à la recherche.

### Compléter un document

`EVENT_HYDRATE` donne le document juste avant l'envoi :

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

### Changer les réglages de l'index

`ElasticSearchEvent::EVENT_CREATE_INDEX` donne les réglages envoyés par `--create`, avec `getElasticSearchParameters()` et `setElasticSearchParameters()`.

### Tous les événements

| Constante | Classe | Moment |
|-----------|--------|--------|
| `EVENT_CREATE_INDEX` | `ElasticSearchEvent` | Création de l'index |
| `EVENT_QUERY_BUILDER` | `ElasticSearchSelectObjectsEvent` | Requête Doctrine de `--hydrate`, une fois pour compter puis une fois par page |
| `EVENT_OBJECTS` | `ElasticSearchSelectObjectsEvent` | Entités choisies, avant l'envoi |
| `EVENT_HYDRATE` | `ElasticSearchHydrateObjectEvent` | Document prêt |
| `EVENT_FILTER` | `ElasticSearchEvent` | [Avant une recherche](rechercher.md#modifier-toutes-les-recherches) |

## Avec seo-bundle

Quand seo-bundle est installé, une entité qui a des adresses donne **un document par adresse** (domaine et langue), et non un par langue. Seules les adresses publiées et publiques sont envoyées, avec leur titre, leur description et leur chemin dans `ref_url`.
