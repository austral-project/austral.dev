# The public site

[Contents](README.md)

Goal: a homepage at `/`, and the list of recipes at `/recipes`. Both are edited in the back office.

> A site without editable pages does not need this bundle: ordinary Symfony controllers are enough.

## 1. Install

```bash
composer require austral/website-bundle
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
php bin/console austral:website:hero-banner
php bin/console austral:admin:roles
npm run build
```

`austral:website:hero-banner` creates the banner of the pages. `npm run build` adds the scripts of the content editor.

Composer also installs:

| Bundle | What it brings |
|--------|------------------|
| [website-bundle](../../website-bundle/en/README.md) | The pages, as a tree, the variables and the social networks |
| [seo-bundle](../../seo-bundle/en/README.md) | Addresses, redirections, tags, sitemap, `robots.txt` |
| [content-block-bundle](../../content-block-bundle/en/README.md) | The content of the pages, as blocks, and the menus |

[domain-bundle](../../domain-bundle/en/README.md) was already there. With a single domain, there is nothing to set up.

The recipe adds the import of the routes of the site at the end of `config/routes.yaml`.

> **Keep this import last.** The route `/{slug}` takes every remaining address: a route placed after it would never be called. Your controllers come before it.

## 2. Write the templates

Replace `templates/base.html.twig`:

```twig
{# templates/base.html.twig #}
<!DOCTYPE html>
<html lang="{{ app.request.locale }}">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <twig:Austral:SeoHead />
    {% block stylesheets %}{% endblock %}
  </head>
  <body>
    <main>{% block body %}{% endblock %}</main>
  </body>
</html>
```

`<twig:Austral:SeoHead />` writes the `<title>` and the tags for search engines and social networks.

```twig
{# templates/website/page.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
  {% set hero %}{{ austral_content_block(currentPage, 'hero') }}{% endset %}
  {{ hero }}
  {% if hero is empty %}<h1>{{ currentPage.refH1OrDefault }}</h1>{% endif %}
  {{ austral_content_block(currentPage) }}
{% endblock %}
```

```twig
{# templates/website/recipes.html.twig #}
{% extends 'website/page.html.twig' %}

{% block body %}
  {{ parent() }}
  <ul>
    {% for recipe in recipes %}
      <li>{{ recipe.title }}</li>
    {% else %}
      <li>No recipe yet.</li>
    {% endfor %}
  </ul>
{% endblock %}
```

Declare the two templates, without touching the rest of the file:

```yaml
# config/packages/austral_website.yaml
austral_website:
    templates:
        default: { path: 'website/page.html.twig' }
        recipes: { path: 'website/recipes.html.twig' }
```

```yaml
# translations/austral.en.yaml, to add
choices:
  templates:
    recipes: List of recipes
```

## 3. Give the recipes to the template

Flex created `src/Handler/WebsiteHandler.php`. This class prepares the data of a page before it is shown:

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
      $this->templateParameters?->addParameters('recipes', $this->recipes->selectPublished());
    }
  }
}
```

`selectPublished()` comes from [your first module](premier-module.md#7-use-the-recipes-in-the-code).

## 4. Create the pages

In the back office, open **Pages** with a root account:

1. Add "Home". In the right-hand column, choose **Yes** for "Is home page".
2. Add "Recipes". Its parent is "Home", and its template "List of recipes".

Open `/`, then `/recipes`.

> **The first page is always the homepage.** Before it, another page is refused: its parent is required.

The banner shows the name of the page in an `<h1>`. The rest is made of blocks, which you define in **Content blocks**: [first page of blocks](../../content-block-bundle/en/README.md#first-page-of-blocks).

## 5. Check

| Address | Expected response |
|---------|------------------|
| `/recipes` | The published recipes, sorted by title |
| `/sitemap.xml` | Both pages |
| `/robots.txt` | `Disallow: /` on your computer, with `AUSTRAL_HTTP_ENV=local` |
| `/unknown` | A 404 error |

## Your styles

Add an entry to the `webpack.config.mjs` file, at the place shown by its comment:

```js
Encore.addEntry('app', './assets/app.js');
```

Create `assets/app.js`, then load the result with the functions of admin-bundle, which accept the name of an entry:

```twig
{% block stylesheets %}{{ austral_admin_styles('app') }}{% endblock %}
```

Or install `symfony/webpack-encore-bundle`, as in any Symfony project.

## Next

| Need | Page |
|--------|------|
| One page per recipe: `/recipes/apple-pie` | [A recipe under a page](../../website-bundle/en/etendre.md#a-recipe-under-a-page) |
| Edit a page without leaving the site | [Edit from the site](../../admin-bundle/en/modifier-depuis-le-site.md) |
| A menu, sub-pages | [Blocks, banner and menus](../../website-bundle/en/blocs-et-menus.md) |
| Error pages of the site | [Error pages](../../website-bundle/en/affichage.md#error-pages) |
| Phone, address, social networks | [The settings of the site](../../website-bundle/en/reglages-du-site.md) |
| Several languages, several sites | [Languages and domains](../../website-bundle/en/langues-et-domaines.md) |
| Titles and descriptions for search engines | [The tags of the head](../../seo-bundle/en/balises.md) |
