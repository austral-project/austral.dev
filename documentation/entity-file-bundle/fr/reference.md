# Référence

[Sommaire](README.md)

## Configuration complète

```yaml
# config/packages/austral_entity_file.yaml
austral_entity_file:
    compression:
        command: ~                              # programme, ou api://hôte:port ; rien par défaut
        options:                                # quality ou level, par outil
            mozjpeg:    { quality: 70 }
            oxipng:     { level: 1 }
            webp:       { quality: 70 }
    cropper:                                    # desktop, tablet et mobile existent déjà
        desktop:        { name: desktop, picto: austral-picto/monitor, ratio: '16/9' }
    image_size:
        default:
            width:      { min: 100, max: 10000 }
            height:     { min: 100, max: 10000 }
    uploads:                                    # default_image et default_file existent déjà
        contract:
            size:       { max: '10M' }
            mimeTypes:  [ application/pdf ]
            errors:                             # messages ; ceux du bundle par défaut
                maxSize:    'Fichier trop lourd'
                mimeTypes:  'Format refusé'
            visibility: private                 # public par défaut
    remote_import:                              # import depuis une adresse
        max_size:       '10M'                   # 50M au plus
        timeout:        10                      # secondes, 60 au plus
    private:
        path:           '%kernel.project_dir%/storage'
        access_role:    ROLE_ADMIN_ACCESS       # ~ : seuls vos voters donnent accès
        x_accel_redirect:
            enabled:    false
            prefix:     /protected-uploads
```

Les valeurs sont prises dans cet ordre : votre configuration, puis les valeurs du bundle, puis celles des autres bundles Austral.

## Paramètre

| Paramètre | Défaut | Rôle |
|-----------|--------|------|
| `austral.file.public.path` | `public` | Dossier public, par rapport à la racine du projet |

## Routes

| Nom | Adresse |
|-----|---------|
| `austral_entity_file_thumbnail` | `/thumbnail/{entityKey}/{id}/{fieldname}/{type}/{mode}/{width}x{height}/{value}.{extension}` |
| `austral_entity_file_download` | `/download/{entityKey}/{id}/{fieldname}/{value}.{extension}` |

Créez les adresses avec `image()` et `download()`, jamais à la main.

## Commandes

| Commande | Rôle |
|----------|------|
| `austral:file:compress` | Compresse les images existantes |
| `austral:entity-file:visibility [entité] [champ] [--dry-run]` | Déplace les fichiers après un [changement de visibilité](fichiers-prives.md#changer-la-visibilité-dun-champ) |

## Services

| Alias | Classe (`Austral\EntityFileBundle\…`) | Rôle |
|-------|---------------------------------------|------|
| `austral.entity_file.uploader` | `File\Upload\FileUploader` | Ranger, copier, supprimer un fichier |
| `austral.entity_file.remote_file_importer` | `File\Import\RemoteFileImporter` | [Importer depuis une adresse](fichiers-en-php.md#importer-un-fichier-depuis-une-adresse) |
| `austral.entity_file.link.generator` | `File\Link\Generator` | Créer les adresses |
| | `File\Link\ThumbnailSigner` | [Signer](images.md#des-adresses-signées) l'adresse d'une miniature : `sign($url)`, `verify()` |
| `austral.entity_file.image` | `File\Image\Image` | Transformer une image |
| `austral.entity_file.image.render` | `File\Image\ImageRender` | Créer les miniatures |
| `austral.entity_file.cropper` | `File\Cropper\Cropper` | Créer les recadrages |
| `austral.entity_file.compression` | `File\Compression\Compression` | Compresser |
| `austral.entity_file.downloader` | `File\Download\FileDownloader` | Trouver un fichier à télécharger |
| `austral.entity_file.uploads.config` | `Configuration\UploadsConfiguration` | Règles d'envoi |
| `austral.entity_file.cropper.config` | `Configuration\CropperConfiguration` | Recadrages |
| `austral.entity_file.image_size.config` | `Configuration\ImageSizeConfiguration` | Dimensions |
| `austral.entity_file.compression.config` | `Configuration\CompressionConfiguration` | Compression |

L'autowiring par classe fonctionne. Avec `$container->get()`, utilisez l'alias.

## Événements écoutés

| Événement | Action |
|-----------|--------|
| `austral.event.entity.initialise.mapping` | Lit les attributs des champs |
| `austral.entity_manager.duplicate` | Donne un nouveau nom au fichier de la copie |
| `austral.entity_manager.push.after` | Copie le fichier |
| `preRemove` (Doctrine) | Supprime les fichiers de l'entité |

Avec form-bundle : `austral.form.configure_after`, `austral.form.field.build`, `austral.form.submit` et `austral.form.save_before`. Avec admin-bundle : `austral.admin.configuration_check`.

## Déclarer une règle depuis un bundle

> Cette partie s'adresse aux auteurs de bundles.

Un paramètre nommé `austral_entity_file.<uploads|cropper|image_size>.<nom_du_bundle>` est ajouté à la configuration. Le projet peut toujours changer ces valeurs.

```yaml
parameters:
    austral_entity_file.uploads.shop_bundle:
        product_image:
            size:       { max: '8M' }
            mimeTypes:  [ image/jpeg, image/png ]
```

## Erreurs fréquentes

| Message ou symptôme | Cause |
|---------------------|-------|
| `image()` renvoie `null` | Champ vide, ou fichier absent du disque |
| `… uses …Trait but does not implement …CropperInterface` | Interface oubliée sur l'entité |
| `… cropper name is not defined` | Recadrage absent de la configuration |
| `The private field … stores its files in the public folder` | `private.path` ou `Path` désigne un dossier public |
| `Variable "austral_entity_file" does not exist` | Le nom s'écrit avec un tiret bas, pas un point : `austral_entity_file_path` |

## Migrer depuis la 3.1

Les changements incompatibles sont dans le fichier `UPGRADE-4.0.md` du dépôt. À retenir :

- les annotations deviennent des attributs, dans `Austral\EntityFileBundle\Attribute` ;
- `virtualnameField` s'écrit `virtualNameField` ;
- les routes s'importent depuis `@AustralEntityFileBundle/config/routes.yaml` ;
- une entité avec recadrage doit implémenter `CropperInterface`.
