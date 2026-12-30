# Le site public

[Sommaire](README.md)

But : une page d'accueil à `/`, et la liste des recettes à `/recettes`. Les deux se modifient dans l'administration.

> Un site sans pages modifiables n'a pas besoin de ce bundle : des contrôleurs Symfony ordinaires suffisent.

## 1. Installer

```bash
composer require austral/website-bundle
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
php bin/console austral:website:hero-banner
php bin/console austral:admin:roles
npm run build
```

`austral:website:hero-banner` crée la bannière des pages. `npm run build` ajoute les scripts de l'éditeur de contenu.

Composer installe aussi :

| Bundle | Ce qu'il apporte |
|--------|------------------|
| [website-bundle](../website-bundle/fr/README.md) | Les pages, en arbre, les variables et les réseaux sociaux |
| [seo-bundle](../seo-bundle/fr/README.md) | Adresses, redirections, balises, sitemap, `robots.txt` |
| [content-block-bundle](../content-block-bundle/fr/README.md) | Le contenu des pages, en blocs, et les menus |

[domain-bundle](../domain-bundle/fr/README.md) était déjà là. Avec un seul domaine, il n'y a rien à régler.

La recette ajoute l'import des routes du site à la fin de `config/routes.yaml`.

> **Gardez cet import en dernier.** La route `/{slug}` prend toutes les adresses restantes : une route placée après ne serait jamais appelée. Vos contrôleurs, eux, passent avant.

## 2. Écrire les templates

Remplacez `templates/base.html.twig` :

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

`<twig:Austral:SeoHead />` écrit le `<title>` et les balises pour les moteurs et les réseaux sociaux.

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
      <li>Aucune recette pour le moment.</li>
    {% endfor %}
  </ul>
{% endblock %}
```

Déclarez les deux modèles, sans toucher au reste du fichier :

```yaml
# config/packages/austral_website.yaml
austral_website:
    templates:
        default: { path: 'website/page.html.twig' }
        recipes: { path: 'website/recipes.html.twig' }
```

```yaml
# translations/austral.fr.yaml, à ajouter
choices:
  templates:
    recipes: Liste de recettes
```

## 3. Donner les recettes au template

Flex a créé `src/Handler/WebsiteHandler.php`. Cette classe prépare les données d'une page avant son affichage :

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

`selectPublished()` vient du [premier module](premier-module.md#7-utiliser-les-recettes-dans-le-code).

## 4. Créer les pages

Dans l'administration, ouvrez **Pages** avec un compte root :

1. Ajoutez « Accueil ». Dans la colonne de droite, choisissez **Oui** pour « Est une homepage ».
2. Ajoutez « Recettes ». Son parent est « Accueil », et son template « Liste de recettes ».

Ouvrez `/`, puis `/recettes`.

> **La première page est toujours l'accueil.** Avant elle, une autre page est refusée : son parent est obligatoire.

La bannière affiche le nom de la page dans un `<h1>`. Le reste se compose avec des blocs, que vous définissez dans **Blocs de contenu** : [première page de blocs](../content-block-bundle/fr/README.md#première-page-de-blocs).

## 5. Vérifier

| Adresse | Réponse attendue |
|---------|------------------|
| `/recettes` | Les recettes publiées, triées par titre |
| `/sitemap.xml` | Les deux pages |
| `/robots.txt` | `Disallow: /` sur votre poste, avec `AUSTRAL_HTTP_ENV=local` |
| `/inconnue` | Une erreur 404 |

## Vos styles

Ajoutez une entrée au fichier `webpack.config.mjs`, à l'endroit indiqué par son commentaire :

```js
Encore.addEntry('app', './assets/app.js');
```

Créez `assets/app.js`, puis chargez le résultat avec les fonctions d'admin-bundle, qui acceptent un nom d'entrée :

```twig
{% block stylesheets %}{{ austral_admin_styles('app') }}{% endblock %}
```

Ou installez `symfony/webpack-encore-bundle`, comme dans tout projet Symfony.

## Ensuite

| Besoin | Page |
|--------|------|
| Une page par recette : `/recettes/tarte-aux-pommes` | [Une recette sous une page](../website-bundle/fr/etendre.md#une-recette-sous-une-page) |
| Modifier une page sans quitter le site | [Modifier depuis le site](../admin-bundle/fr/modifier-depuis-le-site.md) |
| Un menu, des sous-pages | [Blocs, bannière et menus](../website-bundle/fr/blocs-et-menus.md) |
| Pages d'erreur du site | [Les pages d'erreur](../website-bundle/fr/affichage.md#les-pages-derreur) |
| Téléphone, adresse, réseaux sociaux | [Les réglages du site](../website-bundle/fr/reglages-du-site.md) |
| Plusieurs langues, plusieurs sites | [Langues et domaines](../website-bundle/fr/langues-et-domaines.md) |
| Titres et descriptions pour les moteurs | [Les balises du head](../seo-bundle/fr/balises.md) |
