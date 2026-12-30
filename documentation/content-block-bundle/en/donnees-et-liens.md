# Data and links

[Contents](README.md)

## A dynamic block

A dynamic block shows data calculated at each visit: latest recipes, form, results. A **data provider** prepares them:

```php
<?php

declare(strict_types=1);

namespace App\ContentBlock;

use App\Entity\Recipe;
use Austral\ContentBlockBundle\DataProvider\DataProviderInterface;
use Austral\ContentBlockBundle\Render\RenderContext;
use Austral\ContentBlockBundle\Tree\Block;
use Doctrine\ORM\EntityManagerInterface;

final class LatestRecipesProvider implements DataProviderInterface
{
  public function __construct(private readonly EntityManagerInterface $entityManager)
  {
  }

  public static function getName(): string
  {
    return 'latest-recipes';
  }

  public function provide(Block $block, RenderContext $context): array
  {
    $limit = (int) ($block->values['number'] ?? 3);

    return [
      'recipes' => $this->entityManager->getRepository(Recipe::class)->findBy([], ['title' => 'ASC'], $limit),
    ];
  }
}
```

Then create a component with a `number` field, and choose `latest-recipes` in "Data provider". Its template reads `data`:

```twig
<ul>
  {% for recipe in data.recipes %}
    <li>{{ recipe.title }}</li>
  {% endfor %}
</ul>
```

- `$block->values` contains the settings of the editor.
- `$context` gives `locale`, `channel`, `owner`, `request` and `extra`. `owner` and `request` can be `null`.
- The class is found by itself with `autoconfigure: true`. Otherwise, add the tag `austral_content_block.data_provider`.
- An unknown name gives `data = []` and a warning in the log.

## Make an entity selectable

Nothing is offered by default. An entity can be chosen, or targeted by a link, only with the `#[ContentBlockTarget]` attribute:

```php
use Austral\ContentBlockBundle\Attribute\ContentBlockTarget;

#[ContentBlockTarget(label: 'recipe.target', orderBy: 'title', enabledProperty: 'isPublished')]
class Recipe extends Entity
```

| Option | Default | Role |
|--------|------------|------|
| `label` | Short name of the class | Key of the `austral` domain |
| `object` | `true` | Offered in the `object` and `objects` fields |
| `link` | `true` | Offered in the internal links |
| `orderBy`, `orderType` | `null`, `ASC` | Sorting of the list |
| `repositoryMethod` | `null` | Method of the repository that gives the list, instead of all the entities |
| `enabledProperty` | `null` | Boolean property. When it is false, the entity is neither offered, nor shown, nor linked |

- The name shown comes from `__toString()`.
- For a translated entity, put the attribute on the main entity. `enabledProperty` is also looked for on the translation.
- A property without a reading method throws a `LogicException`.

> **Security.** Without `enabledProperty`, a draft chosen in a block is shown on the site.

## Choose objects

The `object` and `objects` fields give references. A function loads the entities:

```twig
{% set recipe = austral_content_block_object(values.recipe) %}
{% if recipe %}
  <h3>{{ recipe.title }}</h3>
{% endif %}

{% for recipe in austral_content_block_objects(values.recipes) %}
  <h3>{{ recipe.title }}</h3>
{% endfor %}
```

A deleted or disabled object is missing from the result. A translated entity is given with its current translation.

## The internal links

An editor chooses a page or a recipe in the "Link selector", from a button field or a rich text. The bundle saves the entity, not its address: if the address changes, the link follows.

The address comes from a `LinkResolverInterface` service. seo-bundle provides it. Without it, an internal link leads to `#`: write yours.

```php
<?php

declare(strict_types=1);

namespace App\ContentBlock;

use App\Entity\Recipe;
use Austral\Contracts\Link\LinkResolverInterface;
use Austral\Contracts\Link\ResolvedLink;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsAlias(LinkResolverInterface::class)]
final class RecipeLinkResolver implements LinkResolverInterface
{
  public function __construct(
    private readonly EntityManagerInterface $entityManager,
    private readonly UrlGeneratorInterface $urlGenerator,
  ) {
  }

  public function resolve(string $entityClass, string $id): ?ResolvedLink
  {
    $recipe = 'Recipe' === $entityClass ? $this->entityManager->find(Recipe::class, $id) : null;

    return null !== $recipe
      ? new ResolvedLink($this->urlGenerator->generate('app_recipe_show', ['id' => $id]), $recipe->getTitle(), $recipe)
      : null;
  }
}
```

`$entityClass` is here the short name of the class.

In a template, an internal link does not have its address yet: `values.link.href` contains a marker, replaced in the final HTML. Show it as it is with `{{ values.link.href }}`, without cutting or comparing it.

In a text saved by your code, an internal link is written like this:

```html
<a href="#INTERNAL_LINK_Recipe:6ed08222-663a-4865-8e42-40b626169985#">the soup</a>
```

A link to an entity that is disabled, deleted or without an attribute leads to `#`. A button to a class without an attribute is `null`, or only has its anchor.

## Structured data

With seo-bundle, the blocks fill in the structured data (JSON-LD) of their page. Give a role to the fields of the component:

| Role | Field types | Effect |
|------|----------------|-------|
| FAQ question | `title`, `text`, `textarea` | A question |
| FAQ answer | `text`, `textarea`, `wysiwyg` | Its answer |
| Objects listed by the page | `object`, `objects` | The elements of the list of the page |

The question and the answer are at the same level: in the block, or in a list for one question per row.

For the FAQ, then add the type "FAQPage (content blocks, questions and answers)" in the "Structured data" module.

A data provider can also give the objects it shows. It then implements `ItemListDataProviderInterface`:

```php
public function items(Block $block, RenderContext $context, int $limit): iterable
{
  return $this->repository->findBy([], ['title' => 'ASC'], $limit);
}
```

Give the same objects as `provide()`, in the same order.

> A library called by `austral_library()` is not read. For its FAQ to count, place it as a block in the page.
