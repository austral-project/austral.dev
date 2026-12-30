# Étendre

[Sommaire](README.md)

Avec l'autoconfiguration de Symfony, chaque classe de cette page est prise en compte sans déclaration.

## Ajouter vos contenus

Une classe donne un contenu. Celle-ci crée `/api/v1/recipes` et `/api/v1/recipes/{id}` :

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

- `null` donne une erreur 404.
- `ApiNormalizer` complète vos données : une entité avec des images reçoit `images`, une entité avec des blocs reçoit `blocks`.
- Les schémas alimentent `/openapi.json`. `null` ferme la liste, ou la fiche.

> **Vérifiez vous-même ce qui est publié.** Tout ce que rend cette classe est lu par chaque jeton, et par tous avec `access: public`.

`ApiContext` donne aussi `getLanguage()`, `getDomain()` et `getQuery('search')`, pour vos propres paramètres. Décrivez-les dans `getCollectionParameters()`.

### Le nommer dans l'explorateur

Votre contenu apparaît tout seul dans [Explorer l'API](explorer.md), avec son nom et sa description. Pour de meilleurs textes, traduisez-les :

```yaml
# translations/austral.fr.yaml
api:
    resources:
        recipes:
            collection: 'Recettes'
            collection_help: 'Les recettes publiées.'
            item: 'Une recette'
            item_help: 'Une recette, par son identifiant.'
            fields:
                title: 'Titre de la recette'
```

## Ajouter une donnée à un contenu

Pour compléter les pages, ou tout objet passé à `ApiNormalizer` :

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

## Envoyer vos contenus au webhook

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
      ? new WebhookContent('recipes', (string) $object->getId(), ['https://www.example.com/recettes/'.$object->getId()])
      : null;
  }
}
```

`null` n'envoie rien. Le quatrième argument de `WebhookContent` est l'identifiant du site, pour n'appeler que son webhook.

### Un contenu en plusieurs entités

Les ingrédients sont dans une autre entité que la recette ? Un relais indique la recette concernée, et le webhook part quand un ingrédient change :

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

Les traductions et les blocs de contenu n'en ont pas besoin : leurs relais existent déjà.

## Les autres points d'extension

| Interface | Rôle |
|-----------|------|
| `Webhook\WebhookTargetProviderInterface` | Donner d'autres adresses à appeler |
| `Context\ApiContextInitializerInterface` | Préparer vos services avec la langue et le site demandés |
