# Les entités par domaine

[Sommaire](README.md)

## Choisir le rattachement

L'attribut `#[DomainFilter]` dit à quels domaines une entité appartient :

| Besoin | Attribut | Stockage |
|--------|----------|----------|
| Un seul domaine | `#[DomainFilter(autoDomainId: true)]` | `domainId` |
| Un seul domaine, ou tous | `#[DomainFilter(autoDomainId: true, forAllDomainEnabled: true)]` | `domainId` |
| Plusieurs domaines au choix | `#[DomainFilter]` | `domainIds` |
| Toujours tous | `#[DomainFilter(forAllDomainEnabled: true)]`, ou aucun attribut | |

> **L'attribut ne filtre pas vos requêtes.** Il sert à l'administration, au rattachement automatique et à seo-bundle. Sur le site, `findAll()` donne les entités de tous les domaines : [filtrez vous-même](#filtrer-vos-requêtes).

## Une entité d'un seul domaine

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RecipeRepository;
use Austral\Contracts\Domain\FilterByDomainInterface;
use Austral\DomainBundle\Attribute\DomainFilter;
use Austral\DomainBundle\Entity\Traits\FilterByDomainTrait;
use Austral\EntityBundle\Entity\Entity;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * @extends Entity<object>
 */
#[DomainFilter(autoDomainId: true, forAllDomainEnabled: true)]
#[ORM\Table(name: 'app_recipe')]
#[ORM\Entity(repositoryClass: RecipeRepository::class)]
class Recipe extends Entity implements FilterByDomainInterface
{
  use FilterByDomainTrait;

  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  #[ORM\Column(name: 'title', type: 'string', length: 255)]
  protected string $title = '';

  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  public function __toString(): string
  {
    return $this->title;
  }

  public function getTitle(): string
  {
    return $this->title;
  }

  public function setTitle(string $title): self
  {
    $this->title = $title;

    return $this;
  }
}
```

Le trait ajoute la colonne `domain_id`. Créez ensuite la migration. maker-bundle peut aussi écrire tout cela.

Sans les méthodes `getDomainId()` et `setDomainId()`, une exception signale l'oubli.

### Valeurs de `domainId`

| Valeur | L'entité appartient |
|--------|---------------------|
| Identifiant d'un domaine | À ce domaine |
| `for-all-domains` | À tous les domaines |
| `master` | Au site principal |
| `null` | Au site principal |

`master` vient des entités créées avant le premier domaine. Les constantes sont dans `DomainsManagement` : `DOMAIN_ID_FOR_ALL_DOMAINS` et `DOMAIN_ID_MASTER`.

## Le rattachement automatique

Une entité `autoDomainId` enregistrée sans domaine reçoit le **domaine de filtre** au moment du `flush()`. Ses enfants le reçoivent aussi, s'ils ont le même attribut et sont donnés par `getChildren()` ou `getChildrenEntities()`.

| Où | Domaine de filtre |
|----|-------------------|
| Liste d'un domaine dans l'administration | Ce domaine |
| Partout ailleurs | Le site principal |

> **Le domaine visité n'est pas utilisé.** Une recette envoyée par un visiteur de `www.cucina.it` est rattachée au site principal si vous ne précisez rien.

Indiquez le domaine vous-même :

```php
$recipe->setDomainId($site->getId());
```

ou pour tout ce qui est enregistré dans une fonction :

```php
$this->domainsManagement->withFilterDomainId($site->getId(), function (): void {
  $this->entityManager->flush();
});
```

Pour désactiver ce rattachement sur une entité : `autoAttachement: false`.

## Filtrer vos requêtes

Il faut penser au domaine de langue, à son site, aux entités de tous les domaines et à celles du site principal. Un service rassemble ces règles :

```php
<?php

declare(strict_types=1);

namespace App\Domain;

use Austral\DomainBundle\Services\DomainsManagement;

final class SiteDomains
{
  public function __construct(private readonly DomainsManagement $domainsManagement)
  {
  }

  /**
   * @return list<string>
   */
  public function ids(): array
  {
    $ids = [DomainsManagement::DOMAIN_ID_FOR_ALL_DOMAINS];
    $site = $this->domainsManagement->getCurrentDomain();
    if (true === $site?->getIsTranslate())
    {
      $ids[] = $site->getId();
      $site = $site->getMaster();
    }
    if (null !== $site)
    {
      $ids[] = $site->getId();
      if ($site->getId() === $this->domainsManagement->getDomainMaster()?->getId())
      {
        $ids[] = DomainsManagement::DOMAIN_ID_MASTER;
      }
    }

    return array_values(array_unique($ids));
  }
}
```

Le repository l'applique :

```php
<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Recipe;
use Austral\DomainBundle\Services\DomainsManagement;
use Austral\EntityBundle\Repository\EntityRepository;

/**
 * @extends EntityRepository<Recipe>
 */
class RecipeRepository extends EntityRepository
{
  /**
   * @param list<string> $domainIds
   *
   * @return list<Recipe>
   */
  public function selectByDomains(array $domainIds): array
  {
    $queryBuilder = $this->createQueryBuilder('root')
      ->where('root.domainId IN (:domainIds)')
      ->setParameter('domainIds', $domainIds)
      ->orderBy('root.title', 'ASC');
    if (\in_array(DomainsManagement::DOMAIN_ID_MASTER, $domainIds, true))
    {
      $queryBuilder->orWhere('root.domainId IS NULL');
    }

    return $queryBuilder->getQuery()->getResult();
  }
}
```

```php
#[Route('/recettes', name: 'app_recipe_list', methods: ['GET'])]
public function __invoke(EntityManagerInterface $entityManager, SiteDomains $siteDomains): Response
{
  return $this->render('recipe/list.html.twig', [
    'recipes' => $entityManager->getRepository(Recipe::class)->selectByDomains($siteDomains->ids()),
  ]);
}
```

> Filtrez aussi la page d'**une** recette. Sinon, une recette de `www.cucina.it` s'ouvre sur `www.recettes.fr` avec son identifiant. Une adresse inconnue ne donne ici que les recettes de tous les domaines.

## Une entité de plusieurs domaines

L'entité garde elle-même la liste des identifiants :

```php
#[DomainFilter]
#[ORM\Entity]
class Advert extends Entity
{
  // $id, constructeur…

  /**
   * @var list<string>
   */
  #[ORM\Column(name: 'domain_ids', type: 'json')]
  protected array $domainIds = [];

  /**
   * @return list<string>
   */
  public function getDomainIds(): array
  {
    return $this->domainIds;
  }

  /**
   * @param list<string> $domainIds
   */
  public function setDomainIds(array $domainIds): self
  {
    $this->domainIds = $domainIds;

    return $this;
  }
}
```

- Les deux méthodes sont obligatoires.
- Nommez la propriété `domainIds` : la page [Éléments à rattacher](elements-a-rattacher.md) ne lit que celle-ci.
- Il n'y a ni rattachement automatique, ni liste par domaine dans l'administration. Ajoutez le champ à votre formulaire.

## Rattacher les entités existantes

```bash
php bin/console austral:domain:migrate
```

La commande donne le site principal à toutes les entités `autoDomainId` sans domaine.

> **`--force` change toutes les entités**, y compris celles des autres sites et celles de tous les domaines, sans retour possible. La commande affiche combien d'entités perdent leur domaine, puis demande une confirmation. Avec `--no-interaction`, elle ne demande rien.
