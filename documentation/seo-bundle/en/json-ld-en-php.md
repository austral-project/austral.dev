# JSON-LD in PHP

[Contents](README.md)

> Page for the authors of bundles and themes.

The attribute and the module are enough most of the time: see [Structured data](donnees-structurees.md). This page covers what they do not do.

| Need | To write |
|--------|----------|
| An element built entirely in PHP | [A provider](#write-a-provider) |
| A calculated value, which can be used in the module | [A variable](#add-a-variable) |
| A type missing from the catalog | [A type](#add-a-type) |
| The list of a page, without going through its controller | [A list resolver](#give-the-list-of-a-page) |

## Write a provider

```php
<?php

declare(strict_types=1);

namespace App\JsonLd;

use App\Entity\Recipe;
use Austral\SeoBundle\JsonLd\JsonLdContext;
use Austral\SeoBundle\JsonLd\JsonLdProviderInterface;

final class RecipeVideoProvider implements JsonLdProviderInterface
{
  public function nodes(JsonLdContext $context): iterable
  {
    $recipe = $context->getObject();
    if (!$recipe instanceof Recipe || null === $context->url)
    {
      return [];
    }

    return [[
      '@type' => 'VideoObject',
      '@id' => $context->url.'#video',
      'name' => $recipe->getTitle(),
    ]];
  }
}
```

With the autoconfiguration, there is nothing to declare. Otherwise, use the tag `austral_seo.json_ld_provider`.

| `JsonLdContext` | Content |
|-----------------|---------|
| `getObject()` | The entity of the page, or `null`. Loaded at the first call |
| `url`, `homepageUrl` | Complete addresses of the page and of the homepage |
| `isHomepage` | Homepage |
| `urlContext` | Language and domain |
| `urlParameter`, `indexedUrl` | Address of the page, `null` without an entity |

- An element without `@type` is ignored.
- Two elements with the same `@id`: the provider with the highest priority wins. Yours (0) comes before the one of the module (-100). `@id` = address + `#recipe` therefore replaces the recipe of the module.
- An exception is written in the logs, and the page is shown without these elements.
- A protected page calls no provider.

Do not escape the values: the bundle encodes everything, including `<` and `&`.

## Add a variable

```php
<?php

declare(strict_types=1);

namespace App\Seo;

use App\Entity\Recipe;
use Austral\SeoBundle\Event\JsonLdVariablesEvent;
use Austral\SeoBundle\JsonLd\Variable\Variable;
use Austral\SeoBundle\JsonLd\Variable\VariableGroup;
use Austral\SeoBundle\JsonLd\Variable\VariableType;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: JsonLdVariablesEvent::NAME)]
final class RecipeVariablesListener
{
  public function __invoke(JsonLdVariablesEvent $event): void
  {
    if (Recipe::class === $event->getClass() && VariableGroup::Object === $event->getGroup())
    {
      $event
        ->add(new Variable('object.duration', VariableType::Text, VariableGroup::Object, 'fields.duration.entitled', path: 'duration'))
        ->remove('object.internalNote');
    }
  }
}
```

`%object.duration%` then reads `getDuration()` on the recipe.

- The name starts with its group: `object.` or `item.`.
- The fourth argument is the translation key of the name, in the `austral` domain.
- `VariableType` limits the properties that accept the variable: `Text`, `Url`, `Image`, `Date`, `Number`, `Boolean`, `UrlList`, `Collection`. An ISO 8601 duration is a `Text`.

> An added variable is visible to everyone who uses the module, and can be published.

### A variable of the site

In a [provider of site variables](balises.md#the-social-networks), declare it then give its value:

```php
public function getSiteVariables(): array
{
  return [new Variable('site.publisher', VariableType::Text, VariableGroup::Site, 'json_ld.variables.site.publisher')];
}

public function getSiteValues(UrlContext $context): array
{
  return ['site.publisher' => 'Market Publishing'];
}
```

`site.name`, `site.url`, `site.logo` and `site.sameAs` always exist: only give their value. The provider with the highest priority that has a value wins: domain-bundle is at 10, website-bundle at 0, seo-bundle at -100.

## Add a type

```php
<?php

declare(strict_types=1);

namespace App\JsonLd;

use Austral\SeoBundle\JsonLd\Catalog\AbstractJsonLdType;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdProperty;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdTypeGroup;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdTypeInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(JsonLdTypeInterface::TAG)]
final class MenuType extends AbstractJsonLdType
{
  public function getKey(): string
  {
    return 'menu';
  }

  public function getSchemaType(): string
  {
    return 'Menu';
  }

  public function getGroup(): JsonLdTypeGroup
  {
    return JsonLdTypeGroup::Base;
  }

  protected function properties(): array
  {
    return [
      JsonLdProperty::text('name', required: true, default: '%page.name%'),
      JsonLdProperty::url('url', default: '%page.url%'),
      JsonLdProperty::textList('hasMenuItem'),
    ];
  }
}
```

The type appears in the module, and `#[JsonLd('Menu')]` works.

| Constructor of `JsonLdProperty` | Value |
|----------------------------------|--------|
| `text`, `url`, `image`, `date`, `number`, `boolean` | One value |
| `person`, `organization` | A name, written as a `Person` or `Organization` element |
| `textList`, `imageList`, `urlList` | Several values |
| `list` | A list of elements, with their properties |
| `nodeType` | A choice among types |
| `automatic` | Calculated by `automaticValue()` |

A name with a dot, `offers.price`, writes a nested element. Give its type in `getNestedTypes()`.

Texts to translate, in the `austral` domain: `json_ld.types.<key>` and `json_ld.properties.<property>`, where dots become `_`.

> Two types with the same key throw an exception. To replace a type of the bundle, disable it and give another key to yours.

## Give the list of a page

When the controller does not know the list, a resolver looks for it:

```php
<?php

declare(strict_types=1);

namespace App\JsonLd;

use App\Entity\Page;
use App\Entity\Recipe;
use Austral\SeoBundle\JsonLd\JsonLdContext;
use Austral\SeoBundle\JsonLd\Mapping\ItemListResolverInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(ItemListResolverInterface::TAG)]
final class CategoryItemListResolver implements ItemListResolverInterface
{
  public function __construct(private readonly EntityManagerInterface $entityManager)
  {
  }

  public function resolve(JsonLdContext $context, int $limit): ?iterable
  {
    $category = $context->getObject();
    if (!$category instanceof Page)
    {
      return null;
    }

    return $this->entityManager->getRepository(Recipe::class)->findBy(['category' => $category], ['title' => 'ASC'], $limit);
  }
}
```

`null` hands over to the next resolver, then to the source of the module. The type `item_list` must concern the page.

> Only the providers are declared by the autoconfiguration. The types, the site variables and the resolvers need the tag, as here with `#[AutoconfigureTag]`.
