# Les formulaires

[Sommaire](README.md)

Cette page concerne les formulaires Austral (form-bundle 4), donc l'administration. Avec un formulaire Symfony ordinaire, voyez [Les fichiers en PHP](fichiers-en-php.md).

## Ajouter le champ

```php
use Austral\FormBundle\Field\UploadField;

$formMapper->add(UploadField::create('image'));
```

Le nom est celui de la propriété. Tout le reste vient des [attributs de l'entité](champs-fichier.md) :

| Réglage du champ | Origine |
|------------------|---------|
| Taille maximale, types acceptés | Règle d'envoi |
| Dimensions de l'image | `ImageSize` |
| Recadrages proposés | `Croppers` |
| Fichier obligatoire | `isRequired` |

Une valeur donnée dans l'administration l'emporte :

```php
$formMapper->add(UploadField::create('image')->setMaxSize('2M'));
```

## Ce que le bundle ajoute

| Ajout | Quand |
|-------|-------|
| Suppression du fichier (`<champ>DeleteFile`) | Le fichier n'est pas obligatoire |
| Données de recadrage | Le champ a des recadrages et l'entité implémente `CropperInterface` |
| Fenêtre d'édition (`popup-editor-<champ>`) | Le fichier peut être supprimé, recadré, ou possède un nom ou un texte alternatif |

Avec `virtualNameField` et `altField`, la fenêtre d'édition contient deux champs de texte : le nom du fichier et, pour une image, son texte alternatif. Si vous déclarez vous-même un de ces champs dans l'administration, le vôtre est gardé.

> `altField` n'apparaît que si **tous** les types acceptés par la règle sont des images.

## Le parcours d'un envoi

1. Le visiteur envoie le formulaire.
2. La taille, le type, les dimensions et la sécurité des SVG sont contrôlés.
3. Si `isRequired` vaut `true`, l'absence de fichier est une erreur. Un fichier déjà enregistré suffit.
4. Avant l'enregistrement de l'entité, le fichier est rangé, recadré ou supprimé.

En cas de problème pendant l'étape 4, une `FormUploadException` est levée.

## Les SVG

Un SVG peut contenir du code. Le bundle lit le fichier et le refuse s'il y trouve :

- une balise `script`, `foreignObject`, `iframe`, `audio`, `video` ou une balise HTML ;
- un attribut comme `onload` ;
- un lien `javascript:`, ou un lien vers autre chose qu'une adresse web, un élément du fichier ou une image ;
- une image, une police ou un style pris sur un autre site ;
- un `@import` dans un style, par exemple une police Google ;
- une entité déclarée dans l'en-tête (`<!ENTITY …>`), présente dans certains anciens exports d'Illustrator.

Dans ces deux derniers cas, exportez de nouveau le fichier, avec les textes transformés en tracés. Un fichier qui embarque une image de plus de 10 Mo environ est aussi refusé, comme illisible.

La contrainte s'emploie aussi dans un formulaire Symfony :

```php
use Austral\EntityFileBundle\Validator\SvgSecurity;

$builder->add('logo', FileType::class, ['constraints' => [new SvgSecurity()]]);
```

## La page de configuration

Avec admin-bundle, la page `/austral-admin/status-configuration` a une catégorie « Téléchargements ». Elle montre chaque règle et chaque champ : taille, types, dossier, visibilité. Une règle sans taille maximale, ou qui accepte tous les types (`*/*`), y est signalée.
