# Create a tool

[Contents](README.md)

| Need | What you write |
|--------|---------------------|
| Act on the items of a module: publish, archive | [An action](#an-action-on-a-module), `McpModuleActionInterface` |
| Read general information: statistics, state of the site | [A read-only tool](#an-independent-tool), `McpReadOnlyToolInterface` |
| Act without a module: clear a cache | A tool, `McpToolInterface` |

## An action on a module

This action puts a recipe online:

```php
<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Entity\Recipe;
use Austral\AdminBundle\Module\Module;
use Austral\AdminBundle\Module\ModuleAction;
use Austral\AdminBundle\Page\EntityQuery;
use Austral\McpBundle\Exception\McpToolException;
use Austral\McpBundle\Module\Action\McpModuleActionInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class PublishRecipeAction implements McpModuleActionInterface
{
  public function __construct(private readonly EntityQuery $entityQuery)
  {
  }

  public function getDescription(): string
  {
    return 'Puts a recipe online.';
  }

  public function getInputSchema(): array
  {
    return [
      'type' => 'object',
      'properties' => ['id' => ['type' => 'string', 'description' => 'Identifier of the recipe.']],
      'required' => ['id'],
      'additionalProperties' => false,
    ];
  }

  public function getRequiredAction(): string
  {
    return ModuleAction::EDIT;
  }

  public function execute(Module $module, Request $request, array $arguments): string
  {
    try
    {
      $recipe = $this->entityQuery->find($module, $request, $arguments['id']);
    }
    catch (NotFoundHttpException $exception)
    {
      throw new McpToolException('mcp.errors.not_found', ['%id%' => $arguments['id']], previous: $exception);
    }
    \assert($recipe instanceof Recipe);
    if (null === $recipe->getContent())
    {
      throw new McpToolException('recipe.mcp.empty', ['%title%' => $recipe->getTitle()]);
    }
    $recipe->setIsPublished(true);
    $module->getEntityManager()->update($recipe);

    return "The recipe \"{$recipe->getTitle()}\" is online.";
  }
}
```

Add it to the module. The tool will be named `recipes_publish`:

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    modules:
        recipes:
            admin_module: recipes
            extra_actions:
                publish: App\Mcp\PublishRecipeAction
```

```yaml
# translations/austral.en.yaml
recipe:
  mcp:
    empty: 'The recipe "%title%" has no text: write it before you put it online.'
```

- `getRequiredAction()` is an action of the module of the back office. Without this right, the tool does not exist for the user. You can put there an action you added yourself, such as `archive`.
- The name of the action is in lowercase, and is not `list`, `get` nor `update`.

> **Always look for the item with `EntityQuery`.** It alone applies the restrictions of `configureQuery()`. With a `find()` of Doctrine, the AI could touch an item hidden from the user. With the rights by object, also check the action: `$module->isGranted('edit', $recipe)`.

## An independent tool

```php
<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Entity\Recipe;
use Austral\McpBundle\Tool\McpReadOnlyToolInterface;
use Doctrine\ORM\EntityManagerInterface;

final class RecipeStatsTool implements McpReadOnlyToolInterface
{
  public function __construct(private readonly EntityManagerInterface $entityManager)
  {
  }

  public function getName(): string
  {
    return 'recipe_stats';
  }

  public function getDescription(): string
  {
    return 'Gives the number of recipes, online or as drafts.';
  }

  public function getInputSchema(): array
  {
    return [
      'type' => 'object',
      'properties' => [
        'published' => ['type' => 'boolean', 'description' => 'true: online, false: drafts. Without a value: all of them.'],
      ],
      'additionalProperties' => false,
    ];
  }

  public function getRequiredRole(): string
  {
    return 'ROLE_ADMIN_ACCESS';
  }

  public function execute(array $arguments): array
  {
    $criteria = isset($arguments['published']) ? ['isPublished' => $arguments['published']] : [];

    return ['count' => $this->entityManager->getRepository(Recipe::class)->count($criteria)];
  }
}
```

There is nothing to declare: a service of your application is recognized by its interface. In a bundle, add the tag `austral.mcp.tool`.

- `getRequiredRole()` accepts a role or an attribute of a voter.
- With `McpReadOnlyToolInterface`, the tool remains available to an application [limited to reading](oauth.md#read-or-write). With `McpToolInterface`, writing is needed. The methods are the same.
- The name contains letters, digits, `_` and `-`, 128 characters at most. It must be unique.

> `ROLE_ADMIN_ACCESS` opens the tool to **all** the administrators. A token can also belong to an account without access to the back office: never ask for a role that everyone has, such as `ROLE_USER`.

## The arguments

`getInputSchema()` is a [JSON Schema](https://json-schema.org/). The arguments are checked before the call: `execute()` only receives values of the right type.

- Set `additionalProperties` to `false` to refuse an unknown argument.
- Describe each argument: the AI only has this text to understand.
- An optional argument can be missing from the array.

## The response

A text, or an array. The array is sent in JSON.

For an error that the AI must understand, throw `McpToolException` with a translation key of the `austral` domain. Its third argument adds details, as an array. Any other exception is written in the logs, and the AI only receives a general message about an error of the server.
