# Libraries

[Contents](README.md)

| You want | Solution |
|-------------|----------|
| Icons delivered with the code | [A folder of SVG files](#add-a-folder-of-svg-files) |
| Change an icon of Austral | [Replace it](#replace-an-icon-of-austral) |
| Icons added without a developer | [The back office](#the-icons-of-the-back-office) |
| Icons from elsewhere | [A source in PHP](#a-source-in-php) |

## Add a folder of SVG files

```yaml
# config/packages/austral_graphic_items.yaml
austral_graphic_items:
    extend_libraries_picto:
        kitchen:
            path: assets/kitchen
```

`assets/kitchen/whisk.svg` becomes `kitchen/whisk`.

- `path` always starts from the folder of the project.
- The subfolders and the other formats are ignored.
- The name contains letters, digits, `_` and `-`. `austral-picto`, `simple-icons` and `custom` are reserved.
- The title comes from the file: `rolling-pin.svg` is called "Rolling Pin".

> The content of these files is written as it is in the page. Only put safe SVG files there, never those sent by visitors.

### After you add a file

The list of the files is cached. Clear it after an addition or a change:

```bash
php bin/console cache:clear
```

The browser then receives the new list the next time the page is loaded.

## Replace an icon of Austral

Declare a folder in design-bundle and put a file of the same name in it:

```yaml
# config/packages/austral_design.yaml
austral_design:
    picto:
        paths: ['%kernel.project_dir%/assets/svg']
```

`assets/svg/austral-picto/cog.svg` replaces `austral-picto/cog` everywhere. A new file in this folder adds an icon. See [the icons of design-bundle](../../design-bundle/en/theme.md#icons).

## The brand logos

The name is the one of the file in `vendor/simple-icons/simple-icons/icons/`: `simple-icons/facebook`, `simple-icons/dotnet`.

An update of the package can remove a brand. Its logo is then no longer shown, without an error.

## The icons of the back office

The **Config** menu has two modules:

| Module | Address | Content |
|--------|---------|---------|
| Graphic Items | `config/graphic-item` | Name, category, file |
| Graphic Items Category | `config/graphic-item-category` | Name, order by drag and drop |

The categories arrange the icons in the selection dialog. An icon without a category goes to "Custom". A new category is placed at the end.

Deleting a category keeps its icons: they no longer have a category.

### The keyname

The first save creates the keyname from the name: "Blue whisk" gives `custom/blue-whisk`. Changing the name afterwards does not change the keyname. Only a root user sees and changes this field, in "Developer configuration".

A keyname is unique. If it is already taken:

| Situation | Result |
|-----------|----------|
| New icon of the same name | `blue-whisk-2`, then `blue-whisk-3`… |
| "Duplicate" button | The same for the copy |
| Keyname typed by a root user | The form is refused, with a message |

> Two icons that already had the same keyname keep it, and only one of them is shown. Have one of them changed by a root user. An icon created by your code is not checked: use `freeKeyname()` of the [entity manager](reference.md#services).

Changing a keyname or deleting an icon does not update the pages that use it: they no longer show anything there.

### The file

SVG, JPEG, PNG or GIF, up to 10 MB. Prefer an SVG: it follows the color of the theme. An icon without a file appears nowhere.

An SVG is checked twice:

1. when it is sent, a file with a script or another dangerous element is refused;
2. when it is shown, only the known drawing elements and attributes are kept. The `<style>` tags, the images and the external links are removed. So give the colors in the attributes (`fill="…"`).

A `style` attribute only keeps the drawing properties: `fill`, `stroke`, `opacity`, `font-size`… The SVG files of Illustrator, Figma and Inkscape are therefore preserved, but a `position: fixed` is removed.

To change the maximum size:

```yaml
# config/packages/austral_entity_file.yaml
austral_entity_file:
    uploads:
        graphic_items_picto:
            size: { max: '2M' }
```

An SVG of more than 10 MB is always refused, even with a higher limit.

### Remove the modules

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        config:
            children:
                item: { enabled: false }
                item_category: { enabled: false }
```

## A source in PHP

> Section for the authors of bundles and the projects that have another source of icons.

A source gives a whole library. Each icon needs a file that can be read on the server.

```php
<?php

declare(strict_types=1);

namespace App\Picto;

use Austral\GraphicItemsBundle\Model\Picto;
use Austral\GraphicItemsBundle\Model\PictoGroup;
use Austral\GraphicItemsBundle\Source\PictoSourceInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AutoconfigureTag('austral.graphic_items.picto_source', ['priority' => 50])]
final class LevelPictoSource implements PictoSourceInterface
{
  private const array LEVELS = ['easy' => 'Facile', 'hard' => 'Difficile'];

  public function __construct(
    #[Autowire('%kernel.project_dir%/assets/levels')]
    private readonly string $folder,
  ) {
  }

  public function getName(): string
  {
    return 'level';
  }

  public function all(): array
  {
    $pictos = [];
    foreach (self::LEVELS as $name => $title)
    {
      $pictos["level/{$name}"] = Picto::create("level/{$name}")
        ->setCategory('level')
        ->setTitle($title)
        ->setPath("{$this->folder}/{$name}.svg")
        ->setIsSVG(true);
    }

    return $pictos;
  }

  public function get(string $keyname): ?Picto
  {
    return $this->all()[$keyname] ?? null;
  }

  public function groups(): array
  {
    return [new PictoGroup('level', 'Niveaux', false, $this->all())];
  }
}
```

`groups()` prepares the selection dialog. The third argument of `PictoGroup` is `true` when the title is a key to translate, in the `austral` domain.

Then add its address to the selection dialog:

```yaml
# config/packages/austral_design.yaml
austral_design:
    picto:
        sources: ['/graphic-items/libraries/level.json']
```

This SVG is not cleaned: it is up to the source to guarantee it. If two sources have the same name, the one with the highest priority wins.
