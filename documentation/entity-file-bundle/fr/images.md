# Afficher les images et les fichiers

[Sommaire](README.md)

## Les deux fonctions Twig

```twig
{{ image(photo, 'image') }}
{{ download(photo, 'image') }}
```

| Fonction | Résultat |
|----------|----------|
| `image(objet, champ, type, mode, largeur, hauteur, options)` | Adresse d'une image, réduite ou non |
| `download(objet, champ, options)` | Adresse qui télécharge le fichier d'origine |

Les deux renvoient `null` si le champ est vide ou si le fichier n'existe plus.

Elles existent aussi en filtres : `photo|austral_entity_file_image_url('image')` et `photo|austral_entity_file_download_url('image')`.

## Choisir la taille

```twig
{{ image(photo, 'image', 'original', 'resize', 400) }}
```

`'original'` désigne l'image entière. Mettez à la place le nom d'un [recadrage](recadrage.md) pour l'utiliser.

- Avec une seule dimension, l'autre est calculée. Pour ne donner que la hauteur : `image(photo, 'image', 'original', 'resize', null, 300)`.
- Sans dimension, l'image d'origine est renvoyée.
- La largeur et la hauteur vont de 1 à 4000 pixels. Au-delà, la réponse est une erreur 404.

Quand vous donnez les **deux** dimensions, le mode décide du résultat. Voici ce que devient une image de 1600 × 1000 demandée en 400 × 400 :

| Mode | Résultat | Effet |
|------|----------|-------|
| `resize` | 640 × 400 | Couvre toute la zone, sans déformer |
| `resize-max` | 400 × 250 | Tient dans la zone, sans déformer |
| `resize-force` | 400 × 400 | **Déforme** l'image |
| `i` | 400 × 250 | Tient dans la zone, sans jamais agrandir |
| `o` | 400 × 400 | Remplit la zone et coupe ce qui dépasse, sans jamais agrandir |

`resize-min` existe aussi et donne ici le même résultat que `resize`. Les modes `resize` agrandissent une petite image ; `i` et `o` ne l'agrandissent pas.

Pour un carré, utilisez `o`. Le CSS garde la mise en page si l'image est plus petite que la zone :

```twig
<img src="{{ image(photo, 'image', 'original', 'o', 400, 400) }}"
     style="width: 400px; height: 400px; object-fit: cover" alt="{{ photo.imageAlt }}">
```

## Ce qui n'est pas redimensionné

| Format | Comportement |
|--------|--------------|
| SVG | Renvoyé tel quel : il s'adapte à toutes les tailles |
| WebP animé | Gardé tel quel, pour ne pas perdre l'animation : ni réduit, ni recadré, ni compressé. Surveillez son poids |

## WebP et compression

L'option `webp` demande la version WebP d'une image JPEG ou PNG :

```twig
<picture>
  <source srcset="{{ image(photo, 'image', 'original', 'resize', 800, null, {webp: true}) }}" type="image/webp">
  <img src="{{ image(photo, 'image', 'original', 'resize', 800) }}" alt="{{ photo.imageAlt }}">
</picture>
```

> La version WebP est fabriquée par un outil de compression. **Sans lui, l'adresse finit par `.webp` mais le contenu reste du JPEG ou du PNG.** N'utilisez cette option qu'une fois la compression en place.

Deux façons de la mettre en place :

```yaml
austral_entity_file:
    compression:
        command: 'squoosh-cli'              # un programme installé sur le serveur
        # command: 'api://squoosh:3000'     # ou un service HTTP
        options:
            mozjpeg:    { quality: 70 }     # JPEG
            oxipng:     { level: 1 }        # PNG
            webp:       { quality: 70 }
```

| Forme | Appel |
|-------|-------|
| Programme | Lancé en arrière-plan : la version WebP arrive un peu après la première visite |
| `api://hôte:port` | Requête POST vers `http://hôte:port/optimize`, attendue jusqu'à 30 secondes |

Le service HTTP reçoit des **chemins de fichiers**, pas les fichiers. Il doit donc voir les mêmes dossiers que PHP, avec les mêmes chemins. S'il ne répond pas, l'envoi de l'image échoue.

Pour compresser les images déjà présentes :

```bash
php bin/console austral:file:compress
```

