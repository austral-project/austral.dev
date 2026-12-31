# Generate an entity

[Contents](README.md)

```bash
php bin/console austral:make:entity Recipe
```

The command refuses to overwrite a file that exists: it is used to create, not to change. To add fields afterwards, use `make:entity` of Symfony:

```bash
php bin/console make:entity Recipe
```

## What is created

| File | Content |
|---------|---------|
| `src/Entity/Recipe.php` | Extends `Austral\EntityBundle\Entity\Entity`, with a UUID identifier. Table `app_recipe` |
| `src/Repository/RecipeRepository.php` | Empty, extends `EntityRepository` of Austral |
| `src/EntityManager/RecipeEntityManager.php` | Linked to `Recipe`, ready to be injected |

The role of these three classes is explained in [entity-bundle](../../entity-bundle/en/README.md#how-the-pieces-fit-together).

A name with a subfolder is accepted: `austral:make:entity 'Blog\Post'` creates `App\Entity\Blog\Post`. Keep the quotes, otherwise the terminal removes the backslash.

The table takes the last name: `Blog\Post` gives `app_post`. If another entity already has it, the subfolder is added: `Shop\Post` gives `app_shop_post`. If this name is taken too, the command stops without writing anything.

## The capabilities

Each capability is a question, and an option to answer it in advance. `--no-<name>` answers no.

| Option | Bundle needed | What it adds |
|--------|-------------------|-------------------|
| `--timestampable` | entity-bundle | Dates `created` and `updated`, filled in by themselves |
| `--translate` | entity-translate-bundle | A second entity for the translated fields |
| `--file` | entity-file-bundle | What is needed to save files |
| `--cropper` | entity-file-bundle | The cropping of the images. Needs `--file` |
| `--domain` | domain-bundle | A content specific to a domain |
| `--components` | content-block-bundle | A page made of blocks |

```bash
php bin/console austral:make:entity Recipe --timestampable --no-translate --file --no-cropper --no-domain --no-components
```

## Without questions

With `--no-interaction` (or `-n`), a capability that is not given is refused, and the fields are not asked for. The command shows a warning of MakerBundle, without consequence.

```bash
php bin/console austral:make:entity Recipe --timestampable -n
```

It is the mode to use from a script. Then add the fields in the class.

## A translated entity

```bash
php bin/console austral:make:entity Article --translate
```

Two entities are created:

| Entity | What you put in it |
|--------|----------------------|
| `Article` | What is common to all the languages: reference, date, category |
| `ArticleTranslate` | What changes with the language: title, text. One row per language |

The command offers to add the fields to `ArticleTranslate`. For those of `Article`, then run `make:entity Article`.

> Do not use `--admin` here: the module would be created before the fields of `Article`. Run `austral:make:admin Article` when both entities are complete.

The rest is in [entity-translate-bundle](../../entity-translate-bundle/en/README.md).

## An entity with files

`--file` prepares the entity. Add the field and its upload rule yourself:

```php
use Austral\EntityFileBundle\Attribute as AustralFile;

#[ORM\Column(length: 255, nullable: true)]
#[AustralFile\UploadParameters(configName: 'default_image')]
private ?string $image = null;
```

Without this attribute, `austral:make:admin` sees an ordinary text and creates a `TextField`. The other attributes, `ImageSize` and `Croppers`, are described in [entity-file-bundle](../../entity-file-bundle/en/champs-fichier.md).

On a translated entity, the field can be in either of the two classes. In `ArticleTranslate`, each language has its image.

## An entity by domain

`--domain` sets the `#[DomainFilter]` attribute. Three options set its arguments:

| Option | Default | Effect |
|--------|------------|-------|
| `--domain-auto-id` | yes | The item belongs to one domain, the one where it is created |
| `--domain-for-all` | no | The item can belong to all the domains |
| `--domain-auto-attachement` | yes | An item without a domain is attached to the current domain |

For an item that belongs to several domains, refuse the first two:

```bash
php bin/console austral:make:entity Offer --domain --no-domain-auto-id --no-domain-for-all
```

The entity then receives a `domainIds` property. `austral:make:admin` does not create a field for it: add it yourself. See [domain-bundle](../../domain-bundle/en/entites.md).

## An entity with blocks

```bash
php bin/console austral:make:entity Recipe --components --admin
```

The entity receives `ComponentsInterface` and its trait, and the form receives the block editor, in the `master` area. With `--translate`, they go to `RecipeTranslate`: each language has its own blocks.

You still have to show the blocks on your site: see [content-block-bundle](../../content-block-bundle/en/README.md#first-page-of-blocks).

## Next

The command ends with the list of what remains to be done. In general: complete the fields, [generate the module](module-admin.md), then create the migration.
