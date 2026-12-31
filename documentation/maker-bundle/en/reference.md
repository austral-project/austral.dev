# Reference

[Contents](README.md)

The bundle has neither a configuration, nor a route, nor an event, nor a public service. It only exists in the `dev` environment.

## austral:make:entity

`austral:make:entity [options] [<name>]`

| Option | Without the option | Role |
|--------|---------------|------|
| `--timestampable` | Asked for | Dates of creation and change |
| `--translate` | Asked for | Translation entity |
| `--file` | Asked for | Files |
| `--cropper` | Asked for if `--file` | Cropping of the images |
| `--domain` | Asked for | Filter by domain |
| `--domain-auto-id` | Asked for if `--domain`, yes | One domain per item |
| `--domain-for-all` | Asked for if `--domain`, no | Common to all the domains |
| `--domain-auto-attachement` | Asked for if `--domain`, yes | Attachment to the current domain |
| `--components` | Asked for | Content blocks |
| `--fields` | Asked for | Run `make:entity` at the end. No effect with `-n` |
| `--admin` | No | Run `austral:make:admin` at the end |

All of them, except `--admin`, have a negative form: `--no-translate`. A question that is not asked with `-n` means no, except for the two domain options marked "yes".

Only the capabilities of the installed bundles are offered. `--help` gives the list of your project.

## austral:make:admin

`austral:make:admin [options] [<entity>]`

| Option | Default | Role |
|--------|------------|------|
| `--key` | The name of the entity: `BlogPost` gives `blog-post` | Key of the module |
| `--parent` | Asked for, none with `-n` | Keys of the parent, separated by `/` |

The key of the translations follows the path: `--parent=cooking --key=recipes` gives `pages.names.cookingRecipes`.

## Error messages

| Message | Cause |
|---------|-------|
| `The file "…" can't be generated because it already exists.` | The class exists. Nothing was written |
| `The capability "cropper" needs the capability "file"` | Add `--file` |
| `The entity "…" must be in the namespace "App" of the application.` | Give a name without a foreign namespace |
| `The entity "…" does not exist` | The name is wrong, or the entity is not created |
| `"…" is not an entity managed by Doctrine.` | The class is not in the folders read by Doctrine |
| `The entity manager "…" does not exist` | Write `App\EntityManager\<Name>EntityManager`: see [entity-bundle](../../entity-bundle/en/README.md#first-example) |
| `The table "…" of the entity "…" is already the one of "…"` | Another entity has this table. Change the name of the new one |
| `The key "…" of the module must contain only…` | Key refused: only letters, digits, `_` and `-` |
| `The key "…" is the one of a page of the admin` | Reserved key. Give another one with `--key` |
| `The parent "…" is not a module of the admin` | The parent does not exist. The message gives the list of the modules |
| `The admin has already a module "…"` | Key already taken in this place |
| `…: the file could not be changed safely. Add:` | The translation file could not be changed. Copy the text shown into it |

## Change the prefix of the tables

`app_` is the default prefix. For another one, override this service:

```yaml
# config/services.yaml
when@dev:
    services:
        Austral\MakerBundle\Entity\EntityContextFactory:
            arguments:
                $capabilities: '@Austral\MakerBundle\Capability\CapabilityRegistry'
                $tablePrefix: 'shop_'
```

The file templates of the bundle cannot be replaced.

## Add a question

> Part for the authors of bundles and themes.

A capability is a service that implements `Austral\MakerBundle\Capability\CapabilityInterface`. It becomes a question and an option of `austral:make:entity`. Here, a `slug` field:

```php
<?php

declare(strict_types=1);

namespace App\Maker;

use Austral\MakerBundle\Capability\CapabilityInterface;
use Austral\MakerBundle\Entity\EntityContext;

final class SlugCapability implements CapabilityInterface
{
  public function getName(): string
  {
    return 'slug';
  }

  public function getQuestion(): string
  {
    return 'Does the entity have a slug?';
  }

  public function getRequires(): array
  {
    return [];
  }

  public function getOptions(): array
  {
    return ['slug-unique' => ['question' => 'Is the slug unique?', 'default' => true]];
  }

  public function isAvailable(): bool
  {
    return true;
  }

  public function apply(EntityContext $context): void
  {
    $unique = $context->getOption('slug-unique', true) ? 'true' : 'false';
    $context->getMaster()
      ->addProperty(<<<PHP
          #[ORM\\Column(length: 190, unique: {$unique})]
          private ?string \$slug = null;
        PHP)
      ->addMethod(<<<'PHP'
          public function getSlug(): ?string
          {
            return $this->slug;
          }
        PHP)
      ->addMethod(<<<'PHP'
          public function setSlug(string $slug): static
          {
            $this->slug = $slug;

            return $this;
          }
        PHP);
  }

  public function getNextSteps(EntityContext $context): array
  {
    return ['Fill the slug before the entity is saved.'];
  }
}
```

The bundle does not exist in production: declare the class for `dev` only, and take its folder out of the automatic loading.

```yaml
# config/services.yaml
services:
    App\:
        resource: '../src/'
        exclude: [ '../src/Entity/', '../src/Kernel.php', '../src/Maker/' ]

when@dev:
    services:
        App\Maker\SlugCapability:
            tags:
                - { name: austral_maker.capability, priority: 50 }
```

| Method | Role |
|---------|------|
| `getRequires()` | Names of the capabilities needed, such as `file` for `cropper` |
| `getOptions()` | Questions asked only if the capability is accepted |
| `isAvailable()` | `false`: the question is not offered |
| `apply()` | Changes the generated classes |
| `getNextSteps()` | Advice shown at the end |

`$context->getMaster()` is the entity, `$context->getTranslate()` its translation, or `null`. On each one: `addUse()`, `addInterface()`, `addTrait()`, `addClassAttribute()`, `addProperty()`, `addConstructorLine()`, `addMethod()` and `setToString()`.

The priority gives the order of the questions. Those of the bundle go from 500 (dates) to 100 (domains). A capability comes after those it needs.
