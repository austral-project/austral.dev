# Site settings

[Contents](README.md)

Phone, address, opening hours, logo: what comes back everywhere is typed once, in the back office.

## The variables

In **Config**, then "Config", create a variable:

| Field | Example |
|-------|---------|
| Name | Telephone |
| Key | `telephone`. Left empty, it is created from the name |
| Type | Text |
| Text content | 02 40 00 00 00 |
| Visible in the API | With [api-bundle](../../api-bundle/en/README.md) only. Unticked at first |

Then write `%telephone%` in a page, a block or a template. In the rich text editor, a button inserts the variable.

```twig
<a href="tel:%telephone%">%telephone%</a>
```

> **A variable is public.** Any editor can show it on the site. Put neither a password, nor an API key, nor personal data in it. With [api-bundle](../../api-bundle/en/lire-les-contenus.md#the-variables-of-the-site), its "Visible in the API" box decides whether the API gives it.

### The types

| Type | To write | Result |
|------|----------|----------|
| Text | `%key%` | The text, with its line breaks as `<br />` |
| Image | `%key%` | Address of the image |
| File | `%key%` | Download address |
| Image & text | `%key.image%`, `%key.text%` | Both |
| File & text | `%key.file%`, `%key.text%` | Both |
| Checkbox | `%key%` | `1`, or nothing |
| Internal link | `%key%` | Address of the page |
| Function | `%key%` | [Calculated value](#a-calculated-value) |
| All | `%key.text%`, `%key.boolean%`, `%key.image%`, `%key.file%`, `%key.internal-link%` | Each value |

```twig
<img src="%logo.image%" alt="My recipes">
```

An internal link is written `<class>:<identifier>`, for example `Page:5f0c…`. The identifier is in the address of the form of the page: `/pages-manage/master/5f0c…/edit`. For a route without a parameter, write `ROUTE_app_search`. An unpublished page gives an empty value.

> A text of several lines contains `<br />` tags. Do not use it in an HTML attribute, a title or a script.

### The variables that are already there

| Variable | Value |
|----------|--------|
| `%dateNow.year%`, `%dateNow.month%`, `%dateNow.day%` | Current date |
| `%domain.name%` | Name of the visited domain. Without a domain in the database, the host of the address, such as `www.example.com` |

Two suffixes: `%telephone_span%` surrounds the value with a `<span class='config-element element_telephone'>`, and `%telephone_nl2br%` transforms the line breaks.

### Where they are replaced

- In the HTML of the pages of the site, after the complete rendering: pages, blocks, menus and error pages.
- Not in the back office, nor in JSON, files and redirections.
- An unknown key stays written as it is, `%unknown%`.
- A variable can contain another one, on a single level.

The values depend on the language and, if "Value for domains" is ticked, [on the domain](langues-et-domaines.md#the-variables-by-domain).

Each variable has its own key: the form refuses the one of another variable. "Duplicate" adds a number, `telephone-2`, and unticks "Visible in the API".

### A calculated value

Create a variable of type "Function", with a function name, here `recipeCount`. Then answer its event:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\EntityManager\RecipeEntityManager;
use Austral\WebsiteBundle\Event\ConfigVariableFunctionEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ConfigVariableFunctionEvent::EVENT_AUSTRAL_CONFIG_VARIABLE_FUNCTION_BASE.'.recipeCount')]
final class RecipeCountListener
{
  public function __construct(private readonly RecipeEntityManager $recipes)
  {
  }

  public function __invoke(ConfigVariableFunctionEvent $event): void
  {
    $event->setValue((string) $this->recipes->countAll());
  }
}
```

`getConfig()` gives the variable.

> The value is written as it is in the page. Protect a text that comes from a user with `htmlspecialchars()`.

> All the functions are called as soon as a page uses **one** variable. Keep them fast.

### In PHP

Inject `Austral\WebsiteBundle\Config\ConfigVariable`. In the handler, `getConfigVariable()` gives it:

```php
$phone = $this->getConfigVariable()->getValueVariableByKey('telephone');
$this->templateParameters?->addParameters('phone', $phone);
```

This is the way to test a value, because a template cannot read `%telephone%`:

```twig
{% if phone %}<a href="tel:%telephone%">%telephone%</a>{% endif %}
```

| Method | Role |
|---------|------|
| `getValueVariableByKey('telephone', $default)` | The value. A boolean for a checkbox |
| `getAllVariables()` | All of them: key, label, type, value, and `exposed`, visible in the API or not |
| `addTextVariable('recipe.title', $title)` | Adds a variable for this request. The text is protected. A third argument set to `true` makes it visible in the API |

`Austral\WebsiteBundle\Config\ConfigVariableReplacer` replaces the variables of another text: `replace($text)`.

## The social networks

In **Config**, then "Social networks", add the accounts of the site: name, address of the profile, icon, and "Shown on the website". Drag the rows to change the order.

```twig
{% set socialNetworks = austral_social_networks() %}
{% if socialNetworks is not empty %}
  <ul>
    {% for socialNetwork in socialNetworks %}
      <li>
        <a href="{{ socialNetwork.url }}" target="_blank" rel="noopener noreferrer">
          {% if socialNetwork.pictoUrl %}<img src="{{ socialNetwork.pictoUrl }}" alt="">{% endif %}
          {{ socialNetwork.name }}
        </a>
      </li>
    {% endfor %}
  </ul>
{% endif %}
```

| Property | Content |
|-----------|---------|
| `name`, `keyname` | Name and key |
| `url` | Address of the profile in the language of the page |
| `pictoUrl`, `pictoAlt` | Image sent and its alternative text, or `null` |
| `graphicItemIcon` | Icon chosen in the library of graphic-items-bundle, or `null` |

With [graphic-items-bundle](../../graphic-items-bundle/en/README.md), the logo of the brand is chosen without a file:

```twig
{% if socialNetwork.graphicItemIcon %}<twig:Austral:GraphicItem keyname="{{ socialNetwork.graphicItemIcon }}"/>{% endif %}
```

- A network without an address in the language of the page does not appear.
- An address that is neither `http` nor `https` is never shown.

These addresses are also used for SEO, without anything to do: the `twitter:site` tag and the [structured data](../../seo-bundle/en/donnees-structurees.md#the-variables-of-the-site) of the company.

The image and the title shown when a visitor **shares** a page are set elsewhere, in [the SEO part of the page](../../seo-bundle/en/balises.md#the-social-networks).
