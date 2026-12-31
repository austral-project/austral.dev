# Le recadrage

[Sommaire](README.md)

Une photo large convient à un ordinateur, moins à un téléphone. Le recadrage permet de choisir, dans l'administration, une zone de l'image pour chaque usage. L'original est conservé.

## Préparer l'entité

Ajoutez l'interface `CropperInterface`, le trait `EntityFileCropperTrait` et l'attribut `Croppers` :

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

Le trait ajoute une colonne `cropper_data` (JSON), partagée par tous les champs de l'entité : créez la migration.

> Le trait sans l'interface provoque une erreur au chargement des entités. C'est voulu : sinon les recadrages seraient perdus sans message.

## Les recadrages disponibles

`desktop`, `tablet` et `mobile` existent déjà, sans proportions imposées. Fixez-les dans la configuration, ou ajoutez les vôtres :

```yaml
austral_entity_file:
    cropper:
        desktop:    { ratio: '16/9' }
        square:     { name: square, picto: austral-picto/crop, ratio: '1/1' }
```

| Clé | Rôle |
|-----|------|
| `name` | Nom du recadrage. Son texte est la traduction `cropper.square.name`, domaine `austral` |
| `picto` | Pictogramme affiché, `<bibliothèque>/<nom>`. Un `#[Cropper]` d'entité sans picto prend celui de la configuration qui a la même clé |
| `ratio` | Proportions imposées. Absent : cadre libre |

Un nom inconnu dans `Croppers` provoque une erreur qui le cite.

Pour un recadrage propre à un seul champ, déclarez-le sur place :

```php
#[AustralFile\Croppers([
  'desktop',
  new AustralFile\Cropper(name: 'favicon', ratio: '1/1'),
])]
```

## Recadrer dans l'administration

Sous l'image, une vignette montre le résultat de chaque recadrage. Un clic ouvre la fenêtre du champ, avec un onglet par recadrage :

- déplacez et zoomez l'image à la souris, ou au clavier avec les flèches, `+` et `-` ;
- sans `ratio`, choisissez les proportions : libre, originales, 1:1, 2:3, 3:4 ou 16:9 ;
- une nouvelle image efface les recadrages de l'ancienne.

Un SVG ne se recadre pas.

## Afficher un recadrage

Mettez son nom à la place de `'original'` :

```twig
<picture>
  <source media="(max-width: 600px)" srcset="{{ image(photo, 'image', 'mobile', 'resize', 600) }}">
  <img src="{{ image(photo, 'image', 'desktop', 'resize', 1200) }}" alt="{{ photo.imageAlt }}">
</picture>
```

- Si l'image n'a pas encore été recadrée, l'original est affiché.
- Avec un recadrage, le mode est toujours `resize` (ou une de ses variantes).

## Sur le disque

Le recadrage est rangé à côté de l'original, avec `__CROP__` et son nom :

```
public/uploads/photo/image/
├── ete-a-la-plage__UNIQID__9f2c41d07be8a356.jpg
└── ete-a-la-plage__UNIQID__9f2c41d07be8a356__CROP__desktop.jpg
```

Il est supprimé avec l'original. S'il manque, il est recréé d'après les données de la colonne `cropper_data`.

## Une entité traduite

Avec entity-translate-bundle, chaque langue peut avoir son recadrage. L'entité principale utilise `Austral\EntityFileBundle\Bridge\EntityTranslate\Entity\Traits\EntityFileCropperTranslateMasterTrait`, et la classe de traduction utilise `EntityFileCropperTrait`. Les deux doivent implémenter `CropperInterface`.
