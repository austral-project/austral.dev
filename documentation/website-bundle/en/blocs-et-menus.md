# Blocks, hero banner and menus

[Contents](README.md)

The content of a page is made of blocks. Creating the components, their fields and their templates is explained in [content-block-bundle](../../content-block-bundle/en/README.md). This page says what website-bundle adds to it.

## The areas of a page

Each page has a `master` area, its main content. Add yours here, and not in the configuration of content-block-bundle:

```yaml
# config/packages/austral_website.yaml
austral_website:
    page_areas:
        hero: { containers: [hero-banner], max: 1, auto: hero-banner }
        sidebar: { label: Right column }
```

| Option | Default | Role |
|--------|------------|------|
| `label` | Name of the area | Title in the form: a text, or a key of the translation domain `austral` |
| `containers` | `[]`, all | Keynames of the containers accepted |
| `max` | No limit | Number of containers |
| `auto` | None | Container added automatically. It can be neither deleted, nor moved, only disabled |

Each area has its editor in the form of the page, in the order of the configuration, before the content. Show it wherever you want:

```twig
<aside>{{ austral_content_block(currentPage, 'sidebar') }}</aside>
```

An empty area shows nothing. The blocks are specific to each language.

## The hero banner

It is the large title at the top of the page. With the Flex recipe, it is already there. Otherwise:

1. Add the `hero` area above.

2. Create the component, only once:

   ```bash
   php bin/console austral:website:hero-banner
   ```

3. Show it:

   ```twig
   {% set hero %}{{ austral_content_block(currentPage, 'hero') }}{% endset %}
   {{ hero }}
   {% if hero is empty %}<h1>{{ currentPage.refH1OrDefault }}</h1>{% endif %}
   ```

> Keep the form `{% set hero %}…{% endset %}`. With `{% set hero = austral_content_block(…) %}`, Twig shows the HTML code instead of the hero banner.

The command can be run at each deployment: it never changes an existing component.

### Where its content comes from

| Element | Source |
|---------|--------|
| `<h1>` title | "H1 title" of the page, otherwise its name |
| Text | Summary of the page, or the text of the hero banner if "Replace the summary of the page" is ticked |
| Image | The one of the page, with its crops for computer, tablet and phone |
| Overtitle, subtitle, buttons (3 at most) | The hero banner |

The editor can replace the image with another image, a video, an embedded page, or nothing. They also set the alignment and the position of the media. Blocks of the `text` category can be added below.

The fields and the choices are changed in "Component editors".

### Its appearance

The bundle gives HTML without style:

```html
<section class="hero-banner media-page-image align-left media_position-full">
  <div class="hero-banner-media">…</div>
  <div class="hero-banner-content">
    <h1 class="hero-banner-title">Recipes</h1>
    <p class="hero-banner-text">Our seasonal recipes</p>
  </div>
</section>
```

| Setting | Classes |
|---------|---------|
| Media | `media-page-image`, `media-image`, `media-video`, `media-embed`, `media-none` |
| Alignment | `align-left`, `align-center`, `align-right` |
| Position of the media | `media_position-full`, `-left`, `-right`, `-top`, `-bottom` |

Write the CSS of these classes, or copy the template to `templates/bundles/AustralWebsiteBundle/content-block/hero-banner/hero-banner.html.twig`. It has four Twig blocks: `media`, `title`, `text` and `buttons`.

Your entities can have the same hero banner: [Extend](etendre.md#the-hero-banner-of-a-recipe).

## The menus

A menu is a **navigation** of content-block-bundle: the editors choose the links and their order.

```twig
<header>{{ austral_navigation('header') }}</header>
<footer>{{ austral_library('footer') }}</footer>
```

`austral_library()` shows a reusable fragment, such as the bottom of the page. Creating both is described in [Libraries and navigations](../../content-block-bundle/en/bibliotheques-et-navigations.md).

website-bundle adds the pages to the link selector, as a tree, with one group per site and a search. A link follows the page: if its address changes, the menu is up to date.

### List the subpages

For a menu built from the tree:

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

> Keep the filter: `children` also contains the drafts and the disabled pages.

`currentPage.homepage` gives the homepage above the page. These properties exist on a page, not on an entity of the project.
