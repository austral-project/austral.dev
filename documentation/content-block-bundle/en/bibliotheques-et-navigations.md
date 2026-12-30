# Libraries and navigations

[Contents](README.md)

| | Library | Navigation |
|---|--------------|------------|
| Used to | Repeat a group of blocks | Make a menu |
| Module | "Content blocks", "Libraries" | "Navigations" |
| In a template | `austral_library('footer-contact')` | `austral_navigation('header')` |
| Placed like a block | Yes, if "Accessible in the content" | No |

Both have an area of blocks, `master`, with the same containers and the same components as your pages.

## A library

1. Create it: name, then its blocks.
2. Choose its use:

| Use | Setting |
|-------|---------|
| In the layout of the site | `{{ austral_library('footer-contact') }}` |
| In a page, by an editor | "Accessible in the content": it appears in the "Add a block" panel |

Editing it changes all the pages that use it.

- A library cannot be placed in itself.
- A library placed in a page is not deleted: a message gives the number of blocks.
- A library called by a template is not counted. Look for its keyname in your templates before you delete it.

## A navigation

First create a component for a link, with a `link` field of type "Link / button":

```twig
{# templates/content-block/menu-link/menu-link.html.twig #}
{% if values.link and values.link.href %}
  <a href="{{ values.link.href }}"{% if values.link.isCurrent %} aria-current="page"{% endif %}>{{ values.link.label }}</a>
{% endif %}
```

Then create the navigation, a container, and one block per link. Show it:

```twig
<header>{{ austral_navigation('header') }}</header>
```

```html
<nav class="content-block-navigation content-block-navigation--header" aria-label="Menu">
  <section class="section">
    <a href="/recipes" aria-current="page">Recipes</a>
  </section>
</nav>
```

`aria-label` is the name of the navigation.

### The link of the current page

`isCurrent` is true when the address of the link is the one of the page: same host and same path. The parameters after `?` do not count. It is only calculated in a navigation.

### A submenu

Use a [layout block](composants.md#columns-the-layout-blocks): a `link` field, and a `children` group that receives `menu-link` blocks.

```twig
<li>
  <a href="{{ values.link.href }}">{{ values.link.label }}</a>
  {{ slots.children }}
</li>
```

## The keyname and the template

Visible to `ROLE_ROOT` only, in "Developer configuration":

| Field | Role |
|-------|------|
| Keyname | Name used in the templates. Left empty, it is created from the name, with `-2`, `-3`… if it exists |
| Template | Replaces the [wrapper](templates.md#the-wrappers), with the same path rules |

A keyname already taken on the same domain is refused by a message in the form. The [copy](administration.md#duplicate) of a library or of a navigation receives a free keyname.

An unknown keyname shows nothing and leaves a message in the log.

> Never pass a value of the request to `austral_library()` or `austral_navigation()`: each keyname requested, even an unknown one, is cached.

## The languages

The name, the "Enabled" switch and the blocks are specific to each language. The keyname is shared.

| Situation | Shown |
|-----------|---------|
| The language of the page exists | This translation |
| It does not exist | The reference translation |
| It exists but it is disabled | Nothing |

The languages of the form are set in admin-bundle, with `languages.content`.

## With several domains

With domain-bundle, a library or a navigation belongs to one domain or to all of them. For the same keyname, the bundle searches in this order:

1. the one of the domain of the page. For a virtual domain, the one of its site;
2. for a language domain, the one of its site;
3. for the main site, the one created before the first domain (`master`);
4. the one of "All the domains" (`for-all-domains`);
5. the one that has no domain (`null`).

Each site can therefore have its `header` navigation.

### Choose the domain in the back office

The "Navigations" and "Libraries" modules have one list per domain, plus "All the domains", without any setting. They work like [those of your entities](../../domain-bundle/en/administration.md#one-list-per-domain): what you create in the list of a domain belongs to it.

The keyname created automatically is unique for all the domains: the second navigation named "Header" receives `header-2`. To use `header` again on another site, type the keyname yourself, with `ROLE_ROOT`.

### The libraries offered in the editor

The "Add a block" panel offers the libraries that can be used on the domain of the edited item: its own, those of its site for a language domain, those of all the domains and those without a domain. An item without a domain can use them all.

A library of another domain that is already placed stays in the editor, and the page shows it.

### Change the search order

Replace the service `DomainProviderInterface`. Here, only the navigations and the libraries of the domain are searched, then those without a domain:

```php
<?php

declare(strict_types=1);

namespace App\Domain;

use Austral\ContentBlockBundle\Domain\DomainProviderInterface;
use Austral\DomainBundle\Services\DomainsManagement;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(DomainProviderInterface::class)]
final class SiteDomainProvider implements DomainProviderInterface
{
  public function __construct(private readonly DomainsManagement $domainsManagement)
  {
  }

  public function getDomainIds(): array
  {
    $domain = $this->domainsManagement->getCurrentDomain();

    return null !== $domain ? [$domain->getId()] : [];
  }
}
```

The first value found wins. Those without a domain are always searched last.
