# Extend

[Contents](README.md)

With the autoconfiguration of Symfony, each class of this page is taken into account without a declaration.

## Add your content

One class gives one kind of content. This one creates `/api/v1/recipes` and `/api/v1/recipes/{id}`:

```php
<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\Recipe;
use App\EntityManager\RecipeEntityManager;
use Austral\ApiBundle\Context\ApiContext;
use Austral\ApiBundle\Normalizer\ApiNormalizer;
use Austral\ApiBundle\OpenApi\OpenApiBuilder;
use Austral\ApiBundle\Resource\ApiResourceInterface;

final readonly class RecipeResource implements ApiResourceInterface
{
  public function __construct(
    private RecipeEntityManager $recipes,
    private ApiNormalizer $normalizer,
  ) {
  }

  public function getName(): string
  {
    return 'recipes';
  }

  public function getDescription(): string
  {
    return 'The recipes.';
  }

  public function getItemSchema(): ?array
  {
    return ['type' => 'object', 'properties' => ['id' => ['type' => 'string'], 'title' => ['type' => 'string']]];
  }

  public function getCollectionSchema(): ?array
  {
    return ['type' => 'array', 'items' => OpenApiBuilder::itemReference('recipes')];
  }

  public function getCollectionParameters(): array
  {
    return [];
  }

  public function collection(ApiContext $context): mixed
  {
    $criteria = $context->isPreview() ? [] : ['isPublished' => true];

    return array_map(fn (Recipe $recipe): array => $this->data($recipe, $context), $this->recipes->getRepository()->findBy($criteria));
  }

  public function item(ApiContext $context, string $id): mixed
  {
    $recipe = $this->recipes->getRepository()->find($id);

    return null !== $recipe && ($recipe->getIsPublished() || $context->isPreview()) ? $this->data($recipe, $context) : null;
  }

  private function data(Recipe $recipe, ApiContext $context): array
  {
    return $this->normalizer->normalize($recipe, ['id' => $recipe->getId(), 'title' => $recipe->getTitle()], $context);
  }
}
```

- `null` gives a 404 error.
- `ApiNormalizer` completes your data: an entity with images receives `images`, an entity with blocks receives `blocks`.
- The schemas feed `/openapi.json`. `null` closes the list, or the record.

> **Check yourself what is published.** Everything this class returns is read by each token, and by everyone with `access: public`.

`ApiContext` also gives `getLanguage()`, `getDomain()` and `getQuery('search')`, for your own parameters. Describe them in `getCollectionParameters()`.

### Name it in the explorer

Your content appears by itself in [Explore the API](explorer.md), with its name and its description. For better texts, translate them:

```yaml
# translations/austral.en.yaml
api:
    resources:
        recipes:
            collection: 'Recipes'
            collection_help: 'The published recipes.'
            item: 'One recipe'
            item_help: 'One recipe, by its identifier.'
            fields:
                title: 'Title of the recipe'
```

## Add data to a content

To complete the pages, or any object passed to `ApiNormalizer`:

```php
<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\Recipe;
use Austral\ApiBundle\Context\ApiContext;
use Austral\ApiBundle\Normalizer\ApiNormalizerExtensionInterface;

final readonly class ServingsExtension implements ApiNormalizerExtensionInterface
{
  public function supports(object $object, ApiContext $context): bool
  {
    return $object instanceof Recipe;
  }

  public function extend(object $object, array $data, ApiContext $context): array
  {
    return $object instanceof Recipe ? $data + ['servings' => $object->getServings()] : $data;
  }
}
```

## Send your content to the webhook

```php
<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\Recipe;
use Austral\ApiBundle\Webhook\WebhookContent;
use Austral\ApiBundle\Webhook\WebhookSubjectInterface;

final readonly class RecipeWebhookSubject implements WebhookSubjectInterface
{
  public function supports(object $object): bool
  {
    return $object instanceof Recipe;
  }

  public function describe(object $object): ?WebhookContent
  {
    return $object instanceof Recipe
      ? new WebhookContent('recipes', (string) $object->getId(), ['https://www.example.com/recipes/'.$object->getId()])
      : null;
  }
}
```

`null` sends nothing. The fourth argument of `WebhookContent` is the identifier of the site, to only call its webhook.

### A content made of several entities

Are the ingredients in another entity than the recipe? A relay gives the recipe concerned, and the webhook is sent when an ingredient changes:

```php
<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\Ingredient;
use Austral\ApiBundle\Webhook\WebhookRelayInterface;

final readonly class IngredientWebhookRelay implements WebhookRelayInterface
{
  public function supports(object $object): bool
  {
    return $object instanceof Ingredient;
  }

  public function relay(object $object): ?object
  {
    return $object instanceof Ingredient ? $object->getRecipe() : null;
  }
}
```

The translations and the content blocks do not need one: their relays already exist.

## The other extension points

| Interface | Role |
|-----------|------|
| `Webhook\WebhookTargetProviderInterface` | Give other addresses to call |
| `Context\ApiContextInitializerInterface` | Prepare your services with the language and the site requested |
