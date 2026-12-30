# design-bundle

`austral/design-bundle` is the design system of Austral: Twig components, styles, JavaScript and themes for the forms, the lists and the filters.

It draws the Austral back office. It can also be used on the public site.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first page |
| [Build the styles and the scripts](assets.md) | Everyone | Encore, npm packages, `body` tag, going live |
| [Twig components](composants.md) | Everyone | Syntax, catalog by use, Storybook |
| [Colors, theme and icons](theme.md) | Everyone | Change the colors, dark mode, sections, add icons |
| [JavaScript](javascript.md) | Everyone | Pages without reloading, dialogs, confirmations, create a component |
| [Forms, lists and filters](formulaires-et-listes.md) | Everyone | The three Twig themes and their blocks |
| [Emails](emails.md) | Everyone | Layouts, logo, buttons, text version |
| [CSP and accessibility](csp-et-accessibilite.md) | Everyone | Blocked styles, unescaped HTML, names of the buttons |
| [Reference](reference.md) | Everyone | Configuration, modules, attributes, events, texts |

**For the back office**, admin-bundle takes care of the build and of the layout. Mostly read the components and the theme.

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- symfony/ux-twig-component 2
- The PHP extension `dom`, present in almost every installation
- Node.js 22.18 or later in version 22, or 24.11 and later, to build the styles and the scripts

## Installation

```bash
composer require austral/design-bundle
php bin/console assets:install
```

`assets:install` copies the images of the bundle to `public/bundles/australdesign/`.

With Symfony Flex, the recipe enables the bundle and creates `config/packages/austral_design.yaml`. Without Flex, add both bundles in `config/bundles.php`:

```php
return [
    // ...
    Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
    Austral\DesignBundle\AustralDesignBundle::class => ['all' => true],
];
```

> The bundle contains no CSS or JavaScript file ready to use. Your project builds them with Webpack Encore. Without this step, the components are shown without style.

## First page

This example is for the public site. It assumes that the files are already [built](assets.md), in an entry named `app`.

### 1. The layout

```twig
{# templates/base.html.twig #}
<!DOCTYPE html>
<html lang="{{ app.request.locale }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{% block title %}Recipes{% endblock %}</title>
  {{ encore_entry_link_tags('app') }}
</head>
<body
  data-uri="{{ app.request.uri }}"
  data-reload-trigger-enabled="{{ {refresh: {default: ['#content']}, refreshElementsClass: []}|json_encode }}"
>
  <main id="content">
    {{ include('@AustralDesign/components/notification/notifications.html.twig', {flashes: app.flashes}) }}
    {% block body %}{% endblock %}
  </main>
  {{ include('@AustralDesign/components/modal/confirm.html.twig') }}
  {{ encore_entry_script_tags('app') }}
</body>
</html>
```

> With these two attributes of `body`, the links of the design system load the next page in AJAX. Without `data-reload-trigger-enabled`, the pages load normally. See [Pages without reloading](javascript.md#pages-without-reloading).

### 2. A page

```twig
{# templates/recipe/show.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
  <twig:Austral:Headband title="{{ recipe.title }}" subTitle="Recipe" backUrl="{{ path('app_recipe_list') }}">
    <twig:block name="actions">
      <twig:Austral:Button entitled="Modifier" href="{{ path('app_recipe_edit', {id: recipe.id}) }}"/>
    </twig:block>
  </twig:Austral:Headband>

  <twig:Austral:Details items="{{ [
    {label: 'Number of people', value: recipe.servings},
    {label: 'Status', status: recipe.published ? 'success' : 'neutral', statusLabel: recipe.published ? 'Published' : 'Draft'},
  ] }}"/>
{% endblock %}
```

## In the back office

The recipe of admin-bundle installs `package.json` and `webpack.config.mjs`. Two commands remain:

```bash
npm install
npm run build
```

The layout of the back office already has the attributes of `body`, the notifications and the confirmation dialog. In your back office templates, use the components directly.

## Place in Austral

```
tools-bundle  ←  design-bundle  ←  admin-bundle, website-bundle…
```

form-bundle, list-bundle and filter-bundle prepare data. design-bundle shows them, without depending on them.
