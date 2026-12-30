# design-bundle

`austral/design-bundle` est le design system d'Austral : composants Twig, styles, JavaScript et thèmes des formulaires, des listes et des filtres.

C'est lui qui dessine l'administration d'Austral. Il s'utilise aussi sur le site public.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, première page |
| [Construire les styles et les scripts](assets.md) | Tous | Encore, paquets npm, balise `body`, mise en production |
| [Les composants Twig](composants.md) | Tous | Écriture, catalogue par usage, Storybook |
| [Couleurs, thème et pictos](theme.md) | Tous | Changer les couleurs, mode sombre, sections, ajouter des pictos |
| [JavaScript](javascript.md) | Tous | Pages sans rechargement, fenêtres, confirmations, créer un composant |
| [Formulaires, listes et filtres](formulaires-et-listes.md) | Tous | Les trois thèmes Twig et leurs blocs |
| [Les emails](emails.md) | Tous | Gabarits, logo, boutons, version texte |
| [CSP et accessibilité](csp-et-accessibilite.md) | Tous | Styles bloqués, HTML non échappé, noms des boutons |
| [Référence](reference.md) | Tous | Configuration, modules, attributs, événements, textes |

**Pour l'administration**, admin-bundle s'occupe de la construction et de la mise en page. Lisez surtout les composants et le thème.

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- symfony/ux-twig-component 2
- L'extension PHP `dom`, présente dans presque toutes les installations
- Node.js 22.18 ou plus dans la version 22, ou 24.11 et plus, pour construire les styles et les scripts

## Installation

```bash
composer require austral/design-bundle
php bin/console assets:install
```

`assets:install` copie les images du bundle dans `public/bundles/australdesign/`.

Avec Symfony Flex, la recette active le bundle et crée `config/packages/austral_design.yaml`. Sans Flex, ajoutez les deux bundles dans `config/bundles.php` :

```php
return [
    // ...
    Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
    Austral\DesignBundle\AustralDesignBundle::class => ['all' => true],
];
```

> Le bundle ne contient aucun fichier CSS ou JavaScript prêt à l'emploi. Votre projet les construit avec Webpack Encore. Sans cette étape, les composants s'affichent sans style.

## Première page

Cet exemple est pour le site public. Il suppose que les fichiers sont déjà [construits](assets.md), dans une entrée nommée `app`.

### 1. Le gabarit

```twig
{# templates/base.html.twig #}
<!DOCTYPE html>
<html lang="{{ app.request.locale }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{% block title %}Recettes{% endblock %}</title>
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

> Avec ces deux attributs de `body`, les liens du design system chargent la page suivante en AJAX. Sans `data-reload-trigger-enabled`, les pages se chargent normalement. Voir [Les pages sans rechargement](javascript.md#les-pages-sans-rechargement).

### 2. Une page

```twig
{# templates/recipe/show.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
  <twig:Austral:Headband title="{{ recipe.title }}" subTitle="Recette" backUrl="{{ path('app_recipe_list') }}">
    <twig:block name="actions">
      <twig:Austral:Button entitled="Modifier" href="{{ path('app_recipe_edit', {id: recipe.id}) }}"/>
    </twig:block>
  </twig:Austral:Headband>

  <twig:Austral:Details items="{{ [
    {label: 'Nombre de personnes', value: recipe.servings},
    {label: 'État', status: recipe.published ? 'success' : 'neutral', statusLabel: recipe.published ? 'Publiée' : 'Brouillon'},
  ] }}"/>
{% endblock %}
```

## Dans l'administration

La recette d'admin-bundle installe `package.json` et `webpack.config.mjs`. Il reste deux commandes :

```bash
npm install
npm run build
```

Le gabarit de l'administration a déjà les attributs de `body`, les notifications et la fenêtre de confirmation. Dans vos templates d'administration, utilisez directement les composants.

## Place dans Austral

```
tools-bundle  ←  design-bundle  ←  admin-bundle, website-bundle…
```

form-bundle, list-bundle et filter-bundle préparent des données. design-bundle les affiche, sans dépendre d'eux.
