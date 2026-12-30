# elastic-search-bundle

`austral/elastic-search-bundle` ajoute un moteur de recherche à un site Austral, avec [Elasticsearch](https://www.elastic.co/fr/elasticsearch).

Vous indiquez quelles entités sont cherchables et quels champs envoyer. L'index suit ensuite tout seul chaque enregistrement.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier exemple |
| [Indexer](indexer.md) | Tous | Choisir les champs, traductions, commande, événements |
| [Rechercher](rechercher.md) | Tous | Page de recherche, langue, pagination, filtres |
| [Référence](reference.md) | Tous | Configuration, attributs, services, champs d'un résultat |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- un serveur Elasticsearch 8 ou 9
- [entity-bundle](../../entity-bundle/fr/README.md) installé

## Installation

```bash
composer require austral/elastic-search-bundle
```

Le client PHP installé doit avoir la **même version majeure que votre serveur**. Pour un serveur Elasticsearch 8 :

```bash
composer require elasticsearch/elasticsearch:^8.19
```

Avec les recettes Austral, Symfony Flex déclare le bundle et crée la configuration. Sinon, ajoutez-le dans `config/bundles.php` :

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
    index_name: mon-site
    hosts:
        - '%env(ELASTICSEARCH_URL)%'
```

```bash
# .env
ELASTICSEARCH_URL=http://localhost:9200
```

- **`enabled` vaut `false` par défaut**, aussi dans la recette : rien n'est envoyé tant que vous ne l'activez pas.
- Donnez un `index_name` **différent à chaque site et à chaque environnement** qui partage un même serveur.
- Un serveur protégé par mot de passe s'écrit `https://utilisateur:motdepasse@serveur:9200`, dans `.env.local`.

## Premier exemple

### 1. Rendre une entité cherchable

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

  // ... getters et setters
}
```

### 2. Créer l'index

```bash
php bin/console austral:elastic-search --create --hydrate
```

### 3. Chercher

```php
$results = $elasticSearch->searchByQuery('plage');

$results->getNbResults();                       // 1
$results->getSearchObjects()[0]->getTitle();    // Été à la plage
```

C'est tout : un article créé, modifié ou supprimé par la suite est mis à jour dans l'index.

## Place dans Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  elastic-search-bundle  ←  seo-bundle (facultatif)
```

Avec seo-bundle, une entité qui a des adresses est enregistrée une fois par adresse publique. Voir [Avec seo-bundle](indexer.md#avec-seo-bundle).
