# Pages, links and redirections

[Contents](README.md)

## The page of an address

`UrlResolver` links a path to your entity. With website-bundle, it is already done. Otherwise, start from [the listener of the first example](README.md#3-find-the-requested-page).

```php
$resolved = $urlResolver->resolve('desserts/apple-pie');
```

| Result | To do |
|----------|---------|
| Published `UrlParameterInterface` | Show the page |
| Unpublished `UrlParameterInterface` | Answer 404 |
| `RedirectionInterface` | Redirect |
| `null` | Answer 404 |

- The search is done in the language and the domain of the requested page. A second argument, `UrlContext`, lets you choose others.
- An address comes before a redirection of the same path, **even as a draft**.

Then:

| Method | Role |
|---------|------|
| `resolveObject($urlParameter)` | The entity of the address, in its language. `null` if it no longer exists |
| `setRequestUrlParameter($request, $urlParameter)` | Tells the bundle which page is shown |

> **Call `setRequestUrlParameter()` before the `kernel.controller` event.** The SEO tags and the protection depend on it. If it is called in the controller, a protected page opens to everyone.

### One route per type of page

To serve the recipes under `/recipes/…`:

```php
#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle', route: 'app_recipe')]
```

```php
#[Route('/recipes/{slug}', name: 'app_recipe', requirements: ['slug' => '.+'], methods: ['GET'])]
```

- The parameter is always named `slug`.
- Add the route to the list of the listener.
- The saved address does not contain `recipes/`. The recipe therefore also opens through the general route, `/pie`: compare the class of the entity with the route if you want to answer 404.

## Write a link

```twig
<a href="{{ austral_path(recipe) }}">{{ recipe.title }}</a>
{{ austral_url(recipe) }}                      {# complete address, with the host #}
{{ austral_url(recipe, {impression: 1}) }}     {# additional parameters #}
```

The argument is an entity, a `UrlParameter` or an `IndexedUrl`. Without an address in the language of the page, the result is empty.

> `austral_path()` also gives the link of a draft. Test the address if the list is not already filtered:

```twig
{% if recipe.urlParameter and recipe.urlParameter.published %}
  <a href="{{ austral_path(recipe) }}">{{ recipe.title }}</a>
{% endif %}
```

`recipe.urlParameter` needs the interface and the trait of the [first example](README.md#1-the-entity). It is an `IndexedUrl`, read-only:

| Property | Content |
|-----------|---------|
| `id`, `path`, `name` | Identifier, path, name |
| `status`, `published` | Status, published or not |
| `access`, `protected` | Access, protected or not (parents included) |
| `language`, `domainId` | Context |
| `homepage` | Homepage |

The addresses of a context are read at once: a list of links does not make one query per row.

> On an entity you have just created, `getUrlParameter()` is `null` as long as it has not been read again from the database. `austral_path()` works.

In PHP, inject `Austral\SeoBundle\Routing\UrlGenerator`:

```php
$path = $urlGenerator->path($recipe);
$url = $urlGenerator->url($recipe, ['impression' => 1]);
```

Both return `null` without an address.

> In a command, the host is the one of `framework.router.default_uri`.

### A link saved in the database

When you only know the class and the identifier, inject `Austral\Contracts\Link\LinkResolverInterface`:

```php
$link = $linkResolver->resolve('Recipe', $id);
$link?->url;      // /desserts/apple-pie
$link?->label;    // Apple pie
```

The first argument is the class, its `keyForObjectLink` key, or `UrlParameter` with the identifier of an address. An unpublished address gives `null`.

This is what the other bundles use for their internal links.

## The redirections

When a path changes, a 301 redirection is created from the old one to the new one, for the page and all those below it.

- After several changes, each old path leads directly to the last one.
- Going back to an old path disables its redirection.
- Deleting the entity disables its automatic redirections: its old paths answer 404.

To create none:

```yaml
austral_seo:
    redirection:
        auto: false
```

### Add a redirection

In the back office, **Redirections** module. In PHP:

```php
use App\Entity\Austral\SeoBundle\Redirection;

$redirection = (new Redirection())
  ->setLanguage('fr')
  ->setUrlSource('promo-noel')
  ->setUrlDestination('desserts?saison=hiver')
  ->setStatusCode(302)
  ->setIsActive(true);
$entityManager->persist($redirection);
$entityManager->flush();
```

> A redirection created in PHP is **inactive** by default, and its language is required.

| Code | Constant of `RedirectionInterface` | Meaning |
|------|-------------------------------------|------|
| 301 | `STATUS_CODE_MOVED_PERMANENTLY` | Moved for good |
| 302 | `STATUS_CODE_FOUND` | Moved for a while |
| 410 | `STATUS_CODE_GONE` | Deleted, without a destination |

### The destination

| Destination | Result |
|-------------|----------|
| `/desserts?x=1#top` | Accepted, saved without the first `/` |
| `https://www.example.com/a` | Accepted |
| `//example.com`, `javascript:…`, a value with a space | Replaced with `null` |

For another site, the form of the back office checks the host:

```yaml
austral_seo:
    redirection:
        allowed_domains: ['www.example.com']
```

In PHP, this list is not checked. Use the constraint `Austral\SeoBundle\Validator\AllowedDomain` on your own forms.

The form also refuses:

- an empty destination, except with the 410 code. For the homepage, write `/`;
- a destination equal to the source.

In PHP, these rules are not checked. A redirection to itself is then ignored: its path answers 404.

> Two redirections that lead to each other are not detected: the browser goes round in circles.

> If your routes have a prefix, such as `/{_locale}`, it is not in the destination. The listener of the first example adds it for the automatic redirections. For a manual redirection, write it: `en/desserts`.
