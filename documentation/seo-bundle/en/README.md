# seo-bundle

`austral/seo-bundle` gives an address to your entities and takes care of their SEO.

It creates the addresses when an entity is saved, redirects the old ones, writes the tags of the `<head>`, the sitemap and `robots.txt`, and protects pages with a password.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first page |
| [Addresses](adresses.md) | Everyone | Path, parent page, languages, publication status |
| [Pages, links and redirections](pages-et-liens.md) | Everyone | Find the page of an address, write a link, redirect |
| [Head tags](balises.md) | Everyone | Title, description, robots, social networks |
| [Sitemap, robots.txt and search](sitemap-et-robots.md) | Everyone, production | What search engines and AIs see |
| [Protected pages](protection.md) | Everyone | Passwords, role, private files |
| [Structured data](donnees-structurees.md) | Everyone | JSON-LD, variables, lists |
| [JSON-LD in PHP](json-ld-en-php.md) | Authors of bundles and themes | Providers, types, variables |
| [In the back office](administration.md) | Users of the back office | Modules, forms, rights |
| [Reference](reference.md) | Everyone | Configuration, services, events, routes |

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- Doctrine ORM 3
- Entities that extend `Entity` of [entity-bundle](../../entity-bundle/en/README.md)

The other Austral bundles it needs are installed with it.

## Installation

```bash
composer require austral/seo-bundle
```

With the Austral recipes, Symfony Flex creates the configuration, the routes and the entities of the bundle in `src/Entity/Austral/SeoBundle/`.

Without Flex:

1. Declare the bundles:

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

2. Copy the seven files of `vendor/austral/seo-bundle/src/Skeleton/Entity/` to `src/Entity/Austral/SeoBundle/`, and replace `##php##` with `<?php`.

3. Import the routes, without a prefix:

   ```yaml
   # config/routes/austral_seo.yaml
   austral_seo:
       resource: '@AustralSeoBundle/config/routes.yaml'
   ```

In both cases, then create the tables:

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

Also delete `public/robots.txt` and `public/sitemap.xml`: the server would send them instead of those of the bundle.

## First page

A recipe with its page, at the address `/apple-pie`.

### 1. The entity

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

`#[UrlParameterObject]` is enough to have an address. The interface and the trait add `recipe.urlParameter` in the templates.

### 2. The routes of the site

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    routes:
        page: app_page
        homepage: app_homepage
```

> Without this setting, the bundle looks for the routes of website-bundle. With website-bundle, go directly to step 5: it takes care of the routes, the controller and the template.

### 3. Find the requested page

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
      throw new GoneHttpException('Page deleted.');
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

> Always check `isPublished()`: `resolve()` also returns the drafts.

Why a listener, and not the controller: the bundle checks the protection **before** the controller. See [Pages, links and redirections](pages-et-liens.md#the-page-of-an-address).

### 4. The controller and the template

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

- `slug` accepts `/`: an address can have several levels.
- `priority: -100` lets your other routes go first.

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

`<twig:Austral:SeoHead />` writes the title and all the SEO tags.

### 5. The recipes already in the database

A new recipe receives its address when it is saved. For those that already exist:

```bash
php bin/console austral:seo:generate
```

A link is then written with the entity, without the name of a route:

```twig
<a href="{{ austral_path(recipe) }}">{{ recipe.title }}</a>
```

## In the back office

With admin-bundle, the form of each entity receives its SEO settings, and a **Seo** menu appears: addresses, redirections, passwords and structured data. There is nothing to write. See [In the back office](administration.md).

## Before going live

- [ ] `AUSTRAL_HTTP_ENV=prod` in production, and something else elsewhere: otherwise [search engines are blocked, or index your staging site](sitemap-et-robots.md#robotstxt).
- [ ] `framework.trusted_hosts` filled in: the sitemap and the complete addresses use the host of the request.
- [ ] `framework.trusted_proxies` filled in behind a proxy: without it, all the visitors share the same limit of [password attempts](protection.md#the-attempts).

## Place in Austral

```
entity-bundle, entity-file-bundle, entity-translate-bundle, http-bundle, cache-bundle  ←  seo-bundle  ←  website-bundle
```

admin-bundle, domain-bundle and elastic-search-bundle are optional. domain-bundle adds the sites with several domains.
