# Addresses

[Contents](README.md)

An **address** is a `UrlParameter` object, saved next to your entity. It carries the path, the status, the access and the SEO settings.

An entity has one address per **context**: a domain and a language. On a simple site, there is a single context, therefore a single address.

## Choose the path

```php
#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle')]
class Recipe extends Entity implements UrlParameterAwareInterface
```

| Option | Default | Role |
|--------|------------|------|
| `methodGenerateLastPath` | `__toString()` | Method that gives the last segment |
| `methodUrlName` | `__toString()` | Method that gives the name of the address, used as the page title |
| `keyForObjectLink` | Short name of the class | Key of the class in the internal links |
| `route` | `austral_seo.routes.page` | Route of the pages of this entity |

- The text is turned into a segment: `Apple pie` gives `apple-pie`.
- A path already taken receives a number: `apple-pie-2`.
- The segment is calculated **once**. Changing the title afterwards changes the name of the address, not its path: the links already received remain valid.

> A badly written method in the attribute does not give an error: `__toString()` replaces it.

> The complete path is limited to 255 characters.

### Change the path

In the back office, change the "Page URL" field. In PHP, change the last segment, never `setPath()`:

```php
$urlParameter->setPathLast("Nora's pie");   // nora-s-pie
$entityManager->flush();
```

The old path is [redirected](pages-et-liens.md#the-redirections). An empty segment keeps the old one.

### The homepage

The homepage is the address whose path is empty. The method of the segment then returns an empty string:

```php
public function getPathSource(): string
{
  return $this->isHomepage ? '' : $this->title;
}
```

> A single entity can have an empty path per context. The next one receives `-2`. So check that your titles are not empty.

## A page under another

To get `/desserts/apple-pie`, the entity gives its parent page:

```php
use Austral\SeoBundle\Entity\Interfaces\TreePageInterface;

#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle')]
class Recipe extends Entity implements UrlParameterAwareInterface, TreePageInterface
{
  // ...

  public function getTreePageParent(?string $domainId = null): ?TreePageInterface
  {
    return $this->category;
  }
}
```

The category also has `#[UrlParameterObject]`, and implements `TreePageInterface`.

| Action | Effect |
|--------|-------|
| The path of the category changes | The paths of its recipes change too |
| The recipe changes category | Its path changes |
| The category is deleted | The paths of the recipes do not move before they are next saved |
| The category becomes a draft | The recipes remain visible |

Each change of path creates a redirection.

If the parent is given by another bundle, listen to [`TreePageParentEvent`](reference.md#events).

## The status

`Austral\Contracts\Enum\PublicationStatus` has three values:

| Status | In the back office |
|--------|-----------------------|
| `Published` | Published |
| `Draft` | Draft |
| `Unpublished` | Disabled |

Only a published address has an internal link, and enters the sitemap and the language tags.

> **A new address is published right away.** The copy of an entity, on the other hand, starts disabled.

`prepare()` gives the addresses of an entity before it is saved. To create a recipe as a draft:

```php
<?php

declare(strict_types=1);

namespace App\Seo;

use App\Entity\Recipe;
use Austral\Contracts\Enum\PublicationStatus;
use Austral\SeoBundle\Generator\UrlParameterGenerator;
use Doctrine\ORM\EntityManagerInterface;

final class RecipePublisher
{
  public function __construct(
    private readonly UrlParameterGenerator $urlParameterGenerator,
    private readonly EntityManagerInterface $entityManager,
  ) {
  }

  public function save(Recipe $recipe, PublicationStatus $status): void
  {
    $this->entityManager->persist($recipe);
    foreach ($this->urlParameterGenerator->prepare($recipe) as $urlParameter)
    {
      $urlParameter->setStatus($status);
      $this->entityManager->persist($urlParameter);
    }
    $this->entityManager->flush();
  }
}
```

The same service then changes the status of the recipe, whether it has just been created or is read from the database.

## Several languages

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    languages: [fr, en]
```

The first language is the default one. Put the language in your routes, otherwise two addresses will have the same link:

```php
#[Route('/{_locale}', name: 'app_homepage', requirements: ['_locale' => 'fr|en'], methods: ['GET'])]
#[Route('/{_locale}/{slug}', name: 'app_page', requirements: ['_locale' => 'fr|en', 'slug' => '.+'], methods: ['GET'], priority: -100)]
```

- The saved path does not contain the language: `desserts/pie`, and not `en/desserts/pie`.
- Each language has its path, its status and its SEO title, which are changed separately.
- A simple entity has an address in all the languages. A [translated entity](../../entity-translate-bundle/en/README.md) has one per existing translation.
- After you add a language, run `austral:seo:generate`.

> Without the condition on `_locale`, an unknown language shows the pages of the first language.

A language with a country is written `fr_FR`. The `hreflang` tags receive `fr-FR`.

## Several domains

Install domain-bundle: it replaces the list of the contexts with the one of your sites and their languages.

- The address of another domain is written with its host.
- When an entity changes domain, its old addresses are deleted, **without a redirection**.
- `languages` and `defaults` are still used for what a domain does not specify.

To manage the contexts yourself, write a class that implements `Austral\SeoBundle\Context\UrlContextProviderInterface`, and make the interface point to it:

```yaml
# config/services.yaml
services:
    Austral\SeoBundle\Context\UrlContextProviderInterface:
        alias: App\Seo\RecipeUrlContextProvider
```

## When the addresses are created

| When | Effect |
|--------|-------|
| `flush()` with a new or changed entity | Addresses created or updated |
| Deletion of the entity | Addresses deleted, automatic redirections disabled |
| Copy with an [entity manager](../../entity-bundle/en/entity-manager.md#duplicate) of Austral | Same path with `-copy`, disabled |
| `austral:seo:generate` | Missing addresses created, the others recalculated |

A direct SQL or DQL query is not seen. Reading an entity never creates an address.
