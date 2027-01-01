# Cropping

[Contents](README.md)

A wide photo suits a computer, less so a phone. Cropping lets you choose, in the back office, an area of the image for each use. The original is kept.

## Prepare the entity

Add the `CropperInterface` interface, the `EntityFileCropperTrait` trait and the `Croppers` attribute:

```php
use Austral\Contracts\File\CropperInterface;
use Austral\Contracts\File\FileInterface;
use Austral\EntityFileBundle\Attribute as AustralFile;
use Austral\EntityFileBundle\Entity\Traits\EntityFileCropperTrait;
use Austral\EntityFileBundle\Entity\Traits\EntityFileTrait;

class Photo extends Entity implements FileInterface, CropperInterface
{
  use EntityFileTrait;
  use EntityFileCropperTrait;

  #[AustralFile\UploadParameters(configName: 'default_image')]
  #[AustralFile\Croppers(['desktop', 'mobile'])]
  #[ORM\Column(name: 'image', type: 'string', length: 255, nullable: true)]
  protected ?string $image = null;
}
```

The trait adds a `cropper_data` column (JSON), shared by all the fields of the entity: create the migration.

> The trait without the interface causes an error when the entities are loaded. This is on purpose: otherwise the crops would be lost without a message.

## The crops available

`desktop`, `tablet` and `mobile` already exist, without fixed proportions. Set them in the configuration, or add your own:

```yaml
austral_entity_file:
    cropper:
        desktop:    { ratio: '16/9' }
        square:     { name: square, picto: austral-picto/crop, ratio: '1/1' }
```

| Key | Role |
|-----|------|
| `name` | Name of the crop. Its text is the translation `cropper.square.name`, `austral` domain |
| `picto` | Icon shown, `<library>/<name>`. A `#[Cropper]` of an entity without an icon takes the one of the configuration that has the same key |
| `ratio` | Fixed proportions. Missing: free frame |

An unknown name in `Croppers` causes an error that quotes it.

For a crop specific to a single field, declare it on the spot:

```php
#[AustralFile\Croppers([
  'desktop',
  new AustralFile\Cropper(name: 'favicon', ratio: '1/1'),
])]
```

## Crop in the back office

Below the image, a small preview shows the result of each crop. A click opens the dialog of the field, with one tab per crop:

- move and zoom the image with the mouse, or with the keyboard using the arrows, `+` and `-`;
- without `ratio`, choose the proportions: free, original, 1:1, 2:3, 3:4 or 16:9;
- a new image erases the crops of the old one.

An SVG file cannot be cropped.

## Show a crop

Put its name instead of `'original'`:

```twig
<picture>
  <source media="(max-width: 600px)" srcset="{{ image(photo, 'image', 'mobile', 'resize', 600) }}">
  <img src="{{ image(photo, 'image', 'desktop', 'resize', 1200) }}" alt="{{ photo.imageAlt }}">
</picture>
```

- If the image has not been cropped yet, the original is shown.
- With a crop, the mode is always `resize` (or one of its variants).

## On the disk

The crop is stored next to the original, with `__CROP__` and its name:

```
public/uploads/photo/image/
├── cafe-by-the-sea__UNIQID__9f2c41d07be8a356.jpg
└── cafe-by-the-sea__UNIQID__9f2c41d07be8a356__CROP__desktop.jpg
```

It is deleted with the original. If it is missing, it is created again from the data of the `cropper_data` column.

## A translated entity

With entity-translate-bundle, each language can have its crop. The main entity uses `Austral\EntityFileBundle\Bridge\EntityTranslate\Entity\Traits\EntityFileCropperTranslateMasterTrait`, and the translation class uses `EntityFileCropperTrait`. Both must implement `CropperInterface`.