La commande parcourt tous les dossiers de fichiers et de miniatures. Sans `compression.command`, elle ne change rien.

## Informations sur un fichier

```twig
{% if photo|austral_entity_file_exist('image') %}
  {{ photo|austral_entity_file_mime_type('image') }}, {{ photo|austral_entity_file_size('image', true) }}
{% endif %}
```

| Filtre | Résultat pour une image de 1600 × 1000 |
|--------|----------------------------------------|
| `austral_entity_file_exist('image')` | `true` |
| `austral_entity_file_size('image')` | `28492` (octets) |
| `austral_entity_file_size('image', true)` | `28 Ko` |
| `austral_entity_file_mime_type('image')` | `image/jpeg` |
| `austral_entity_file_is_image('image')` | `true` |
| `austral_entity_file_image_size('image')` | `{width: 1600, height: 1000}` |
| `austral_entity_file_image_size('image', false)` | `1600 x 1000` |
| `austral_entity_file_image_ratio('image')` | `1.6` |
| `austral_entity_file_path('image')` | Chemin sur le disque, `null` pour un [fichier privé](fichiers-prives.md) |
| `austral_entity_file_parameters('image')` | Tout ce qui précède, en un tableau |

`austral_entity_file_image_ratio('image', 'desktop')` donne les proportions d'un recadrage.

Chaque filtre existe aussi en fonction, avec le même nom : `austral_entity_file_exist(photo, 'image')`.

## Options des liens

Le dernier argument de `image()` et de `download()` est un tableau :

| Clé | Rôle |
|-----|------|
| `urlType` | Type d'adresse. `0` donne une adresse complète, avec le domaine : utile dans un email |
| `urlPath` | Nom d'une autre route |
| `webp` | Version WebP, pour `image()`. Sa seule présence l'active, même à `false` |

```twig
{{ download(photo, 'image', {urlType: 0}) }}
```

## Cache

Une miniature publique est gardée un an par le navigateur. Pour que les visiteurs voient tout de suite un changement, `image()` termine l'adresse par un code :

```
/thumbnail/photo/…/equipe.jpg?v=2f15a9ba&sig=…
```

Le code `v` change quand le fichier est remplacé ou recadré. Vous n'avez rien à faire, même si le nouveau fichier porte le même nom.

> Utilisez toujours `image()`. Une adresse recopiée à la main dans un texte garde l'ancien code, et peut donc montrer l'ancienne image.

L'adresse d'une miniature publique correspond à son emplacement dans `public/`. Une fois créée, elle est servie directement par le serveur web, sans passer par PHP.

Pour refaire une miniature, ajoutez `&force` à une adresse signée qui passe par PHP. Ce paramètre n'agit qu'en mode debug, ou pour un utilisateur qui a le rôle `private.access_role`. Vous pouvez aussi vider `public/thumbnail` : tout se recrée à la demande.

## Des adresses signées

`image()` ajoute une signature, `sig`. Sans elle, une nouvelle miniature n'est pas créée : un visiteur ne peut donc pas remplir votre disque en demandant toutes les tailles.

| Adresse | Miniature déjà créée | Nouvelle miniature |
|---------|----------------------|--------------------|
| Signée | Envoyée | Créée, puis envoyée |
| Sans signature, ou modifiée | Envoyée | 404 |

Vous n'avez rien à faire si vous utilisez `image()`. Une adresse écrite à la main, dans un template, un script ou un email, ne crée plus de miniature : remplacez-la par `image()`.

Pour changer la taille d'une adresse en PHP, signez-la de nouveau :

```php
use Austral\EntityFileBundle\File\Link\ThumbnailSigner;

public function __construct(private readonly ThumbnailSigner $thumbnailSigner)
{
}

$url = $this->thumbnailSigner->sign(str_replace('/300x/', '/600x/', $url));
```

- En JavaScript, vous ne pouvez pas signer : préparez les adresses dans le template.
- La signature utilise `APP_SECRET`. S'il est vide, `image()` lève une exception. S'il change, les pages en cache doivent être refaites.
- Après la mise à jour qui apporte les signatures, videz le cache de l'application, celui des blocs (`austral:cache:rebuild --render`) et le cache HTTP. Leurs pages contiennent encore des adresses sans signature.
