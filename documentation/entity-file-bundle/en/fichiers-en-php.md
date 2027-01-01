# Files in PHP

[Contents](README.md)

In the back office, the form does everything. This page is for the other cases: import, API, ordinary Symfony form.

## Save a file

```php
<?php

declare(strict_types=1);

namespace App;

use App\Entity\Photo;
use App\EntityManager\PhotoEntityManager;
use Austral\EntityBundle\Mapping\Mapping;
use Austral\EntityFileBundle\File\Mapping\FieldFileMapping;
use Austral\EntityFileBundle\File\Upload\FileUploader;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class PhotoImporter
{
  public function __construct(
    private readonly PhotoEntityManager $photos,
    private readonly Mapping $mapping,
    private readonly FileUploader $fileUploader,
  ) {
  }

  public function import(string $path): Photo
  {
    $photo = $this->photos->create();
    $fieldMapping = $this->mapping->getFieldsMappingByFieldname(Photo::class, FieldFileMapping::class, 'image');
    $this->fileUploader->uploadFile($fieldMapping, $photo, new UploadedFile($path, basename($path), test: true));
    $this->photos->update($photo);

    return $photo;
  }
}
```

Three steps:

1. ask the `Mapping` for the settings of the field;
2. call `uploadFile()`, which stores the file and writes its name in the entity;
3. save the entity.

> - The source file is **moved**, not copied. Work on a copy if you need to keep it.
> - `test: true` is necessary when the file does not come from a web form.
> - **Neither the size, nor the type, nor the SVG files are checked.** Only an image with too many pixels is refused (`max_pixels`, 40 million by default). First validate any file that comes from a visitor.

`uploadFile()` changes the field at once, but the old file is only deleted once the entity is saved. If the saving fails, the old file stays and the new one is removed at the end of the request or of the command.

From a Symfony form, pass `uploadFile()` the file received, without `new UploadedFile()`:

```php
$file = $form->get('image')->getData();
if ($file instanceof UploadedFile)
{
  $this->fileUploader->uploadFile($fieldMapping, $photo, $file);
}
```

## Import a file from an address

`RemoteFileImporter` downloads a public file and stores it in a field, like an upload in the back office:

```php
use Austral\EntityFileBundle\Exception\RemoteFileImportException;

try
{
  $this->remoteFileImporter->import($photo, 'image', 'https://www.example.com/pie.jpg', 'Apple pie');
  $this->photos->update($photo);
}
catch (RemoteFileImportException $exception)
{
  $io->warning($exception->trans($this->translator));
}
```

- The last argument is the alternative text. It is required for an image whose field has an `altField`.
- The address must be in `https`, on port 443, and lead to a public site: an address of the local network is refused.
- The type is read in the content, and must be accepted by the field. For an image: JPEG, PNG, WebP or GIF. Web pages, SVG files, scripts and programs are always refused.
- The size is limited to 10 MB, or to the maximum of the field if it is smaller. Change it in the [configuration](reference.md#complete-configuration).

## Get an address

```php
use Austral\EntityFileBundle\File\Link\Generator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

$this->generator->image($photo, 'image', 'original', 'resize', 400);
$this->generator->download($photo, 'image', ['urlType' => UrlGeneratorInterface::ABSOLUTE_URL]);
```

The arguments are those of the [Twig functions](images.md#the-two-twig-functions).

## Read a file

```php
$path = $fieldMapping->getObjectFilePath($photo);   // path on the disk, or null
$name = $fieldMapping->getFilename($photo);         // name shown to the visitor
$fieldMapping->isPrivate();
```

`getObjectFilePath()` returns `null` if the file does not exist, or if it is outside the folder of the field.

## Delete a file

Deleting the entity deletes its files, its crops and its thumbnails, in every language. You have nothing to write.

> The files are erased **after** the write in the database. If it fails, the entity keeps its files. This is also true for a replaced file. A deletion in SQL or DQL leaves the files on the disk.

To empty a single field:

```php
$this->fileUploader
  ->deleteFileByFieldname($fieldMapping, $photo)
  ->deleteThumbnails($fieldMapping, $photo);
$this->photos->update($photo);
```

## Duplicate an entity

```php
$copy = $this->photos->duplicate($photo);
$this->photos->update($copy);
```

The copy has its own file: changing or deleting one does not affect the other. The file is copied during `update()`, not during `duplicate()`.

## Work on an image

The `Image` service opens, transforms and saves an image:

```php
use Austral\EntityFileBundle\File\Image\Image;

$this->image->open($source)->autoRotate()->resize(800, 600, 'max')->save($destination);
```

| Method | Effect |
|---------|-------|
| `open($path)` | Opens the image, exception if it is not one |
| `autoRotate()` | Turns the photo the right way up (`exif` extension) |
| `resize($width, $height, $mode)` | `'ratio'`, `'min'`, `'max'`; another mode distorts |
| `thumbnail($width, $height, $mode)` | `'o'` cuts to the exact format; otherwise the image fits in the area |
| `getWidth()`, `getHeight()` | Current dimensions |
| `save($path, ['webp'])` | Saves, creates the folder, and starts the [compression](images.md#webp-and-compression) if it is configured |
