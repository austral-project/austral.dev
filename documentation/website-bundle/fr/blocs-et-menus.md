# Blocs, bannière et menus

[Sommaire](README.md)

Le contenu d'une page est fait de blocs. Créer les composants, leurs champs et leurs templates est expliqué dans [content-block-bundle](../../content-block-bundle/fr/README.md). Cette page dit ce que website-bundle y ajoute.

## Les zones d'une page

Chaque page a une zone `master`, son contenu principal. Ajoutez les vôtres ici, et non dans la configuration de content-block-bundle :

```yaml
# config/packages/austral_website.yaml
austral_website:
    page_areas:
        hero: { containers: [hero-banner], max: 1, auto: hero-banner }
        sidebar: { label: Colonne de droite }
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `label` | Nom de la zone | Titre dans le formulaire : un texte, ou une clé du domaine de traduction `austral` |
| `containers` | `[]`, tous | Clés des conteneurs acceptés |
| `max` | Pas de limite | Nombre de conteneurs |
| `auto` | Aucun | Conteneur ajouté d'office. Il ne peut être ni supprimé, ni déplacé, seulement désactivé |

Chaque zone a son éditeur dans le formulaire de la page, dans l'ordre de la configuration, avant le contenu. Affichez-la où vous voulez :

```twig
<aside>{{ austral_content_block(currentPage, 'sidebar') }}</aside>
```

Une zone vide n'affiche rien. Les blocs sont propres à chaque langue.

## La bannière

C'est le grand titre en haut de la page. Avec la recette Flex, elle est déjà là. Sinon :

1. Ajoutez la zone `hero` ci-dessus.

2. Créez le composant, une seule fois :

   ```bash
   php bin/console austral:website:hero-banner
   ```

3. Affichez-la :

   ```twig
   {% set hero %}{{ austral_content_block(currentPage, 'hero') }}{% endset %}
   {{ hero }}
   {% if hero is empty %}<h1>{{ currentPage.refH1OrDefault }}</h1>{% endif %}
   ```

> Gardez la forme `{% set hero %}…{% endset %}`. Avec `{% set hero = austral_content_block(…) %}`, Twig affiche le code HTML au lieu de la bannière.

La commande peut être lancée à chaque déploiement : elle ne modifie jamais un composant existant.

### D'où vient son contenu

| Élément | Source |
|---------|--------|
| Titre `<h1>` | « Titre H1 » de la page, sinon son nom |
| Texte | Résumé de la page, ou le texte de la bannière si « Remplacer le résumé de la page » est coché |
| Image | Celle de la page, avec ses recadrages pour ordinateur, tablette et téléphone |
| Surtitre, sous-titre, boutons (3 au plus) | La bannière |

Le contributeur peut remplacer l'image par une autre image, une vidéo, une page intégrée, ou rien. Il règle aussi l'alignement et la position du média. Des blocs de catégorie `text` peuvent être ajoutés dessous.

Les champs et les choix se modifient dans « Éditeurs de composant ».

### Son apparence

Le bundle donne du HTML sans style :

```html
<section class="hero-banner media-page-image align-left media_position-full">
  <div class="hero-banner-media">…</div>
  <div class="hero-banner-content">
    <h1 class="hero-banner-title">Recettes</h1>
    <p class="hero-banner-text">Nos recettes de saison</p>
  </div>
</section>
```

| Réglage | Classes |
|---------|---------|
| Média | `media-page-image`, `media-image`, `media-video`, `media-embed`, `media-none` |
| Alignement | `align-left`, `align-center`, `align-right` |
| Position du média | `media_position-full`, `-left`, `-right`, `-top`, `-bottom` |

Écrivez le CSS de ces classes, ou copiez le template dans `templates/bundles/AustralWebsiteBundle/content-block/hero-banner/hero-banner.html.twig`. Il a quatre blocs Twig : `media`, `title`, `text` et `buttons`.

Vos entités peuvent avoir la même bannière : [Étendre](etendre.md#la-bannière-dune-recette).

## Les menus

Un menu est une **navigation** de content-block-bundle : les contributeurs choisissent les liens et leur ordre.

```twig
<header>{{ austral_navigation('header') }}</header>
<footer>{{ austral_library('footer') }}</footer>
```

`austral_library()` affiche un fragment réutilisable, comme le bas de page. La création des deux est décrite dans [Bibliothèques et navigations](../../content-block-bundle/fr/bibliotheques-et-navigations.md).

website-bundle ajoute les pages au sélecteur de liens, en arbre, avec un groupe par site et une recherche. Un lien suit la page : si son adresse change, le menu est à jour.

### Lister les sous-pages

Pour un menu construit à partir de l'arbre :

```twig
{% set subPages = currentPage.children|filter(page => page.urlParameter and page.urlParameter.published) %}
{% if subPages is not empty %}
  <ul>
    {% for page in subPages %}
      <li><a href="{{ austral_path(page) }}">{{ page.name }}</a></li>
    {% endfor %}
  </ul>
{% endif %}
```

> Gardez le filtre : `children` contient aussi les brouillons et les pages désactivées.

`currentPage.homepage` donne l'accueil au-dessus de la page. Ces propriétés existent sur une page, pas sur une entité du projet.
