# Créer un outil

[Sommaire](README.md)

| Besoin | Ce que vous écrivez |
|--------|---------------------|
| Agir sur les éléments d'un module : publier, archiver | [Une action](#une-action-sur-un-module), `McpModuleActionInterface` |
| Lire une information générale : statistiques, état du site | [Un outil en lecture](#un-outil-indépendant), `McpReadOnlyToolInterface` |
| Agir sans module : vider un cache | Un outil, `McpToolInterface` |

## Une action sur un module

Cette action met une recette en ligne :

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
    return 'Met une recette en ligne.';
  }

  public function getInputSchema(): array
  {
    return [
      'type' => 'object',
      'properties' => ['id' => ['type' => 'string', 'description' => 'Identifiant de la recette.']],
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

    return "La recette « {$recipe->getTitle()} » est en ligne.";
  }
}
```

Ajoutez-la au module. L'outil s'appellera `recipes_publish` :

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
# translations/austral.fr.yaml
recipe:
  mcp:
    empty: "La recette « %title% » n'a pas de texte : écrivez-le avant de la mettre en ligne."
```

- `getRequiredAction()` est une action du module de l'administration. Sans ce droit, l'outil n'existe pas pour l'utilisateur. Vous pouvez y mettre une action ajoutée par vos soins, comme `archive`.
- Le nom de l'action est en minuscules, et n'est pas `list`, `get` ni `update`.

> **Cherchez toujours l'élément avec `EntityQuery`.** Lui seul applique les restrictions de `configureQuery()`. Avec un `find()` de Doctrine, l'IA pourrait toucher à un élément caché à l'utilisateur. Avec les droits par objet, vérifiez aussi l'action : `$module->isGranted('edit', $recipe)`.

## Un outil indépendant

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
    return 'Donne le nombre de recettes, en ligne ou en brouillon.';
  }

  public function getInputSchema(): array
  {
    return [
      'type' => 'object',
      'properties' => [
        'published' => ['type' => 'boolean', 'description' => 'true : en ligne, false : brouillons. Sans valeur : toutes.'],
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

Il n'y a rien à déclarer : un service de votre application est reconnu à son interface. Dans un bundle, ajoutez le tag `austral.mcp.tool`.

- `getRequiredRole()` accepte un rôle ou un attribut de voter.
- Avec `McpReadOnlyToolInterface`, l'outil reste disponible pour une application [limitée à la lecture](oauth.md#lecture-ou-écriture). Avec `McpToolInterface`, il faut l'écriture. Les méthodes sont les mêmes.
- Le nom contient des lettres, des chiffres, `_` et `-`, 128 caractères au plus. Il doit être unique.

> `ROLE_ADMIN_ACCESS` ouvre l'outil à **tous** les administrateurs. Un jeton peut aussi appartenir à un compte sans accès à l'administration : ne demandez jamais un rôle que tout le monde possède, comme `ROLE_USER`.

## Les arguments

`getInputSchema()` est un [JSON Schema](https://json-schema.org/). Les arguments sont contrôlés avant l'appel : `execute()` ne reçoit que des valeurs du bon type.

- Mettez `additionalProperties` à `false` pour refuser un argument inconnu.
- Décrivez chaque argument : l'IA n'a que ce texte pour comprendre.
- Un argument facultatif peut être absent du tableau.

## La réponse

Un texte, ou un tableau. Le tableau est envoyé en JSON.

Pour une erreur que l'IA doit comprendre, levez `McpToolException` avec une clé de traduction du domaine `austral`. Son troisième argument ajoute des détails, sous forme de tableau. Toute autre exception est écrite dans les logs, et l'IA reçoit seulement « L'outil a échoué à cause d'une erreur du serveur ».
