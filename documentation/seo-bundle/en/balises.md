# Head tags

[Contents](README.md)

```twig
<head>
  <meta charset="UTF-8">
  <twig:Austral:SeoHead />
</head>
```

Do not write a `<title>` tag next to it: the component takes care of it.

## What is written

| Tag | Value |
|--------|--------|
| `<title>` | SEO title of the address, or its name, then the suffix of the site |
| `description` | SEO description. Missing if it is empty |
| `robots` | `index` or `noindex`, `follow` or `nofollow` |
| `canonical` | Canonical address typed in, or address of the page |
| `hreflang` | The page in the other languages, and `x-default` for the first one |
| `og:*` | Title, description, image and address for the social networks |
| `twitter:*` | The same, with a large image if there is one |
| JSON-LD | See [Structured data](donnees-structurees.md) |

- The social title and description replace those of the page when they are filled in.
- `hreflang` only lists the published and public versions.
- A protected page is always `noindex`.

## The settings of the site

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    defaults:
        index: true
        follow: true
        title_suffix: '| My recipes'
        title_suffix_homepage: ~
```

| Page | Title |
|------|-------|
| A recipe | `Apple pie \| My recipes` |
| The homepage | `Home` |

A space is added before the suffix.

> `index: false` sets **all** the pages to `noindex`, whatever the setting of each one, and removes them from the [sitemap](sitemap-et-robots.md).

With domain-bundle, each domain has its own settings.

## Change a value in PHP

For a search, a list page or a calculated title, inject `SeoMetadata` in the controller:

```php
use Austral\SeoBundle\Seo\SeoMetadata;

#[Route('/recherche', name: 'app_search', methods: ['GET'])]
public function search(Request $request, SeoMetadata $seoMetadata): Response
{
  $seoMetadata
    ->setTitle('Search | My recipes')
    ->setDescription('Find a recipe by ingredient.')
    ->setCanonical($this->generateUrl('app_search', [], UrlGeneratorInterface::ABSOLUTE_URL));

  return $this->render('search.html.twig');
}
```

- `setImage()` changes the social image. Give a complete address.
- `setTitle()` gives the whole title: the suffix is not added.
- `null` removes the value.

> A page without an entity has no default title. Without `setTitle()`, the page has no `<title>` tag.

To show the tags of another address:

```twig
<twig:Austral:SeoHead :urlParameter="urlParameter" />
```

## The social networks

The sharing image is chosen in the back office, for each address: 10 MB at most, in JPEG, PNG, GIF or WebP. Change this rule in [entity-file-bundle](../../entity-file-bundle/en/README.md), under the name `social_image`.

`og:locale` only appears if the language has the form `fr_FR`.

`twitter:site` needs to know the X account of the site. website-bundle gives it. Otherwise, write a provider:

```php
<?php

declare(strict_types=1);

namespace App\Seo;

use Austral\SeoBundle\Context\UrlContext;
use Austral\SeoBundle\JsonLd\Variable\SiteVariableProviderInterface;
use Austral\SeoBundle\JsonLd\Variable\SiteVariables;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(SiteVariableProviderInterface::TAG)]
final class SiteVariableProvider implements SiteVariableProviderInterface
{
  public function getSiteVariables(): array
  {
    return [];
  }

  public function getSiteValues(UrlContext $context): array
  {
    return [
      SiteVariables::NAME => 'My recipes',
      SiteVariables::SAME_AS => ['https://www.instagram.com/mesrecettes', 'https://x.com/mesrecettes'],
    ];
  }
}
```

This example writes `<meta name="twitter:site" content="@mesrecettes">`. The same values are used for the structured data.

## Change the template

Copy the one of the bundle to `templates/bundles/AustralSeoBundle/components/seo-head/seo-head.html.twig`.

> Keep `nonce="{{ austral_csp_nonce() }}"` on the JSON-LD script, and `metadata.jsonLd|raw` alone in this script: the bundle has already made it safe.
