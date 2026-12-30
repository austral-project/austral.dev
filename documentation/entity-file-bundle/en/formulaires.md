# Forms

[Contents](README.md)

This page is about the Austral forms (form-bundle 4), so the back office. With an ordinary Symfony form, see [Files in PHP](fichiers-en-php.md).

## Add the field

```php
use Austral\FormBundle\Field\UploadField;

$formMapper->add(UploadField::create('image'));
```

The name is the one of the property. Everything else comes from the [attributes of the entity](champs-fichier.md):

| Setting of the field | Origin |
|------------------|---------|
| Maximum size, accepted types | Upload rule |
| Dimensions of the image | `ImageSize` |
| Crops offered | `Croppers` |
| Required file | `isRequired` |

A value given in the back office wins:

```php
$formMapper->add(UploadField::create('image')->setMaxSize('2M'));
```

## What the bundle adds

| Addition | When |
|-------|-------|
| Deletion of the file (`<field>DeleteFile`) | The file is not required |
| Cropping data | The field has crops and the entity implements `CropperInterface` |
| Edit dialog (`popup-editor-<field>`) | The file can be deleted, cropped, or has a name or an alternative text |

With `virtualNameField` and `altField`, the edit dialog contains two text fields: the name of the file and, for an image, its alternative text. If you declare one of these fields yourself in the back office, yours is kept.

> `altField` only appears if **all** the types accepted by the rule are images.

## The path of an upload

1. The visitor sends the form.
2. The size, the type, the dimensions and the safety of the SVG files are checked.
3. If `isRequired` is `true`, a missing file is an error. A file already saved is enough.
4. Before the entity is saved, the file is stored, cropped or deleted.

If there is a problem during step 4, a `FormUploadException` is thrown.

## SVG files

An SVG file can contain code. The bundle reads the file and refuses it if it finds:

- a `script`, `foreignObject`, `iframe`, `audio`, `video` tag or an HTML tag;
- an attribute such as `onload`;
- a `javascript:` link, or a link to something other than a web address, an element of the file or an image;
- an image, a font or a style taken from another site;
- an `@import` in a style, for example a Google font;
- an entity declared in the header (`<!ENTITY …>`), found in some old Illustrator exports.

In the last two cases, export the file again, with the texts converted to outlines. A file that embeds an image of more than about 10 MB is also refused, as unreadable.

The constraint can also be used in a Symfony form:

```php
use Austral\EntityFileBundle\Validator\SvgSecurity;

$builder->add('logo', FileType::class, ['constraints' => [new SvgSecurity()]]);
```

## The configuration page

With admin-bundle, the page `/austral-admin/status-configuration` has an "Uploads" category. It shows each rule and each field: size, types, folder, visibility. A rule without a maximum size, or that accepts every type (`*/*`), is reported there.
