# Les champs fichier

[Sommaire](README.md)

Un champ fichier est une propriété `string` qui porte au moins un attribut du bundle. Cette page décrit ces attributs.

```php
use Austral\EntityFileBundle\Attribute as AustralFile;
```

| Attribut | Rôle |
|----------|------|
| `UploadParameters` | Règle d'envoi, champ obligatoire, public ou privé |
| `ImageSize` | Dimensions acceptées |
| `Croppers` | [Recadrages](recadrage.md) proposés |
| `Path` | Autre dossier de stockage |

Sans `UploadParameters`, le champ suit la règle `default_image`.

## `UploadParameters`

```php
#[AustralFile\UploadParameters(
  configName: 'default_image',
  isRequired: true,
  virtualNameField: 'imageName',
  altField: 'imageAlt',
)]
```

| Argument | Défaut | Rôle |
|----------|--------|------|
| `configName` | obligatoire | Nom de la [règle](#les-règles-denvoi) à suivre |
| `isRequired` | `false` | Le formulaire refuse d'être envoyé sans fichier |
| `mimeTypes` | ceux de la règle | Types acceptés pour ce champ |
| `sizeMax` | celle de la règle | Taille maximale pour ce champ, par exemple `'5M'` |
| `virtualNameField` | aucun | Propriété qui contient le nom montré au visiteur |
| `altField` | aucun | Propriété qui contient le texte alternatif de l'image |
| `visibility` | celle de la règle | `'public'` ou `'private'` |

Ce qui est écrit sur le champ l'emporte sur la règle.

### Nom affiché et texte alternatif

`virtualNameField` et `altField` désignent deux propriétés ordinaires de l'entité, avec colonne, getter et setter :

```php
#[ORM\Column(name: 'image_name', type: 'string', length: 255, nullable: true)]
protected ?string $imageName = null;

#[ORM\Column(name: 'image_alt', type: 'string', length: 255, nullable: true)]
protected ?string $imageAlt = null;
```

Avec `imageName` égal à `Vue du port`, l'adresse se termine par `Vue%20du%20port.jpg` et le fichier téléchargé porte ce nom. Le fichier sur le disque ne change pas.

Le bundle n'ajoute pas le texte alternatif aux images. Écrivez-le dans le template : `alt="{{ photo.imageAlt }}"`.

## Les règles d'envoi

Une règle réunit une taille maximale, des types de fichiers et une visibilité. Deux existent déjà :

| Règle | Taille | Types acceptés |
|-------|--------|----------------|
| `default_image` | 100M | JPEG, PNG, GIF, SVG |
| `default_file` | 100M | Images (dont WebP, TIFF, HEIC), PDF, EPS, ZIP, RAR, et `application/octet-stream` |

> `default_image` refuse le WebP. Ajoutez `image/webp` à la liste si vous en avez besoin.
>
> `default_file` accepte `application/octet-stream`, le type donné à tout fichier que PHP ne reconnaît pas. Pour un formulaire public, créez une règle plus stricte.

Créez les vôtres, ou modifiez celles-ci :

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
            errors:     { maxSize: 'Le contrat ne doit pas dépasser 10 Mo.' }
            visibility: private
```

Puis, sur le champ :

```php
#[AustralFile\UploadParameters(configName: 'contract')]
```

- `errors` change les messages affichés : `maxSize` pour la taille, `mimeTypes` pour le type.
- Une valeur absente garde sa valeur par défaut.
- Une liste (`mimeTypes`) **remplace** la liste par défaut : écrivez tous les types voulus.
- PHP a ses propres limites : `upload_max_filesize` et `post_max_size`. Une règle à `100M` ne sert à rien si PHP s'arrête à `2M`.

> La taille et les types sont contrôlés **par le formulaire**. Un fichier déposé [en PHP](fichiers-en-php.md) n'est pas contrôlé.

## `ImageSize`

```php
#[AustralFile\ImageSize(widthMin: 800, heightMin: 600)]
```

Les valeurs sont en pixels. Celles que vous n'écrivez pas viennent du réglage `default` : de 100 à 10000 en largeur et en hauteur. Pour partager un réglage entre plusieurs champs :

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

Sans l'attribut, aucune dimension n'est contrôlée. Comme la taille du fichier, ces limites sont appliquées par le formulaire.

## `Path`

Par défaut, un champ public utilise ces dossiers :

| Contenu | Dossier |
|---------|---------|
| Fichiers | `public/uploads/<entité>/<champ>/` |
| Miniatures | `public/thumbnail/<entité>/<id>/<champ>/` |

`<entité>` est le nom court de l'entité, par exemple `photo`. Quand le champ est dans la traduction d'une [entité traduite](../../entity-translate-bundle/fr/requetes-et-attributs.md#un-fichier-par-langue), `<id>` est suivi de la langue : `42@fr`. Pour choisir d'autres dossiers :

```php
#[AustralFile\Path(
  upload: '%kernel.project_dir%/public/medias/@entity_slugger_case@',
  thumbnail: '%kernel.project_dir%/public/medias-thumbnail/@entity_slugger_case@',
)]
```

Les paramètres de Symfony (`%…%`) sont remplacés, et `@entity_slugger_case@` devient le nom de l'entité. Le nom du champ est ajouté ensuite.

> Les fichiers déjà envoyés ne sont pas déplacés, et la commande de [changement de visibilité](fichiers-prives.md#changer-la-visibilité-dun-champ) ignore les champs qui ont un `Path`.

## Plusieurs champs dans une entité

Chaque champ a sa règle. L'interface et le trait ne sont écrits qu'une fois :

```php
#[AustralFile\UploadParameters(configName: 'default_image')]
#[ORM\Column(name: 'image', type: 'string', length: 255, nullable: true)]
protected ?string $image = null;

#[AustralFile\UploadParameters(configName: 'contract')]
#[ORM\Column(name: 'document', type: 'string', length: 255, nullable: true)]
protected ?string $document = null;
```
