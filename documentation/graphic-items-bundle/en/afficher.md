# Show an icon

[Contents](README.md)

## With Twig

```twig
<twig:Austral:GraphicItem keyname="austral-picto/cog"/>
<twig:Austral:GraphicItem keyname="{{ recipe.picto }}" size="lg" theme="stroke" class="recipe-picto"/>
```

| Option | Default | Role |
|--------|------------|------|
| `keyname` | `null` | Name of the icon, `<library>/<name>` |
| `size` | `md` | `sm`, `md` or `lg` |
| `theme` | `fill` | `fill` colors the surfaces, `stroke` the lines, `all` both |
| `class` | `null` | CSS classes added |
| `alt` | `null` | Alternative text, for an image only. `null`: the one typed in the back office |
| `titleRemove` | `true` | Removes the `<title>` of the SVG |
| `idReplace` | `true` | Makes the `id` of the SVG unique, to show the same icon twice |

An unknown value for `size` or `theme` throws an error. An empty or unknown name shows nothing.

A boolean is written with a colon: `:titleRemove="false"`.

### The HTML produced

An SVG is written in the page:

```html
<span class="picto fill size-md graphic-item recipe-picto">
  <svg aria-hidden="true" class="picto-item-svg category-kitchen" viewBox="0 0 24 24">…</svg>
</span>
```

An icon of the back office that is not an SVG becomes an image:

```html
<img src="/graphic-items/icons/custom/photo.svg" alt="Texte" class="graphic-item category-custom">
```

The address always ends with `.svg`, even for a PNG: the type sent to the browser is the right one.

The other HTML attributes (`id`, `data-…`) are only kept on the image.

### An icon that has a meaning

The SVG is hidden from screen readers. If the icon is alone, add a text:

```twig
<a href="{{ url }}" aria-label="GitHub">
  <twig:Austral:GraphicItem keyname="simple-icons/github"/>
</a>
```

An image (PNG, JPEG, GIF) takes the alternative text typed in the back office. Another `alt` replaces it, and `alt=""` marks a decorative icon.

## The colors

An icon takes **a single color**, the one of the theme. Change it with a CSS variable, on a parent element:

```css
.recipe-header {
  --picto-default-svg-color: #b3541e;
}
```

A logo of `simple-icons` keeps the color of its brand.

To keep the colors of an SVG that has several, show its file in an image:

```twig
<img src="{{ path('austral_graphic_items_icon', {keyname: 'kitchen/whisk'}) }}" alt="Whisk" width="48">
```

## With PHP

```php
use Austral\GraphicItemsBundle\Services\GraphicItemRenderer;

public function __construct(private readonly GraphicItemRenderer $graphicItemRenderer)
{
}

$html = $this->graphicItemRenderer->render('kitchen/whisk', ['size' => 'sm']);
```

The second argument receives the options of the component. An empty or unknown name gives an empty string.

To read the icons without showing them:

```php
use Austral\GraphicItemsBundle\Services\GraphicItemManagement;

$picto = $this->graphicItemManagement->getPicto('simple-icons/github');
$picto?->getTitle();   // GitHub
$picto?->getHexa();    // 181717
```

See the [methods](reference.md#graphicitemmanagement).

## With `Austral:Picto`

The component of design-bundle also knows all these libraries. You can therefore write their names wherever Austral expects an icon (button, menu, title):

```twig
<twig:Austral:Picto name="kitchen/whisk" size="sm"/>
```

| | `Austral:GraphicItem` | `Austral:Picto` |
|---|-----------------------|-----------------|
| Unknown name | Nothing | Default icon (`austral-picto/circle-help`) |
| Default `theme` | `fill` | `stroke` |
| Use | An icon chosen by a person | An icon written in the code |

## The address of a file

| Address | Content |
|---------|---------|
| `/graphic-items/icons/kitchen/whisk.svg` | One icon |
| `/graphic-items/icons.svg` | All the icons in a single SVG, except those of the back office. Each one is a `<g>` whose `id` is the name |

These addresses are public and can be read from another site. The second file is heavy: it also contains all the logos of `simple-icons`.

The browser keeps these files, but asks each time whether they have changed. An image replaced in the back office is therefore seen right away.
