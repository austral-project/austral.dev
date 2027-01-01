# entity-file-bundle

`austral/entity-file-bundle` attaches files to your entities: image, PDF, document. You place an attribute on a property, and the bundle takes care of the rest.

| What the bundle does | What you write |
|----------------|--------------|
| It stores the file in a folder by entity and by field | A `string` column for the name of the file |
| It creates the thumbnails on demand | `{{ image(photo, 'image', 'original', 'resize', 400) }}` |
| It deletes the file with the entity | Nothing |
| It protects the private files | `visibility: private` |

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first example |
| [File fields](champs-fichier.md) | Developers | Attributes, upload rules, folders |
| [Show images and files](images.md) | Front-end developers | Twig, thumbnails, WebP, compression |
| [Cropping](recadrage.md) | Developers, front-end developers | Several crops of the same image |
| [Forms](formulaires.md) | Developers | Upload field in the back office |
| [Private files](fichiers-prives.md) | Developers, production | Access rights, firewall, nginx |
| [Files in PHP](fichiers-en-php.md) | Developers | Save, import from an address, read, copy, delete |
| [Reference](reference.md) | Everyone | Configuration, services, commands, routes |

## Requirements

- PHP 8.4 or later, with the extensions `fileinfo`, `gd`, `dom` and `libxml`
- `exif` recommended: it turns the photos taken with a phone the right way up
- Symfony 7.4, Doctrine ORM 3

## Installation

```bash
composer require austral/entity-file-bundle
```

With the Austral recipes, Symfony Flex creates the configuration and the routes. Otherwise, declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\EntityFileBundle\AustralEntityFileBundle::class => ['all' => true],
];
```

Then import the routes. Without them, no link can be created:

```yaml
# config/routes/austral_entity_file.yaml
austral_entity_file:
    resource: '@AustralEntityFileBundle/config/routes.yaml'
```

PHP must be able to write in these folders:

| Folder | Content |
|---------|---------|
| `public/uploads` | Public files |
| `public/thumbnail` | Public thumbnails |
| `storage` | Private files and their thumbnails |

With Docker, keep `public/uploads` and `storage` in a volume. Otherwise, the files disappear with the container. The thumbnails are created again by themselves.

## First example

### 1. The entity

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use Austral\Contracts\File\FileInterface;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityFileBundle\Attribute as AustralFile;
use Austral\EntityFileBundle\Entity\Traits\EntityFileTrait;
use App\Repository\PhotoRepository;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

#[ORM\Table(name: 'app_photo')]
#[ORM\Entity(repositoryClass: PhotoRepository::class)]
class Photo extends Entity implements FileInterface
{
  use EntityFileTrait;

  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  #[AustralFile\UploadParameters(configName: 'default_image')]
  #[ORM\Column(name: 'image', type: 'string', length: 255, nullable: true)]
  protected ?string $image = null;

  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  public function getImage(): ?string
  {
    return $this->image;
  }

  public function setImage(?string $image): self
  {
    $this->image = $image;

    return $this;
  }
}
```

Three elements are necessary:

1. the `FileInterface` interface;
2. the `EntityFileTrait` trait, which writes its methods;
3. an attribute of the bundle on the property.

The column only contains the name of the file, never its path.

### 2. The form

In an Austral back office:

```php
$formMapper->add(UploadField::create('image'));
```

The maximum size and the accepted types come from the `default_image` rule. Outside the back office, see [Files in PHP](fichiers-en-php.md).

### 3. The display

```twig
{% if photo|austral_entity_file_exist('image') %}
  <img src="{{ image(photo, 'image', 'original', 'resize', 400) }}" alt="">
{% endif %}
```

The first visit creates the thumbnail, 400 pixels wide. The next ones use it again.

## What happens

A visitor uploads `Café by the Sea.jpg`:

1. the name becomes `cafe-by-the-sea__UNIQID__9f2c41d07be8a356.jpg`: two files never have the same name;
2. the file goes in `public/uploads/photo/image/`;
3. the image is turned the right way up if needed;
4. the new name is written in the entity;
5. once the entity is saved, the old file of the field and its thumbnails are deleted.

The visitor does not see the `__UNIQID__…` part: the address ends with `cafe-by-the-sea.jpg`.

## Place in Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  entity-file-bundle
```

Three optional bundles add functions when they are installed:

| Bundle | What is added |
|--------|-----------------|
| form-bundle | [Upload field](formulaires.md) set up from the entity |
| admin-bundle | Check of the upload rules on the configuration page |
| entity-translate-bundle | [Cropping by language](recadrage.md#a-translated-entity) |
