# Extend

[Contents](README.md)

> Page for the authors of bundles and themes.

With `autoconfigure: true`, your classes are found by their interface. Otherwise, add the tag:

| Interface (`Austral\ContentBlockBundle\…`) | Tag |
|--------------------------------------------|-----|
| `Field\FieldTypeInterface` | `austral_content_block.field_type` |
| `Bridge\Admin\FieldForm\FieldFormBuilderInterface` | `austral_content_block.field_form_builder` |
| `DataProvider\DataProviderInterface` | `austral_content_block.data_provider` |
| `Link\Selector\LinkSelectorProviderInterface` | `austral_content_block.link_selector_provider` |

## Create a field type

A rating from 0 to 5:

```php
<?php

declare(strict_types=1);

namespace App\Field;

use Austral\ContentBlockBundle\Entity\Interfaces\ComponentValueInterface;
use Austral\ContentBlockBundle\Exception\InvalidFieldValueException;
use Austral\ContentBlockBundle\Field\AbstractFieldType;
use Austral\ContentBlockBundle\Field\FieldContext;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class RatingType extends AbstractFieldType
{
  public static function getName(): string
  {
    return 'rating';
  }

  public function configureOptions(OptionsResolver $resolver): void
  {
    $resolver->setDefault('max', 5)->setAllowedTypes('max', 'int');
  }

  public function normalize(ComponentValueInterface $value, FieldContext $context): void
  {
    if ((int) $value->getContent() > $context->option('max'))
    {
      throw new InvalidFieldValueException('field.rating.max', ['%max%' => $context->option('max')], 'The rating is too high.');
    }
  }

  protected function resolveValue(ComponentValueInterface $value, FieldContext $context): ?int
  {
    $content = $this->text($value);

    return null !== $content ? min((int) $content, $context->option('max')) : null;
  }
}
```

```yaml
# translations/austral.en.yaml
content_block:
  field_types:
    rating: Rating
field:
  rating:
    max: The rating cannot be more than %max%.
```

| Method | Role |
|---------|------|
| `getName()` | Name of the type, saved in the database |
| `configureOptions()` | Options allowed |
| `normalize()` | Checks and cleans the value when saving |
| `resolveValue()` | Value given to the template |
| `emptyValue()` | Value of an empty field, `null` by default |
| `isDynamic()` | `true` if the value depends on the request: the HTML is then not cached |
| `hasValue()` | `false` for a simple element of the editor |

- The value is a text, a number, a boolean, a date, a value object or an array. Never an entity nor a service.
- The type appears in the "Other" family.
- The record of the component only shows the options known by the bundle. An option specific to your type is given in PHP, with `setOptions()`.

### Its form

Without a form, the value is typed as a text. Otherwise:

```php
<?php

declare(strict_types=1);

namespace App\Field;

use Austral\ContentBlockBundle\Bridge\Admin\FieldForm\FieldFormBuilderInterface;
use Austral\ContentBlockBundle\Bridge\Admin\FieldForm\FieldFormContext;
use Austral\FormBundle\Field\NumberField;
use Austral\FormBundle\Mapper\FormMapper;

final class RatingFieldFormBuilder implements FieldFormBuilderInterface
{
  public function supports(string $type): bool
  {
    return 'rating' === $type;
  }

  public function build(FormMapper $mapper, FieldFormContext $context): void
  {
    $mapper->add(NumberField::create('content', [
      'label' => $context->label(),
      'required' => $context->isRequired(),
    ]));
  }
}
```

The form writes in a `ComponentValue`. Use its properties: `content`, `date`, `image`, `file`, those of the links, or `data` with a `getter` and a `setter`. The fields are those of [form-bundle](../../form-bundle/en/champs.md).

Yours come before those of the bundle: you can therefore also replace the form of a provided type.

### A value object

The cache only reads the classes it knows. Declare yours:

```yaml
# config/services.yaml
services:
    App\Field\RatingType:
        autoconfigure: true
        tags:
            - { name: austral_content_block.value_class, class: App\Value\Rating }
```

The class is `final`, without an entity nor a service, and without `__wakeup()`, `__unserialize()`, `__destruct()` nor `Serializable`. Otherwise, the container is not built.

Without a declaration, everything works, but the blocks that use it are built again at each visit.

## A group in the link selector

The bundle offers one group per entity, with a simple list. For a tree or a search in the database, write yours:

```php
<?php

declare(strict_types=1);

namespace App\ContentBlock;

use App\Entity\Recipe;
use Austral\ContentBlockBundle\Link\Selector\LinkSelectorGroup;
use Austral\ContentBlockBundle\Link\Selector\LinkSelectorItem;
use Austral\ContentBlockBundle\Link\Selector\LinkSelectorProviderInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 10)]
final class RecipeLinkSelectorProvider implements LinkSelectorProviderInterface
{
  public function __construct(private readonly EntityManagerInterface $entityManager)
  {
  }

  public function groups(): iterable
  {
    yield new LinkSelectorGroup('Recipe', 'Recipes', 'All the published recipes');
  }

  public function items(string $group, ?string $parent = null, ?string $search = null): iterable
  {
    foreach ($this->entityManager->getRepository(Recipe::class)->findBy(['isPublished' => true], ['title' => 'ASC'], 100) as $recipe)
    {
      if (null === $search || false !== mb_stripos($recipe->getTitle(), $search))
      {
        yield $this->item($recipe);
      }
    }
  }

  public function describe(string $key): ?LinkSelectorItem
  {
    $recipe = str_starts_with($key, 'Recipe:') ? $this->entityManager->find(Recipe::class, substr($key, 7)) : null;

    return null !== $recipe ? $this->item($recipe) : null;
  }

  private function item(Recipe $recipe): LinkSelectorItem
  {
    return new LinkSelectorItem('Recipe:'.$recipe->getId(), $recipe->getTitle(), '/recipes/'.$recipe->getId());
  }
}
```

- The key of an element is `<short name of the class>:<identifier>`, of a [selectable](donnees-et-liens.md#make-an-entity-selectable) entity with `link: true`. The others are ignored.
- A group with the identifier of an existing group replaces it if its priority is higher. The one of the bundle is 0.
- For a tree, pass `hasChildren: true` to the element. `items()` then receives its key in `$parent`.
- `describe()` gives the name of a link already saved. If it returns `null` everywhere, the link is not accepted.

## Know whether a block can be placed

```php
use Austral\ContentBlockBundle\Placement\ParentContext;
use Austral\ContentBlockBundle\Placement\PlacementRules;

$context = ParentContext::forOwner($recipe, 'master');
$decision = $this->placementRules->canPlace($component, $context);
$decision->allowed;
$decision->reason;
```

`$context->withParent($container)` gives the inside of a container, and `withParent($layout, 'left')` a slot. The reason has a text: `content_block.placement.<reason>`.

## Show a block yourself

`ContentBlockRenderer::normalize($tree, $context)` gives a tree as an array, with the links resolved. `ComponentLoader` provides the tree, and `RenderContextFactory::create('web', $recipe)` the context.
