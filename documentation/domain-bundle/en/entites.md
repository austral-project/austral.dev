# Entities by domain

[Contents](README.md)

## Choose how it is attached

The `#[DomainFilter]` attribute says which domains an entity belongs to:

| Need | Attribute | Storage |
|--------|----------|----------|
| A single domain | `#[DomainFilter(autoDomainId: true)]` | `domainId` |
| A single domain, or all of them | `#[DomainFilter(autoDomainId: true, forAllDomainEnabled: true)]` | `domainId` |
| Several domains to choose | `#[DomainFilter]` | `domainIds` |
| Always all of them | `#[DomainFilter(forAllDomainEnabled: true)]`, or no attribute | |

> **The attribute does not filter your queries.** It is used by the back office, the automatic attachment and seo-bundle. On the site, `findAll()` gives the entities of all the domains: [filter them yourself](#filter-your-queries).

## An entity of a single domain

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

The trait adds the `domain_id` column. Then create the migration. maker-bundle can also write all this.

Without the methods `getDomainId()` and `setDomainId()`, an exception reports the omission.

### Values of `domainId`

| Value | The entity belongs |
|--------|---------------------|
| Identifier of a domain | To this domain |
| `for-all-domains` | To all the domains |
| `master` | To the main site |
| `null` | To the main site |

`master` comes from the entities created before the first domain. The constants are in `DomainsManagement`: `DOMAIN_ID_FOR_ALL_DOMAINS` and `DOMAIN_ID_MASTER`.

## The automatic attachment

An `autoDomainId` entity saved without a domain receives the **filter domain** at the `flush()`. Its children receive it too, if they have the same attribute and are given by `getChildren()` or `getChildrenEntities()`.

| Where | Filter domain |
|----|-------------------|
| List of a domain in the back office | This domain |
| Everywhere else | The main site |

> **The visited domain is not used.** A recipe sent by a visitor of `www.cucina.it` is attached to the main site if you do not say otherwise.

Give the domain yourself:

```php
$recipe->setDomainId($site->getId());
```

or for everything that is saved in a function:

```php
$this->domainsManagement->withFilterDomainId($site->getId(), function (): void {
  $this->entityManager->flush();
});
```

To disable this attachment on an entity: `autoAttachement: false`.

## Filter your queries

You have to think of the language domain, of its site, of the entities of all the domains and of those of the main site. A service gathers these rules:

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

The repository applies it:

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
#[Route('/recipes', name: 'app_recipe_list', methods: ['GET'])]
public function __invoke(EntityManagerInterface $entityManager, SiteDomains $siteDomains): Response
{
  return $this->render('recipe/list.html.twig', [
    'recipes' => $entityManager->getRepository(Recipe::class)->selectByDomains($siteDomains->ids()),
  ]);
}
```

> Also filter the page of **one** recipe. Otherwise, a recipe of `www.cucina.it` opens on `www.recettes.fr` with its identifier. Here, an unknown address only gives the recipes of all the domains.

## An entity of several domains

The entity keeps the list of the identifiers itself:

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

- Both methods are required.
- Name the property `domainIds`: the page [Unattached elements](elements-a-rattacher.md) only reads this one.
- There is neither an automatic attachment, nor one list per domain in the back office. Add the field to your form.

## Attach the existing entities

```bash
php bin/console austral:domain:migrate
```

The command gives the main site to all the `autoDomainId` entities without a domain.

> **`--force` changes all the entities**, including those of the other sites and those of all the domains, with no way back. The command shows how many entities lose their domain, then asks for a confirmation. With `--no-interaction`, it asks nothing.
