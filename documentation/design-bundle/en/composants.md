# Twig components

[Contents](README.md)

## Write a component

```twig
<twig:Austral:Button entitled="Enregistrer" theme="outline" color="secondary"/>
```

- A simple attribute receives a text: `entitled="Save"`.
- An expression is written between braces: `disabled="{{ true }}"`, `items="{{ [...] }}"`.
- An attribute that the component does not know (`id`, `class`, `data-*`, `aria-*`) goes on its tag.
- A block receives content:

```twig
<twig:Austral:Button entitled="Voir" href="{{ path('app_recipe_show', {id: recipe.id}) }}">
  <twig:block name="picto"><twig:Austral:Picto name="austral-picto/eye"/></twig:block>
</twig:Austral:Button>
```

A refused value (`size="huge"`) throws an exception that lists the allowed values.

> `Austral:Title` and `Austral:Text` show the HTML received, without escaping it. For a text typed by someone, write `value="{{ recipe.title|e }}"`. See [CSP and accessibility](csp-et-accessibilite.md#escape-the-texts).

## Catalog

### Act

| Component | Use | Main properties | Blocks |
|-----------|-------|------------------------|-------|
| `Austral:Button` | Link or button | `entitled`, `href`, `htmlTag`, `theme`, `color`, `size` | `picto`, `pictoRight` |
| `Austral:Buttons` | Align buttons | `theme` (`left`, `center`, `right`, `full`), `direction` (`row`, `columns`) | `buttons` |
| `Austral:SelectStatus` | Show and change a status | `id`, `choices`, `method`, `token` | |
| `Austral:Tiles` | Tiles: links or choices | `tiles`, `size`, `theme`, `htmlTag` | |

### Navigate

| Component | Use | Main properties |
|-----------|-------|------------------------|
| `Austral:Navigation` | Menu and sub-menus | `items`: `entitled`, `keyname`, `url`, `picto`, `current`, `open`, `children`; `maxLevel` |
| `Austral:Breadcrumb` | Breadcrumb, the first item is a house | `items`: `entitled`, `url` |
| `Austral:Pagination` | Pages of a list | `currentPage`, `totalPages`, `path` (name of the route), `pathParameters` |

### Present

| Component | Use | Main properties | Blocks |
|-----------|-------|------------------------|-------|
| `Austral:Headband` | Title bar of the page | `title`, `subTitle`, `picto`, `backUrl`, `sticky` | `actions`, `bottom` |
| `Austral:Title` | Title | `value`, `htmlTag`, `size` (`3xs` to `xl`), `text` | `before`, `after`, `link` |
| `Austral:Text` | Text | `value`, `wysiwyg`, `size` | `content` |
| `Austral:Card` | Card, collapsible if needed | `id`, `title`, `collapsible`, `open` | `header`, `actions`, `content` |
| `Austral:Details` | Rows of label and value | `title`, `items` | |
| `Austral:Status` | Status badge | `status`, `value` | |
| `Austral:LabeledStatus` | A label and its status, in the same frame | `label`, `href` | `content` |
| `Austral:Tag` | Tag | `value`, `size`, `color` | `picto` |
| `Austral:Picture` | Image, with its versions by screen size | `original`, `alt`, `sources`, `lazyLoading` | |
| `Austral:Avatar` | Photo or initials | `image`, `initial`, `name`, `size`, `backgroundColor` (`#rgb` or `#rrggbb`, otherwise the color of the theme) | |
| `Austral:Picto` | SVG icon | `name`, `size` | |
| `Austral:Spacer` | Vertical space | `size` | |

### Open

| Component | Use | Main properties | Blocks |
|-----------|-------|------------------------|-------|
| `Austral:Modal` | Dialog | `modalId`, `theme` (`center`, `left`, `right`, `full`), `open`, `dismissible` | `top`, `content` |
| `Austral:Aside` | Side panel | `id`, `title`, `position`, `docked` | `header`, `content`, `footer` |

Opening them takes a little JavaScript, already written: [Dialogs and panels](javascript.md#dialogs-and-panels).

### Forms, lists and filters

| Component | Use |
|-----------|-------|
| `Austral:Form` | A whole form, from its view |
| `Austral:Form:Fieldset`, `Austral:Form:Row`, `Austral:Form:Label` | Block, row and label |
| `Austral:Form:Fields:Input`, `Textarea`, `Select`, `Toggle`, `Switcher`, `ChoiceList` | Simple fields |
| `Austral:Form:Fields:Upload`, `Picto`, `Picker`, `Collection`, `CollectionEntry` | Advanced fields |
| `Austral:List`, `Austral:Filter` | View of list-bundle, view of filter-bundle |

`Austral:Form:Fields:EntityModal` and `Austral:Form:Fields:PictoSelector` are added by the others: do not write them.

See [Forms, lists and filters](formulaires-et-listes.md).

## The button

| Property | Values | Default |
|-----------|---------|------------|
| `htmlTag` | `a`, `button`, `span` | `a` |
| `type` | `button`, `submit` | `button` |
| `theme` | `solid`, `outline`, `soft`, `ghost`, `link` | `solid` |
| `color` | `primary`, `secondary`, `tertiary` (danger) | `primary` |
| `size` | `xs`, `sm`, `md`, `lg` | `md` |
| `full`, `hideEntitled`, `disabled`, `isCurrent` | `true`, `false` | `false` |
| `isInternal` | `true`, `false` | `true` |

```twig
{# Submit a form #}
<twig:Austral:Button htmlTag="button" type="submit" entitled="Enregistrer"/>

{# New tab: rel="noopener" is added #}
<twig:Austral:Button entitled="Site" href="https://example.com" target="_blank"/>

{# File to download, another site in the same tab #}
<twig:Austral:Button entitled="Imprimer" href="{{ path('app_recipe_pdf', {id: recipe.id}) }}" isInternal="{{ false }}"/>

{# Icon alone: entitled is still read by screen readers #}
<twig:Austral:Button entitled="Modifier" hideEntitled="{{ true }}" theme="ghost" href="{{ path('app_recipe_edit', {id: recipe.id}) }}">
  <twig:block name="picto"><twig:Austral:Picto name="austral-picto/edit"/></twig:block>
</twig:Austral:Button>
```

> An internal link is loaded in AJAX. Set `isInternal="{{ false }}"` for a file, a logout or another site.

With `isCurrent`, the button becomes a `span` and receives the class `current`, in addition to yours.

## A few examples

```twig
<twig:Austral:Buttons theme="right">
  <twig:block name="buttons">
    <twig:Austral:Button entitled="Annuler" theme="outline" href="{{ path('app_recipe_list') }}"/>
    <twig:Austral:Button entitled="Supprimer" color="tertiary" htmlTag="button"/>
  </twig:block>
</twig:Austral:Buttons>

<twig:Austral:Navigation items="{{ [
  {entitled: 'Starters', keyname: 'starters', url: '/starters'},
  {entitled: 'Plats', keyname: 'mains', url: '/plats', open: true, children: [
    {entitled: 'Tartes', keyname: 'pies', url: '/tartes', current: true},
  ]},
] }}"/>

<twig:Austral:Card id="steps" title="Steps" collapsible="{{ true }}" open="{{ false }}">
  <twig:block name="content"><p>Preheat the oven.</p></twig:block>
</twig:Austral:Card>

<twig:Austral:SelectStatus id="recipe-status" method="post" token="{{ csrf_token('recipe_status') }}" choices="{{ [
  {label: 'Brouillon', value: 'draft', status: 'neutral', current: true},
  {label: 'Published', value: 'published', status: 'success', url: '/recipes/12/status/published', confirm: true},
] }}"/>

<twig:Austral:Tiles size="lg" theme="outline" tiles="{{ [
  {entitled: 'Recipes', url: '/recipes', picto: 'austral-picto/book', text: 'Every recipe, by season.'},
  {entitled: 'Chefs', url: '/chefs', picto: 'austral-picto/user', text: 'Those who wrote them.'},
] }}"/>

<twig:Austral:LabeledStatus label="Build">
  <twig:Austral:Status status="success" value="Passed"/>
</twig:Austral:LabeledStatus>

<twig:Austral:Picture original="/images/pie.webp" alt="Apple pie" sources="{{ [
  {media: '(max-width: 640px)', srcset: '/images/tarte-640.webp'},
] }}"/>
```

- The statuses are always `success`, `warning`, `error`, `info` and `neutral`.
- In a tile, `text` is a short description below the title, and `value` a number above it: `{entitled: 'Recipes', value: 128}`. A tile without `url` is neither a link nor a button.
- `keyname` identifies a sub-menu: it is required with `children`, and unique in the page.
- The texts of the menu and of the breadcrumb go through the translation, `austral` domain. A text without a translation is shown as it is.
- `Austral:SelectStatus` sends in GET by default. To change data, always set `method="post"` and a token.
- `additional` adds a text on the right of the button, in capital letters. For a path or a code, keep its lowercase letters with `additionalUppercase="{{ false }}"`.
- `Austral:Buttons` also accepts a `children` list: `entitled`, `href`, `htmlTag`, `theme`, `color`, `picto`… For other attributes (`data-*`, `id`), use the `buttons` block.

## Change the HTML of a component

Copy its template to your project, at the same path:

| Component | File of the project, in `templates/bundles/AustralDesignBundle/` |
|-----------|------------------------------------------------------------------|
| `Austral:Tag` | `components/tag/tag.html.twig` |
| `Austral:Buttons` | `components/button/buttons.html.twig` |
| `Austral:Form:Fields:ChoiceList` | `components/form/fields/choice-list.html.twig` |

Keep the `data-*` and `aria-*` attributes: the JavaScript reads them. For the look alone, change a [variable](theme.md#change-a-component) instead.

## Default sizes and colors

They are in a parameter of the container. Your value replaces the **whole** parameter: copy all its keys, given in the [reference](reference.md#default-values-of-the-components).

## Storybook

All the properties, all the states and examples of each component are in the stories of the bundle, folder `storybook/`:

| Folder | Content |
|---------|---------|
| `Guides` | Installation, settings, events |
| `Guidelines` | Colors, fonts, icons, illustrations |
| `Components` | One page per component: properties, blocks, attributes, variables |

The bundle provides these stories, not the Storybook application. Without it, read the `.mdx` files: they are texts.

To show them in a project, you need:

1. a Storybook configuration (`.storybook/`) that reads `vendor/austral/design-bundle/storybook`, with the npm package `@sensiolabs/storybook-symfony-webpack5`: the stories import it to show the Twig components through Symfony;
2. the lists of colors, fonts, icons and illustrations. The stories read them in `assets/export/`, at the root of the project. Write them with `configureAustralDesign(Encore, { exports: true })`.

Do not open Storybook in production.
