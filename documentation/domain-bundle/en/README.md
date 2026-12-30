# domain-bundle

`austral/domain-bundle` lets a single application serve several domains: several sites, one domain per language, a staging address.

It does four things:

- it saves the domains in the database;
- it finds the domain of each request;
- it attaches your entities to a domain;
- with admin-bundle, it adds the management of the domains and one list per domain.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first domain |
| [Domains](domaines.md) | Everyone | Sites, staging, languages, redirections, creation |
| [The domain of the request](domaine-courant.md) | Developers | Read the domain in PHP and in Twig, language, redirections, addresses |
| [Entities by domain](entites.md) | Developers | Attach an entity to a domain, filter the queries |
| [The back office](administration.md) | Everyone | Record of a domain, lists by domain, roles |
| [Unattached elements](elements-a-rattacher.md) | Everyone, then authors of bundles | After the deletion of a domain, events |
| [Addresses and SEO](seo.md) | Everyone | One address per site and per language, with seo-bundle |
| [Reference](reference.md) | Everyone | Configuration, services, methods, common errors |

**Does your project have a single domain?** Nothing is required. Without a domain in the database, the visited address is used as the main domain.

## Requirements

- PHP 8.4 or later
- Symfony 7.4, Doctrine ORM 3
- http-bundle, cache-bundle, entity-bundle and entity-file-bundle, installed with the bundle

The PHP extension `intl` is not required: the bundle installs its replacement, `symfony/polyfill-intl-messageformatter`.

## Installation

```bash
composer require austral/domain-bundle
```

With the Austral recipes, Symfony Flex declares the bundle, creates `config/packages/austral_domain.yaml` and the entity `src/Entity/Austral/DomainBundle/Domain.php`.

Without Flex, declare the bundles in `config/bundles.php`:

```php
return [
    // ...
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
    Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
    Austral\EntityFileBundle\AustralEntityFileBundle::class => ['all' => true],
    Austral\HttpBundle\AustralHttpBundle::class => ['all' => true],
    Austral\CacheBundle\AustralCacheBundle::class => ['all' => true],
    Austral\DomainBundle\AustralDomainBundle::class => ['all' => true],
];
```

Then create the entity:

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\DomainBundle;

use Austral\DomainBundle\Entity\Domain as BaseDomain;
use Austral\DomainBundle\Repository\DomainRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @extends BaseDomain<object>
 */
#[ORM\Table(name: 'austral_http_domain')]
#[ORM\Entity(repositoryClass: DomainRepository::class)]
class Domain extends BaseDomain
{
}
```

If it has another name, give it in the parameter [`austral.entity.domain.class`](reference.md#configuration).

In every case, create the table:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## First domain

### 1. Save it

In the back office, open `/austral-admin/domain` and add a domain that is **enabled** and **master**.

Without the back office, a command is enough:

```php
<?php

declare(strict_types=1);

namespace App\Command;

use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:domains:create', description: 'Creates the domains of the site')]
final class CreateDomainsCommand
{
  /**
   * @param DomainEntityManager<object> $domains
   */
  public function __construct(private readonly DomainEntityManager $domains)
  {
  }

  public function __invoke(SymfonyStyle $io): int
  {
    $site = $this->domains->create();
    $site->setName('Recettes de France')
      ->setKeyname('france')
      ->setDomain('www.recettes.fr')
      ->setIsMaster(true)
      ->setIsEnabled(true);
    $this->domains->update($site);

    $preprod = $this->domains->create();
    $preprod->setName('Staging')
      ->setKeyname('france-preprod')
      ->setDomain('preprod.recettes.fr')
      ->setDomainEnv('preprod')
      ->setIsVirtual(true)
      ->setMaster($site)
      ->setIsEnabled(true);
    $this->domains->update($preprod);
    $io->success('Domains created.');

    return Command::SUCCESS;
  }
}
```

This command creates a site and its staging address. The other kinds of domains are in [Domains](domaines.md).

### 2. Read it

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Austral\DomainBundle\Services\DomainsManagement;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
  #[Route('/', name: 'app_home', methods: ['GET'])]
  public function __invoke(DomainsManagement $domainsManagement): Response
  {
    return $this->render('home.html.twig', ['domain' => $domainsManagement->getCurrentDomain()]);
  }
}
```

```twig
{# templates/home.html.twig #}
<h1>{{ domain ? domain.name : 'Recipes' }}</h1>
```

On `www.recettes.fr` and on `preprod.recettes.fr`, the title is "Recettes de France". An unknown address has no domain: `getCurrentDomain()` gives `null`.

### 3. Attach the existing entities

If your database already contains [entities filtered by domain](entites.md):

```bash
php bin/console austral:domain:migrate
```

Those without a domain go to the main site.

## In the back office

The bundle adds the "Domains" module. The entities filtered by domain have one list per domain: `/austral-admin/recipes/france`. See [The back office](administration.md).

## Place in Austral

```
http-bundle, cache-bundle, entity-file-bundle  ←  domain-bundle  ←  website-bundle
```

admin-bundle and seo-bundle are optional: domain-bundle connects to them when they are installed.
