# Keep a piece of a page

[Contents](README.md)

`RenderCache` keeps the HTML of a piece of a page: a list of articles, a menu, a card.

## Example

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Article;
use App\Repository\ArticleRepository;
use Austral\CacheBundle\Cache\CacheTag;
use Austral\CacheBundle\Cache\RenderCache;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
  #[Route('/', name: 'app_home', methods: ['GET'])]
  public function __invoke(RenderCache $renderCache, ArticleRepository $articleRepository): Response
  {
    $latest = $renderCache->get(
      'latest_articles',
      'home',
      fn (): string => $this->renderView('article/_latest.html.twig', ['articles' => $articleRepository->findLatest()]),
      tags: [CacheTag::forClass(Article::class)],
    );

    return $this->render('home.html.twig', ['latest' => $latest]);
  }
}
```

```twig
{# templates/article/_latest.html.twig #}
<ul>
  {% for article in articles %}
    <li>{{ article.name }}</li>
  {% endfor %}
</ul>
```

```twig
{# templates/home.html.twig #}
<h1>Home</h1>
{{ latest|raw }}
```

The first time, the function is called and its HTML is kept. Afterwards, neither the query nor the template is executed. As soon as an article is created, changed or deleted, the piece is prepared again.

> **Run the query in the function**, not before: this is what saves time.

## The arguments

```php
$renderCache->get($name, $id, $callback, entities: [], tags: [], ttl: null);
```

| Argument | Role |
|----------|------|
| `name` | Kind of piece: `article_card`, `menu`… Prefix it if you write a bundle |
| `id` | Which one: the identifier of the entity, or a fixed word such as `home` |
| `callback` | Prepares the HTML and returns it |
| `entities` | Entities shown |
| `tags` | Other dependencies |
| `ttl` | Duration in seconds, `0` for unlimited. By default, the one of the configuration |

`name` and `id` must be enough to recognize the piece. If the HTML also depends on a page number or a format, add it to the `id`: `"$id-large"`.

## Say what a piece depends on

**This is the important point**: the cache does not guess the entities read in the function. A forgotten entity leaves an old text on display.

| The piece shows | Give |
|-------------------|--------|
| one or several known entities | `entities: [$article, $author]` |
| a list | `tags: [CacheTag::forClass(Article::class)]` |

```php
$renderCache->get('article_card', $article->getId(), $render, entities: [$article]);
```

- With `entities`, only the change of **these** entities counts. Another article that is changed does not affect this piece.
- With `forClass()`, any change of an article counts, a creation too. The exact class of the entity is needed: a parent class or an interface does not work.
- An entity without an identifier in the database is followed by its class.

### Translated entities

Only give the main entity. The change of one of its [translations](../../entity-translate-bundle/en/README.md) counts as its own, for `entities` as well as for `forClass()`:

```php
$renderCache->get('page_card', $page->getId(), $render, entities: [$page]);
```

## One version per context

The same request can give a different HTML depending on the page. Each **context** therefore has its version:

| Context | Provided by |
|----------|------------|
| Language of the request | cache-bundle |
| Domain | domain-bundle |

If your HTML depends on something else, add it. Here, a light or dark theme chosen by a cookie:

```php
<?php

declare(strict_types=1);

namespace App\Cache;

use Austral\CacheBundle\Cache\CacheContextProviderInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class ThemeCacheContext implements CacheContextProviderInterface
{
  public function __construct(private readonly RequestStack $requestStack)
  {
  }

  public function getCacheContext(): array
  {
    return ['theme' => 'dark' === $this->requestStack->getCurrentRequest()?->cookies->get('theme') ? 'dark' : 'light'];
  }
}
```

The class is recognized by itself. Limit yourself to a few values: each value multiplies the number of versions kept, for **every** piece.

## What must not be kept

> A piece that is kept is shown to **all the visitors**. Never put there the name of the visitor, their cart, what their rights let them see, nor a form with its CSRF token.

The Twig function `austral_csp_nonce()` can be used safely in a piece that is kept: http-bundle puts the right value in each page. The response must go through Symfony, like a normal page.

A CSS or JavaScript file added from the function (Encore, AssetMapper) no longer is when the piece comes from the cache. Load them in the page.

## Clear by hand

```php
$renderCache->invalidate('article_card', $article->getId());   // one piece, in all its contexts
$renderCache->invalidate('article_card');                      // this whole kind
$renderCache->invalidateTags([CacheTag::ofEntity($article)]);        // everything that shows this article
```

## Show without the cache

For a preview before publishing:

```php
$renderCache->disable();
```

The cache is neither read nor filled until the end of the request.
