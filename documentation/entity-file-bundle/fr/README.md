# entity-file-bundle

`austral/entity-file-bundle` attache des fichiers à vos entités : image, PDF, document. Vous posez un attribut sur une propriété, et le bundle s'occupe du reste.

| Le bundle fait | Vous écrivez |
|----------------|--------------|
| Il range le fichier dans un dossier par entité et par champ | Une colonne `string` pour le nom du fichier |
| Il crée les miniatures à la demande | `{{ image(photo, 'image', 'original', 'resize', 400) }}` |
| Il supprime le fichier avec l'entité | Rien |
| Il protège les fichiers privés | `visibility: private` |

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier exemple |
| [Les champs fichier](champs-fichier.md) | Développeurs | Attributs, règles d'envoi, dossiers |
| [Afficher les images et les fichiers](images.md) | Intégrateurs | Twig, miniatures, WebP, compression |
| [Le recadrage](recadrage.md) | Développeurs, intégrateurs | Plusieurs cadrages d'une même image |
| [Les formulaires](formulaires.md) | Développeurs | Champ d'envoi dans l'administration |
| [Les fichiers privés](fichiers-prives.md) | Développeurs, mise en production | Droits d'accès, firewall, nginx |
| [Les fichiers en PHP](fichiers-en-php.md) | Développeurs | Enregistrer, importer depuis une adresse, lire, copier, supprimer |
| [Référence](reference.md) | Tous | Configuration, services, commandes, routes |

## Prérequis

- PHP 8.4 ou plus, avec les extensions `fileinfo`, `gd`, `dom` et `libxml`
- `exif` conseillée : elle remet à l'endroit les photos prises au téléphone
- Symfony 7.4, Doctrine ORM 3

## Installation

```bash
composer require austral/entity-file-bundle
```

Avec les recettes Austral, Symfony Flex crée la configuration et les routes. Sinon, déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\EntityFileBundle\AustralEntityFileBundle::class => ['all' => true],
];
```

Puis importez les routes. Sans elles, aucun lien ne peut être créé :

```yaml
# config/routes/austral_entity_file.yaml
austral_entity_file:
    resource: '@AustralEntityFileBundle/config/routes.yaml'
```

PHP doit pouvoir écrire dans ces dossiers :

| Dossier | Contenu |
|---------|---------|
| `public/uploads` | Fichiers publics |
| `public/thumbnail` | Miniatures publiques |
| `storage` | Fichiers privés et leurs miniatures |

Avec Docker, gardez `public/uploads` et `storage` dans un volume. Sinon, les fichiers disparaissent avec le conteneur. Les miniatures, elles, se recréent seules.

## Premier exemple

### 1. L'entité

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

Trois éléments sont nécessaires :

1. l'interface `FileInterface` ;
2. le trait `EntityFileTrait`, qui en écrit les méthodes ;
3. un attribut du bundle sur la propriété.

La colonne ne contient que le nom du fichier, jamais son chemin.

### 2. Le formulaire

Dans une administration Austral :

```php
$formMapper->add(UploadField::create('image'));
```

La taille maximale et les types acceptés viennent de la règle `default_image`. Hors administration, voyez [Les fichiers en PHP](fichiers-en-php.md).

### 3. L'affichage

```twig
{% if photo|austral_entity_file_exist('image') %}
  <img src="{{ image(photo, 'image', 'original', 'resize', 400) }}" alt="">
{% endif %}
```

La première visite crée la miniature de 400 pixels de large. Les suivantes la réutilisent.

## Ce qui se passe

Un visiteur envoie `Été à la Plage.jpg` :

1. le nom devient `ete-a-la-plage__UNIQID__9f2c41d07be8a356.jpg` : deux fichiers ne portent jamais le même nom ;
2. le fichier va dans `public/uploads/photo/image/` ;
3. l'image est remise à l'endroit si besoin ;
4. le nouveau nom est écrit dans l'entité ;
5. une fois l'entité enregistrée, l'ancien fichier du champ et ses miniatures sont supprimés.

Le visiteur ne voit pas la partie `__UNIQID__…` : l'adresse se termine par `ete-a-la-plage.jpg`.

## Place dans Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  entity-file-bundle
```

Trois bundles facultatifs ajoutent des fonctions quand ils sont installés :

| Bundle | Ce qui s'ajoute |
|--------|-----------------|
| form-bundle | [Champ d'envoi](formulaires.md) réglé d'après l'entité |
| admin-bundle | Contrôle des règles d'envoi sur la page de configuration |
| entity-translate-bundle | [Recadrage par langue](recadrage.md#une-entité-traduite) |
