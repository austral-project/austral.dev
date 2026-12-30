# Colors, theme and icons

[Contents](README.md)

The theme is a set of CSS variables. You change the variables, not the styles of the components.

## The colors

| Variable | Role |
|----------|------|
| `--base-10` to `--base-900` | Grays |
| `--color-1-…` | Black and its shades: `primary` buttons in light mode |
| `--color-2-…` | Main color |
| `--color-3-…` | Green, success |
| `--color-4-…` | Yellow, warning |
| `--color-5-…` | Red, error |
| `--color-6-…` | Blue, information |
| `--color-7-…` | Purple, highlight |
| `--neutral-light`, `--neutral-dark` | Background and text |

Each color has eleven shades: `10`, `50`, then `100` to `900`. Three shortcuts name the most useful ones: `-lg` (light), `-md` (medium) and `-sg` (strong).

## Change the colors

Copy the file of the bundle to your project, at the same path, then change it:

```bash
mkdir -p assets/theme/colors
cp vendor/austral/design-bundle/assets/styles/theme/colors/lightmode.scss assets/theme/colors/
```

```scss
// assets/theme/colors/lightmode.scss
$color-2-400: rgb(178, 58, 72);
```

Your file **replaces** the one of the bundle: keep all its variables. Then run Encore again.

| File of `assets/theme` | Content |
|---------------------------|---------|
| `colors/lightmode.scss`, `colors/darkmode.scss` | Colors of the light and dark modes |
| `atoms/main.scss` | Fonts, rounded corners, opacities, spacing |
| `atoms/desktop.scss`, `atoms/mobile.scss` | Margins and text sizes by screen |
| `section/primary.scss`, `section/secondary.scss` | Colors of the sections and settings of the components |

> Redefining `--color-2-400` in a simple CSS file is not enough: `--color-2-md` keeps the old value, calculated during the build. For a color, use the file of the theme.

## Dark mode

It depends on a class on `body`:

| Class | Effect |
|--------|-------|
| none | Light mode |
| `dark` | Dark mode |
| `auto` | Follows the system of the visitor, even if it changes during the visit |

`auto` needs the JavaScript of the bundle. If you change `lightmode.scss`, think of `darkmode.scss`: it has its own values.

## Sections

A section changes the background and the colors of everything it contains:

```twig
<section class="section-theme-secondary">
  <twig:Austral:Title value="Ingredients"/>
</section>
```

- `section-theme-primary`: light background, without padding. It is also the setting of the page.
- `section-theme-secondary`: colored background, with padding.

In your styles, read these variables: they adapt to the section and to the dark mode.

| Variable | Use |
|----------|-------|
| `--content-title-color`, `--content-text-color`, `--content-description-color` | Texts |
| `--content-link`, `--content-link-hover` | Links |
| `--content-border-color` | Borders |
| `--section-background-color`, `--section-highlight-color` | Background, highlight |
| `--section-color-1-md`… | Colors in the section |

## Write your styles

```scss
// assets/app.scss
@use "@austral/design/styles/mixin/flex" as flex;
@use "@austral/design/styles/config/config" as config;

.recipe-card {
  @include flex.display();
  @include flex.direction(column);
  gap: var(--margin-sm);
  padding: var(--margin-md);
  border: 1px solid var(--content-border-color);
  border-radius: var(--radius-md);

  @media #{config.$media-desktop-max} {
    padding: var(--margin-sm);
  }
}
```

- Margins: `--margin-4xs` to `--margin-3xl`. They change with the screen.
- Texts: classes `font-1-2xs` to `font-1-3xl`.
- Mobile: `config.$media-desktop-max`, up to 1024 px. Above: `config.$media-desktop-min`.
- Write your sizes in `rem`: `1rem` is about 10 px (from 9 to 13 px). It varies with the width of the screen and the setting of the browser.
- Mixins: `mixin/flex`, `mixin/grid`, `mixin/global`.

## Change a component

Each component reads variables, with its default value. Only give the one that changes:

```css
.recipe-page {
  --title-lg-gap: 2rem;
  --button-solid-secondary-background-color: var(--color-3-600);
}
```

| Element | Name of the variable |
|---------|--------------------|
| Button | `--button-<theme>-<color>-<property>` |
| Field | `--form-<type>-<property>` |
| Others | `--<component>-<variant>-<property>`, with `default` for every variant |

Add `-hover`, `-focus`, `-disable`, `-checked` or `-error` for a state. The list is in the Storybook page of the component, and at the top of its SCSS file, in `assets/components/`.

For the whole site, write the variable in your copy of `section/primary.scss` instead, without the two dashes: `$title-lg-gap: 2rem;`.

## Icons

```twig
<twig:Austral:Picto name="austral-picto/book" size="sm"/>
```

The name is the path of the SVG file, without extension. The bundle provides more than 450 of them in `assets/svg/austral-picto/`. Its color is set with `--picto-default-svg-color`, on a parent element.

### Add your own

```yaml
# config/packages/austral_design.yaml
austral_design:
  picto:
    paths: ['%kernel.project_dir%/assets/svg']
```

`assets/svg/recipe/pan.svg` is shown with `name="recipe/pan"`. Your folders come first: `assets/svg/austral-picto/check.svg` replaces the icon of the bundle.

An unknown name shows the default icon (`austral-picto/circle-help`), without an error.

> The content of the file is written in the page. An SVG file can contain a script: only put safe files there, never those uploaded by visitors.

### Icons that are not files

```php
<?php

declare(strict_types=1);

namespace App\Picto;

use Austral\DesignBundle\Picto\PictoProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(PictoProviderInterface::TAG)]
final class LevelPictoProvider implements PictoProviderInterface
{
  public function find(string $name): ?string
  {
    return match ($name)
    {
      'level/easy' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="6"/></svg>',
      default => null,
    };
  }
}
```

The provider is asked after the files. It returns HTML shown as it is: it has to clean it.

### Choose an icon in a form

`Austral:Form:Fields:Picto` opens a dialog with all the icons of the bundle. To add a library to it, give the address of a JSON file:

```yaml
austral_design:
  picto:
    sources: ['/pictos.json']
```

```json
{
  "recipe/pan": {
    "keyname": "recipe/pan",
    "category": "recipe",
    "categoryEntitled": "Cuisine",
    "source": "<svg viewBox=\"0 0 24 24\"><circle cx=\"12\" cy=\"12\" r=\"10\"/></svg>"
  }
}
```

`url` replaces `source` for an image. This file is used for the choice; the display always goes through your folders or a provider.
