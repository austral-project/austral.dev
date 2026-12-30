# The editor in your forms

[Contents](README.md)

## Add an editor

One `ContentBlockField` per area, in `configureFormMapper()`:

```php
use Austral\ContentBlockBundle\Bridge\Admin\Form\ContentBlockField;

$event->getMapper()->addFieldset('content', 'fieldset.content')
  ->add(ContentBlockField::create('master'));
```

The blocks are saved with the entity, in the same submission. You have no listener to write.

| Option | Default | Role |
|--------|------------|------|
| `owner` | `auto` | Which entity carries the blocks: see [Translated content](#translated-content) |
| `label` | `false` | Title of the field |

The field is named `contentBlocks_<area>`.

## Several areas

`master` is always there. Declare the others, with the short name of the class:

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    areas:
        Recipe: [sidebar, footer]
```

```php
->add(ContentBlockField::create('sidebar'))
```

```twig
<aside>{{ austral_content_block(recipe, 'sidebar') }}</aside>
```

The name of an area contains letters, digits, `_` and `-`.

> The editor of an area that is not declared throws a `LogicException` with `kernel.debug`. Without it, it is shown and a warning goes to the log.

The "Configuration status" page of the back office lists the areas, and reports those that have blocks without being declared.

### Limit an area

```yaml
austral_content_block:
    areas:
        Recipe:
            sidebar: ~
            hero:
                containers: [banner]
                max: 1
                auto: banner
```

| Option | Default | Role |
|--------|------------|------|
| `containers` | `[]`, all | Keynames of the containers accepted |
| `max` | `null`, no limit | Number of containers |
| `auto` | `null` | Keyname of a container added automatically when the area has none |

- The `auto` container can be neither deleted, nor moved, nor duplicated. It can be disabled. It must be part of `containers` if this list exists.
- The limits apply to the containers that are added or moved. Those that were already there do not block saving.
- `containers` does not reserve a container for the area. To forbid it elsewhere, add a [restriction](composants.md#where-to-place-a-component).

## Translated content

With an entity translated by [entity-translate-bundle](../../entity-translate-bundle/en/README.md), choose who carries the blocks:

| Need | Who implements `ComponentsInterface` |
|--------|--------------------------------------|
| Different blocks for each language | The translation, `RecipeTranslate` |
| The same blocks for all the languages | The main entity, `Recipe` |
| Both | Both classes, with areas that have different names |

The form and the display always receive the main entity:

```php
$fieldset->add(ContentBlockField::create('master'));
```

```twig
{{ austral_content_block(recipe) }}
```

The bundle finds the right entity by itself. When both carry blocks, give `owner` in the form:

```php
$fieldset
  ->add(ContentBlockField::create('shared', ['owner' => 'object']))
  ->add(ContentBlockField::create('master', ['owner' => 'translation']));
```

| `owner` | Blocks edited |
|---------|----------------|
| `auto` | Those of the entity of the form if it carries some, otherwise those of its current translation |
| `object` | Those of the entity of the form |
| `translation` | Those of its current translation |

When shown, the main entity comes first: its translation is only used if it has no block in this area. Without a translation in the current language, the reference one is used.

> Changing your choice afterwards does not move the blocks already created.

## Another channel than the site

An entity used to write an email has its own [channel](templates.md#the-channels). The editor then only offers the components that have a template for it:

```php
public function getContentBlockChannel(): string
{
  return 'email';
}
```

## Checks of the server

When saving, the bundle checks:

- the place of each block that is added or moved;
- the anchor and the CSS class;
- the required fields visible in the chosen variant;
- each value, according to its field type.

> "Required" is only checked for the fields of the first level of a block, except lists and groups. In your templates, always test that a value exists.
