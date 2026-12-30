# File fields

[Contents](README.md)

A file field is a `string` property that has at least one attribute of the bundle. This page describes these attributes.

```php
use Austral\EntityFileBundle\Attribute as AustralFile;
```

| Attribute | Role |
|----------|------|
| `UploadParameters` | Upload rule, required field, public or private |
| `ImageSize` | Accepted dimensions |
| `Croppers` | [Crops](recadrage.md) offered |
| `Path` | Another storage folder |

Without `UploadParameters`, the field follows the `default_image` rule.

## `UploadParameters`

```php
#[AustralFile\UploadParameters(
  configName: 'default_image',
  isRequired: true,
  virtualNameField: 'imageName',
  altField: 'imageAlt',
)]
```

| Argument | Default | Role |
|----------|--------|------|
| `configName` | required | Name of the [rule](#the-upload-rules) to follow |
| `isRequired` | `false` | The form refuses to be sent without a file |
| `mimeTypes` | those of the rule | Types accepted for this field |
| `sizeMax` | the one of the rule | Maximum size for this field, for example `'5M'` |
| `virtualNameField` | none | Property that contains the name shown to the visitor |
| `altField` | none | Property that contains the alternative text of the image |
| `visibility` | the one of the rule | `'public'` or `'private'` |

What is written on the field wins over the rule.

### Displayed name and alternative text

`virtualNameField` and `altField` name two ordinary properties of the entity, with a column, a getter and a setter:

```php
#[ORM\Column(name: 'image_name', type: 'string', length: 255, nullable: true)]
protected ?string $imageName = null;

#[ORM\Column(name: 'image_alt', type: 'string', length: 255, nullable: true)]
protected ?string $imageAlt = null;
```

With `imageName` equal to `View of the harbor`, the address ends with `View%20of%20the%20harbor.jpg` and the downloaded file has this name. The file on the disk does not change.

The bundle does not add the alternative text to the images. Write it in the template: `alt="{{ photo.imageAlt }}"`.

## The upload rules

A rule puts together a maximum size, file types and a visibility. Two already exist:

| Rule | Size | Accepted types |
|-------|--------|----------------|
| `default_image` | 100M | JPEG, PNG, GIF, SVG |
| `default_file` | 100M | Images (including WebP, TIFF, HEIC), PDF, EPS, ZIP, RAR, and `application/octet-stream` |

> `default_image` refuses WebP. Add `image/webp` to the list if you need it.
>
> `default_file` accepts `application/octet-stream`, the type given to any file that PHP does not recognize. For a public form, create a stricter rule.

Create your own, or change these:

```yaml
# config/packages/austral_entity_file.yaml
austral_entity_file:
    uploads:
        default_image:
            size:       { max: '5M' }
            mimeTypes:  [ image/jpeg, image/png, image/webp ]
        contract:
            size:       { max: '10M' }
            mimeTypes:  [ application/pdf ]
            errors:     { maxSize: 'The contract must not exceed 10 MB.' }
            visibility: private
```

Then, on the field:

```php
#[AustralFile\UploadParameters(configName: 'contract')]
```

- `errors` changes the messages shown: `maxSize` for the size, `mimeTypes` for the type.
- A missing value keeps its default value.
- A list (`mimeTypes`) **replaces** the default list: write all the types you want.
- PHP has its own limits: `upload_max_filesize` and `post_max_size`. A rule at `100M` is useless if PHP stops at `2M`.

> The size and the types are checked **by the form**. A file stored [in PHP](fichiers-en-php.md) is not checked.

## `ImageSize`

```php
#[AustralFile\ImageSize(widthMin: 800, heightMin: 600)]
```

The values are in pixels. Those you do not write come from the `default` setting: from 100 to 10000 in width and in height. To share a setting between several fields:

```yaml
austral_entity_file:
    image_size:
        banner:
            width:  { min: 1600 }
            height: { min: 400 }
```

```php
#[AustralFile\ImageSize(configName: 'banner')]
```

Without the attribute, no dimension is checked. Like the size of the file, these limits are applied by the form.

## `Path`

By default, a public field uses these folders:

| Content | Folder |
|---------|---------|
| Files | `public/uploads/<entity>/<field>/` |
| Thumbnails | `public/thumbnail/<entity>/<id>/<field>/` |

`<entity>` is the short name of the entity, for example `photo`. When the field is in the translation of a [translated entity](../../entity-translate-bundle/en/requetes-et-attributs.md#one-file-per-language), `<id>` is followed by the language: `42@fr`. To choose other folders:

```php
#[AustralFile\Path(
  upload: '%kernel.project_dir%/public/medias/@entity_slugger_case@',
  thumbnail: '%kernel.project_dir%/public/medias-thumbnail/@entity_slugger_case@',
)]
```

The Symfony parameters (`%…%`) are replaced, and `@entity_slugger_case@` becomes the name of the entity. The name of the field is then added.

> The files already uploaded are not moved, and the command that [changes the visibility](fichiers-prives.md#change-the-visibility-of-a-field) ignores the fields that have a `Path`.

## Several fields in an entity

Each field has its rule. The interface and the trait are only written once:

```php
#[AustralFile\UploadParameters(configName: 'default_image')]
#[ORM\Column(name: 'image', type: 'string', length: 255, nullable: true)]
protected ?string $image = null;

#[AustralFile\UploadParameters(configName: 'contract')]
#[ORM\Column(name: 'document', type: 'string', length: 255, nullable: true)]
protected ?string $document = null;
```
