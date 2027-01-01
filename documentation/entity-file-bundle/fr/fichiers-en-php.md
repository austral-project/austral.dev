# Les fichiers en PHP

[Sommaire](README.md)

Dans l'administration, le formulaire fait tout. Cette page sert aux autres cas : import, API, formulaire Symfony ordinaire.

## Enregistrer un fichier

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

Trois étapes :

1. demander au `Mapping` les réglages du champ ;
2. appeler `uploadFile()`, qui range le fichier et écrit son nom dans l'entité ;
3. enregistrer l'entité.

> - Le fichier source est **déplacé**, pas copié. Travaillez sur une copie si vous devez le garder.
> - `test: true` est nécessaire quand le fichier ne vient pas d'un formulaire web.
> - **Ni la taille, ni le type, ni les SVG ne sont contrôlés.** Seule une image qui a trop de pixels est refusée (`max_pixels`, 40 millions par défaut). Validez avant tout fichier qui vient d'un visiteur.

`uploadFile()` change le champ tout de suite, mais l'ancien fichier n'est supprimé qu'une fois l'entité enregistrée. Si l'enregistrement échoue, l'ancien fichier reste et le nouveau est supprimé à la fin de la requête ou de la commande.

Depuis un formulaire Symfony, passez à `uploadFile()` le fichier reçu, sans `new UploadedFile()` :

```php
$file = $form->get('image')->getData();
if ($file instanceof UploadedFile)
{
  $this->fileUploader->uploadFile($fieldMapping, $photo, $file);
}
```

## Importer un fichier depuis une adresse

`RemoteFileImporter` télécharge un fichier public et le range dans un champ, comme un envoi dans l'administration :

```php
use Austral\EntityFileBundle\Exception\RemoteFileImportException;

try
{
  $this->remoteFileImporter->import($photo, 'image', 'https://www.example.com/tarte.jpg', 'Tarte aux pommes');
  $this->photos->update($photo);
}
catch (RemoteFileImportException $exception)
{
  $io->warning($exception->trans($this->translator));
}
```

- Le dernier argument est le texte alternatif. Il est obligatoire pour une image dont le champ a un `altField`.
- L'adresse doit être en `https`, sur le port 443, et mener à un site public : une adresse du réseau local est refusée.
- Le type est lu dans le contenu, et doit être accepté par le champ. Pour une image : JPEG, PNG, WebP ou GIF. Les pages web, les SVG, les scripts et les programmes sont toujours refusés.
- La taille est limitée à 10 Mo, ou au maximum du champ s'il est plus petit. Changez-la dans la [configuration](reference.md#configuration-complète).

## Obtenir une adresse

```php
use Austral\EntityFileBundle\File\Link\Generator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

$this->generator->image($photo, 'image', 'original', 'resize', 400);
$this->generator->download($photo, 'image', ['urlType' => UrlGeneratorInterface::ABSOLUTE_URL]);
```

Les arguments sont ceux des [fonctions Twig](images.md#les-deux-fonctions-twig).

## Lire un fichier

```php
$path = $fieldMapping->getObjectFilePath($photo);   // chemin sur le disque, ou null
$name = $fieldMapping->getFilename($photo);         // nom montré au visiteur
$fieldMapping->isPrivate();
```

`getObjectFilePath()` renvoie `null` si le fichier n'existe pas, ou s'il est hors du dossier du champ.

## Supprimer un fichier

Supprimer l'entité supprime ses fichiers, ses recadrages et ses miniatures, dans toutes les langues. Vous n'avez rien à écrire.

> Les fichiers sont effacés **après** l'écriture en base. Si elle échoue, l'entité garde ses fichiers. C'est vrai aussi pour un fichier remplacé. Une suppression en SQL ou en DQL, elle, laisse les fichiers sur le disque.

Pour vider un seul champ :

```php
$this->fileUploader
  ->deleteFileByFieldname($fieldMapping, $photo)
  ->deleteThumbnails($fieldMapping, $photo);
$this->photos->update($photo);
```

## Dupliquer une entité

```php
$copy = $this->photos->duplicate($photo);
$this->photos->update($copy);
```

La copie a son propre fichier : modifier ou supprimer l'une ne touche pas l'autre. Le fichier est copié pendant `update()`, pas pendant `duplicate()`.

## Travailler une image

Le service `Image` ouvre, transforme et enregistre une image :

```php
use Austral\EntityFileBundle\File\Image\Image;

$this->image->open($source)->autoRotate()->resize(800, 600, 'max')->save($destination);
```

| Méthode | Effet |
|---------|-------|
| `open($chemin)` | Ouvre l'image, exception si ce n'en est pas une |
| `autoRotate()` | Remet la photo à l'endroit (extension `exif`) |
| `resize($largeur, $hauteur, $mode)` | `'ratio'`, `'min'`, `'max'` ; un autre mode déforme |
| `thumbnail($largeur, $hauteur, $mode)` | `'o'` coupe au format exact ; sinon l'image tient dans la zone |
| `getWidth()`, `getHeight()` | Dimensions actuelles |
| `save($chemin, ['webp'])` | Enregistre, crée le dossier, et lance la [compression](images.md#webp-et-compression) si elle est configurée |
