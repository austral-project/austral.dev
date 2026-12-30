# Show a page

[Contents](README.md)

When a visitor requests an address, the bundle finds the page, calls your **handler**, then shows the **template** of the page. There is no controller to write.

```
address → page → handler (prepares the data) → template → %key% variables replaced
```

## The template

The [template](pages.md#the-display-templates) chosen for the page gives the Twig file. It receives:

| Variable | Content |
|----------|---------|
| `currentPage` | The object of the address: a page, or [an entity of the project](etendre.md) |
| `pageParent` | Its parent page, `null` for the homepage |
| `statusCode` | Code of the error, on an error page only |
| `template` | `template.name` and `template.path` |

Plus everything your handler adds.

```twig
{# templates/website/recipes.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
  {% if pageParent %}
    <a href="{{ austral_path(pageParent) }}">{{ pageParent }}</a>
  {% endif %}
  <h1>{{ currentPage.refH1OrDefault }}</h1>
  <ul>
    {% for recipe in recipes %}
      <li><a href="{{ austral_path(recipe) }}">{{ recipe.title }}</a></li>
    {% endfor %}
  </ul>
  {{ austral_content_block(currentPage) }}
{% endblock %}
```

The summary and the name are plain text: Twig protects them, do not add `|raw`. For the image, use [the functions of entity-file-bundle](../../entity-file-bundle/en/images.md).

## The handler

The handler prepares the data. The one of the project extends the one of the bundle:

```php
<?php

declare(strict_types=1);

namespace App\Handler;

use App\EntityManager\RecipeEntityManager;
use Austral\WebsiteBundle\Entity\Interfaces\PageInterface;
use Austral\WebsiteBundle\Handler\WebsiteHandler as BaseWebsiteHandler;
use Symfony\Contracts\Service\Attribute\Required;

class WebsiteHandler extends BaseWebsiteHandler
{
  private RecipeEntityManager $recipes;

  #[Required]
  public function setRecipes(RecipeEntityManager $recipes): void
  {
    $this->recipes = $recipes;
  }

  protected function initPageEntityPage(): void
  {
    if ($this->page instanceof PageInterface && 'recipes' === $this->page->getTemplate())
    {
      $this->templateParameters?->addParameters('recipes', $this->recipes->selectAll('title', 'ASC'));
    }
  }
}
```

```yaml
# config/packages/austral_website.yaml
austral_website:
    handler: App\Handler\WebsiteHandler
```

`recipes` is the [template](pages.md#the-display-templates) chosen for the page in the back office. To target a page by its keyname, first write this keyname with a root account: a page created without a keyname receives one with an identifier, such as `recipes-<uuid>`.

`#[Required]` avoids copying the nine arguments of the parent constructor. `RecipeEntityManager` is an [Austral entity manager](../../entity-bundle/en/entity-manager.md) of your project.

### The steps

For each page, in this order:

| Method | Called |
|---------|---------|
| `pageBefore()` | Always |
| `initPageEntity<Class>()` | Depending on the object shown: `initPageEntityPage()`, `initPageEntityRecipe()`. Optional |
| `init()` | Always |
| `pageAfter()` | Always |

### What the handler knows

| Call | Result |
|-------|----------|
| `$this->page` | The object shown |
| `$this->getUrlParameter()` | Its address, with its SEO |
| `$this->getRequest()`, `$this->getSession()` | Request and session |
| `$this->templateParameters` | `addParameters()` adds a variable, `setPath()` changes the template |
| `$this->getConfigVariable()` | [Site settings](reglages-du-site.md#in-php) |
| `$this->isGranted('ROLE_…')` | Right of the user. Always false without a firewall on the site |

The other shortcuts are those of the [handler of http-bundle](../../http-bundle/en/evenements.md#the-handler).

> The handler is shared between the requests. If you keep data of the request in a property, empty it in `reset()`, and call `parent::reset()`.

### Redirect

```php
protected function pageAfter(): void
{
  if ('ancienne' === $this->page?->getKeyname())
  {
    $this->setRedirectUrl('/recipes')->setRedirectStatus(302);
  }
}
```

Without `setRedirectStatus()`, the redirection is permanent (301). To redirect an old address, the [Redirections](../../seo-bundle/en/pages-et-liens.md#the-redirections) module is enough.

### Change the response

```php
use Symfony\Component\HttpFoundation\Response;

public function executeResponse(Response $response): void
{
  $response->headers->set('X-Robots-Tag', 'noarchive');
}
```

> A [protected page](../../seo-bundle/en/protection.md) that the visitor has not opened calls neither the handler, nor `executeResponse()`.

## One more page: print, step, result

To add `/…/print` after each page, declare a route **before** the import of those of the bundle:

```yaml
# config/routes.yaml
app_print:
    path: /{slug}/print
    controller: Austral\WebsiteBundle\Controller\WebsiteController::page
    requirements: { slug: .+ }
    defaults:
        _austral_http_event: Austral\WebsiteBundle\Event\WebsiteHttpEvent
        _austral_page: true
        _handler_method: print
```

```php
// App\Handler\WebsiteHandler
protected function print(): void
{
  $this->templateParameters?->setPath('website/print.html.twig')
    ->addParameters('portions', $this->getRequest()?->query->getInt('portions', 4));
}
```

The page of `slug` is looked for as usual: 404, redirections, drafts and protection included. `print()` replaces the four steps.

## A page without an entity: the search

Without `_austral_page`, no page is looked for. The template that has the name of the method is used:

```yaml
# config/routes.yaml
app_search:
    path: /recherche
    controller: Austral\WebsiteBundle\Controller\WebsiteController::page
    defaults:
        _austral_http_event: Austral\WebsiteBundle\Event\WebsiteHttpEvent
        _handler_method: search
```

```yaml
austral_website:
    templates:
        search: { path: 'website/search.html.twig', isChoice: false }
```

```php
protected function search(): void
{
  $search = trim((string) $this->getRequest()?->query->get('q'));
  $this->templateParameters?->addParameters('search', $search);
}
```

- `currentPage` does not exist in this template.
- [Give it a title](../../seo-bundle/en/balises.md#change-a-value-in-php), otherwise the page has no `<title>`.
- A badly written method in `_handler_method` does not give an error: nothing is called.

An ordinary Symfony controller is suitable too. It then has neither the `%key%` variables, nor the error pages of the site, unless its route has `_austral_http_event`.

## Error pages

An error page is an ordinary page, recognized by its keyname:

| Keyname | Shown for |
|-----|---------------|
| `error-404` | A page that is not found |
| `error-410` | A [deleted](../../seo-bundle/en/pages-et-liens.md#add-a-redirection) page, with a 410 redirection |
| `error-500` | An error of the server |
| `error` | All the others |

The page of the site comes before the one of all the domains. It must be **published**, not protected, and exist in the language of the visitor.

- `ROLE_ROOT` writes the keyname in the form. In PHP: `setKeyname('error-404')`.
- The handler and the template are those of a page. `statusCode` gives the code.
- The page also has its own address. Remove it from the sitemap and from the indexing in its SEO part.

Without an error page:

| Error | What is shown |
|--------|-----------|
| 500 and above | A simple page provided by the bundle, without a database query |
| The others | The error page of Symfony |

To change the simple page, copy it to `templates/bundles/AustralWebsiteBundle/error/error.html.twig`.

> In the `dev` environment, the page of Symfony is always shown. Test the error pages in another environment.

## The addresses that start with `_`

The route of the pages leaves to Symfony the paths that **start** with `_`, such as `/_profiler`. All the others are for the site: an old address such as `/old_page` can be [redirected](../../seo-bundle/en/pages-et-liens.md#add-a-redirection).
