# Reference

[Contents](README.md)

## Complete configuration

```yaml
# config/packages/austral_entity_file.yaml
austral_entity_file:
    compression:
        command: ~                              # program, or api://host:port; nothing by default
        options:                                # quality or level, by tool
            mozjpeg:    { quality: 70 }
            oxipng:     { level: 1 }
            webp:       { quality: 70 }
    cropper:                                    # desktop, tablet and mobile already exist
        desktop:        { name: desktop, picto: austral-picto/monitor, ratio: '16/9' }
    image_size:
        default:
            width:      { min: 100, max: 10000 }
            height:     { min: 100, max: 10000 }
    uploads:                                    # default_image and default_file already exist
        contract:
            size:       { max: '10M' }
            mimeTypes:  [ application/pdf ]
            errors:                             # messages; those of the bundle by default
                maxSize:    'Fichier trop lourd'
                mimeTypes:  'Format refused'
            visibility: private                 # public by default
    remote_import:                              # import from an address
        max_size:       '10M'                   # 50M at most
        timeout:        10                      # seconds, 60 at most
    private:
        path:           '%kernel.project_dir%/storage'
        access_role:    ROLE_ADMIN_ACCESS       # ~: only your voters give access
        x_accel_redirect:
            enabled:    false
            prefix:     /protected-uploads
```

The values are taken in this order: your configuration, then the values of the bundle, then those of the other Austral bundles.

## Parameter

| Parameter | Default | Role |
|-----------|--------|------|
| `austral.file.public.path` | `public` | Public folder, relative to the root of the project |

## Routes

| Name | Address |
|-----|---------|
| `austral_entity_file_thumbnail` | `/thumbnail/{entityKey}/{id}/{fieldname}/{type}/{mode}/{width}x{height}/{value}.{extension}` |
| `austral_entity_file_download` | `/download/{entityKey}/{id}/{fieldname}/{value}.{extension}` |

Create the addresses with `image()` and `download()`, never by hand.

## Commands

| Command | Role |
|----------|------|
| `austral:file:compress` | Compresses the existing images |
| `austral:entity-file:visibility [entity] [field] [--dry-run]` | Moves the files after a [change of visibility](fichiers-prives.md#change-the-visibility-of-a-field) |

## Services

| Alias | Class (`Austral\EntityFileBundle\…`) | Role |
|-------|---------------------------------------|------|
| `austral.entity_file.uploader` | `File\Upload\FileUploader` | Store, copy, delete a file |
| `austral.entity_file.remote_file_importer` | `File\Import\RemoteFileImporter` | [Import from an address](fichiers-en-php.md#import-a-file-from-an-address) |
| `austral.entity_file.link.generator` | `File\Link\Generator` | Create the addresses |
| | `File\Link\ThumbnailSigner` | [Sign](images.md#signed-addresses) the address of a thumbnail: `sign($url)`, `verify()` |
| `austral.entity_file.image` | `File\Image\Image` | Transform an image |
| `austral.entity_file.image.render` | `File\Image\ImageRender` | Create the thumbnails |
| `austral.entity_file.cropper` | `File\Cropper\Cropper` | Create the crops |
| `austral.entity_file.compression` | `File\Compression\Compression` | Compress |
| `austral.entity_file.downloader` | `File\Download\FileDownloader` | Find a file to download |
| `austral.entity_file.uploads.config` | `Configuration\UploadsConfiguration` | Upload rules |
| `austral.entity_file.cropper.config` | `Configuration\CropperConfiguration` | Crops |
| `austral.entity_file.image_size.config` | `Configuration\ImageSizeConfiguration` | Dimensions |
| `austral.entity_file.compression.config` | `Configuration\CompressionConfiguration` | Compression |

Autowiring by class works. With `$container->get()`, use the alias.

## Events listened to

| Event | Action |
|-----------|--------|
| `austral.event.entity.initialise.mapping` | Reads the attributes of the fields |
| `austral.entity_manager.duplicate` | Gives a new name to the file of the copy |
| `austral.entity_manager.push.after` | Copies the file |
| `preRemove` (Doctrine) | Deletes the files of the entity |

With form-bundle: `austral.form.configure_after`, `austral.form.field.build`, `austral.form.submit` and `austral.form.save_before`. With admin-bundle: `austral.admin.configuration_check`.

## Declare a rule from a bundle

> This part is for bundle authors.

A parameter named `austral_entity_file.<uploads|cropper|image_size>.<bundle_name>` is added to the configuration. The project can always change these values.

```yaml
parameters:
    austral_entity_file.uploads.shop_bundle:
        product_image:
            size:       { max: '8M' }
            mimeTypes:  [ image/jpeg, image/png ]
```

## Common errors

| Message or symptom | Cause |
|---------------------|-------|
| `image()` returns `null` | Empty field, or file missing from the disk |
| `… uses …Trait but does not implement …CropperInterface` | Interface forgotten on the entity |
| `… cropper name is not defined` | Crop missing from the configuration |
| `The private field … stores its files in the public folder` | `private.path` or `Path` is a public folder |
| `Variable "austral_entity_file" does not exist` | The name is written with an underscore, not a dot: `austral_entity_file_path` |

## Migrate from 3.1

The incompatible changes are in the `UPGRADE-4.0.md` file of the repository. To remember:

- the annotations become attributes, in `Austral\EntityFileBundle\Attribute`;
- `virtualnameField` is written `virtualNameField`;
- the routes are imported from `@AustralEntityFileBundle/config/routes.yaml`;
- an entity with cropping must implement `CropperInterface`.
