# seo-bundle

`austral/seo-bundle` donne une adresse à vos entités et s'occupe de leur référencement.

Il crée les adresses à l'enregistrement, redirige les anciennes, écrit les balises du `<head>`, le sitemap et `robots.txt`, et protège des pages par mot de passe.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, première page |
| [Les adresses](adresses.md) | Tous | Chemin, page parente, langues, statut de publication |
| [Pages, liens et redirections](pages-et-liens.md) | Tous | Trouver la page d'une adresse, écrire un lien, rediriger |
| [Les balises du head](balises.md) | Tous | Titre, description, robots, réseaux sociaux |
| [Sitemap, robots.txt et recherche](sitemap-et-robots.md) | Tous, mise en production | Ce que voient les moteurs de recherche et les IA |
| [Pages protégées](protection.md) | Tous | Mots de passe, rôle, fichiers privés |
| [Les données structurées](donnees-structurees.md) | Tous | JSON-LD, variables, listes |
| [Le JSON-LD en PHP](json-ld-en-php.md) | Auteurs de bundles et de thèmes | Fournisseurs, types, variables |
| [Dans l'administration](administration.md) | Utilisateurs de l'administration | Modules, formulaires, droits |
| [Référence](reference.md) | Tous | Configuration, services, événements, routes |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3
- Des entités qui étendent `Entity` d'[entity-bundle](../../entity-bundle/fr/README.md)

Les autres bundles Austral nécessaires sont installés avec lui.

## Installation

```bash
composer require austral/seo-bundle
```

Avec les recettes Austral, Symfony Flex crée la configuration, les routes et les entités du bundle dans `src/Entity/Austral/SeoBundle/`.

Sans Flex :

1. Déclarez les bundles :

   ```php
   // config/bundles.php
   return [
       // ...
       Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
       Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
       Austral\EntityFileBundle\AustralEntityFileBundle::class => ['all' => true],
       Austral\EntityTranslateBundle\AustralEntityTranslateBundle::class => ['all' => true],
       Austral\HttpBundle\AustralHttpBundle::class => ['all' => true],
       Austral\CacheBundle\AustralCacheBundle::class => ['all' => true],
       Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
       Austral\SeoBundle\AustralSeoBundle::class => ['all' => true],
   ];
   ```

2. Copiez les sept fichiers de `vendor/austral/seo-bundle/src/Skeleton/Entity/` dans `src/Entity/Austral/SeoBundle/`, et remplacez `##php##` par `<?php`.

3. Importez les routes, sans préfixe :

   ```yaml
   # config/routes/austral_seo.yaml
   austral_seo:
       resource: '@AustralSeoBundle/config/routes.yaml'
   ```

Dans les deux cas, créez ensuite les tables :

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

Supprimez aussi `public/robots.txt` et `public/sitemap.xml` : le serveur les enverrait à la place de ceux du bundle.

## Première page

Une recette avec sa page, à l'adresse `/tarte-aux-pommes`.

### 1. L'entité

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use Austral\EntityBundle\Entity\Entity;
use Austral\SeoBundle\Attribute\UrlParameterObject;
use Austral\SeoBundle\Entity\Interfaces\UrlParameterAwareInterface;
use Austral\SeoBundle\Entity\Traits\UrlParameterTrait;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * @extends Entity<object>
 */
#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle')]
#[ORM\Table(name: 'app_recipe')]
#[ORM\Entity]
class Recipe extends Entity implements UrlParameterAwareInterface
{
  use UrlParameterTrait;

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

`#[UrlParameterObject]` suffit pour avoir une adresse. L'interface et le trait ajoutent `recipe.urlParameter` dans les templates.

### 2. Les routes du site

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    routes:
        page: app_page
        homepage: app_homepage
```

> Sans ce réglage, le bundle cherche les routes de website-bundle. Avec website-bundle, passez directement à l'étape 5 : il s'occupe des routes, du contrôleur et du template.

### 3. Trouver la page demandée

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\SeoBundle\Entity\Interfaces\RedirectionInterface;
use Austral\SeoBundle\Routing\UrlGenerator;
use Austral\SeoBundle\Routing\UrlResolver;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST)]
final class PageListener
{
  private const array ROUTES = ['app_homepage', 'app_page'];

  public function __construct(
    private readonly UrlResolver $urlResolver,
    private readonly UrlGenerator $urlGenerator,
  ) {
  }

  public function __invoke(RequestEvent $event): void
  {
    $request = $event->getRequest();
    if (!$event->isMainRequest() || !\in_array($request->attributes->get('_route'), self::ROUTES, true))
    {
      return;
    }
    $resolved = $this->urlResolver->resolve((string) $request->attributes->get('slug', ''));
    if ($resolved instanceof RedirectionInterface)
    {
      $event->setResponse($this->redirect($resolved));

      return;
    }
    $page = $resolved?->isPublished() ? $this->urlResolver->resolveObject($resolved) : null;
    if (null === $page)
    {
      throw new NotFoundHttpException('Page introuvable.');
    }
    $this->urlResolver->setRequestUrlParameter($request, $resolved);
    $request->attributes->set('page', $page);
  }

  private function redirect(RedirectionInterface $redirection): RedirectResponse
  {
    if (RedirectionInterface::STATUS_CODE_GONE === $redirection->getStatusCode())
    {
      throw new GoneHttpException('Page supprimée.');
    }
    $destination = $redirection->getUrlDestination();
    if (null === $destination)
    {
      throw new NotFoundHttpException('Page introuvable.');
    }
    $urlParameter = $redirection->getUrlParameter();
    $url = match (true)
    {
      $redirection->isExternal() => $destination,
      null !== $urlParameter => $this->urlGenerator->path($urlParameter) ?? '/',
      default => '/'.$destination,
    };

    return new RedirectResponse($url, $redirection->getStatusCode());
  }
}
```

> Vérifiez toujours `isPublished()` : `resolve()` renvoie aussi les brouillons.

Pourquoi un écouteur, et pas le contrôleur : le bundle vérifie la protection **avant** le contrôleur. Voir [Pages, liens et redirections](pages-et-liens.md#la-page-dune-adresse).

### 4. Le contrôleur et le template

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageController extends AbstractController
{
  #[Route('/', name: 'app_homepage', methods: ['GET'])]
  #[Route('/{slug}', name: 'app_page', requirements: ['slug' => '[^_].*'], methods: ['GET'], priority: -100)]
  public function __invoke(object $page): Response
  {
    return $this->render('page/show.html.twig', ['page' => $page]);
  }
}
```

- `slug` accepte les `/` : une adresse peut avoir plusieurs niveaux.
- `priority: -100` laisse passer vos autres routes d'abord.

```twig
{# templates/page/show.html.twig #}
<!DOCTYPE html>
<html lang="{{ app.request.locale }}">
  <head>
    <meta charset="UTF-8">
    <twig:Austral:SeoHead />
  </head>
  <body>
    <h1>{{ page.title }}</h1>
  </body>
</html>
```

`<twig:Austral:SeoHead />` écrit le titre et toutes les balises SEO.

### 5. Les recettes déjà en base

Une nouvelle recette reçoit son adresse quand elle est enregistrée. Pour celles qui existent déjà :

```bash
php bin/console austral:seo:generate
```

Un lien s'écrit ensuite avec l'entité, sans nom de route :

```twig
<a href="{{ austral_path(recipe) }}">{{ recipe.title }}</a>
```

## Dans l'administration

Avec admin-bundle, le formulaire de chaque entité reçoit ses réglages SEO, et un menu **Seo** apparaît : adresses, redirections, mots de passe et données structurées. Il n'y a rien à écrire. Voir [Dans l'administration](administration.md).

## Avant la mise en production

- [ ] `AUSTRAL_HTTP_ENV=prod` en production, et autre chose ailleurs : sinon [les moteurs sont bloqués, ou indexent votre préproduction](sitemap-et-robots.md#robotstxt).
- [ ] `framework.trusted_hosts` rempli : le sitemap et les adresses complètes utilisent l'hôte de la requête.
- [ ] `framework.trusted_proxies` rempli derrière un proxy : sans lui, tous les visiteurs partagent la même limite de [tentatives de mot de passe](protection.md#les-tentatives).

## Place dans Austral

```
entity-bundle, entity-file-bundle, entity-translate-bundle, http-bundle, cache-bundle  ←  seo-bundle  ←  website-bundle
```

admin-bundle, domain-bundle et elastic-search-bundle sont facultatifs. domain-bundle ajoute les sites à plusieurs domaines.
