# domain-bundle

`austral/domain-bundle` permet à une même application de servir plusieurs domaines : plusieurs sites, un domaine par langue, une adresse de préproduction.

Il fait quatre choses :

- il enregistre les domaines en base ;
- il trouve le domaine de chaque requête ;
- il rattache vos entités à un domaine ;
- avec admin-bundle, il ajoute la gestion des domaines et une liste par domaine.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier domaine |
| [Les domaines](domaines.md) | Tous | Sites, préproduction, langues, redirections, création |
| [Le domaine de la requête](domaine-courant.md) | Développeurs | Lire le domaine en PHP et en Twig, langue, redirections, adresses |
| [Les entités par domaine](entites.md) | Développeurs | Rattacher une entité à un domaine, filtrer les requêtes |
| [L'administration](administration.md) | Tous | Fiche d'un domaine, listes par domaine, rôles |
| [Les éléments à rattacher](elements-a-rattacher.md) | Tous, puis auteurs de bundles | Après la suppression d'un domaine, événements |
| [Les adresses et le SEO](seo.md) | Tous | Une adresse par site et par langue, avec seo-bundle |
| [Référence](reference.md) | Tous | Configuration, services, méthodes, erreurs fréquentes |

**Votre projet n'a qu'un domaine ?** Rien n'est obligatoire. Sans domaine en base, l'adresse visitée sert de domaine principal.

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4, Doctrine ORM 3
- http-bundle, cache-bundle, entity-bundle et entity-file-bundle, installés avec le bundle

L'extension PHP `intl` n'est pas obligatoire : le bundle installe son remplaçant, `symfony/polyfill-intl-messageformatter`.

## Installation

```bash
composer require austral/domain-bundle
```

Avec les recettes Austral, Symfony Flex déclare le bundle, crée `config/packages/austral_domain.yaml` et l'entité `src/Entity/Austral/DomainBundle/Domain.php`.

Sans Flex, déclarez les bundles dans `config/bundles.php` :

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

Puis créez l'entité :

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

Si elle porte un autre nom, indiquez-le dans le paramètre [`austral.entity.domain.class`](reference.md#configuration).

Dans tous les cas, créez la table :

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

## Premier domaine

### 1. L'enregistrer

Dans l'administration, ouvrez `/austral-admin/domain` et ajoutez un domaine **activé** et **principal**.

Sans l'administration, une commande suffit :

```php
<?php

declare(strict_types=1);

namespace App\Command;

use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:domains:create', description: 'Crée les domaines du site')]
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
    $preprod->setName('Préproduction')
      ->setKeyname('france-preprod')
      ->setDomain('preprod.recettes.fr')
      ->setDomainEnv('preprod')
      ->setIsVirtual(true)
      ->setMaster($site)
      ->setIsEnabled(true);
    $this->domains->update($preprod);
    $io->success('Domaines créés.');

    return Command::SUCCESS;
  }
}
```

Cette commande crée un site et son adresse de préproduction. Les autres sortes de domaines sont dans [Les domaines](domaines.md).

### 2. Le lire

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
<h1>{{ domain ? domain.name : 'Recettes' }}</h1>
```

Sur `www.recettes.fr` et sur `preprod.recettes.fr`, le titre est « Recettes de France ». Une adresse inconnue n'a pas de domaine : `getCurrentDomain()` donne `null`.

### 3. Rattacher les entités existantes

Si votre base contient déjà des [entités filtrées par domaine](entites.md) :

```bash
php bin/console austral:domain:migrate
```

Celles qui n'ont pas de domaine vont au site principal.

## Dans l'administration

Le bundle ajoute le module « Domaines ». Les entités filtrées par domaine ont une liste par domaine : `/austral-admin/recipes/france`. Voir [L'administration](administration.md).

## Place dans Austral

```
http-bundle, cache-bundle, entity-file-bundle  ←  domain-bundle  ←  website-bundle
```

admin-bundle et seo-bundle sont facultatifs : domain-bundle s'y branche quand ils sont installés.
