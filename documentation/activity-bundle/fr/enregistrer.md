# Enregistrer vos actions

[Sommaire](README.md)

Une commande, un contrôleur ou une action ajoutée avec `extendActions` n'est pas dans le journal d'elle-même. Ajoutez une entrée avec `ActivityRecorder`.

## Une action sur un élément

```php
<?php

declare(strict_types=1);

namespace App\Recipe;

use App\Entity\Recipe;
use Austral\ActivityBundle\Enum\ActivityAction;
use Austral\ActivityBundle\Record\ActivityRecord;
use Austral\ActivityBundle\Record\ActivityRecorder;
use Doctrine\ORM\EntityManagerInterface;

final class RecipePublisher
{
  public function __construct(
    private readonly EntityManagerInterface $entityManager,
    private readonly ActivityRecorder $recorder,
  ) {
  }

  public function publish(Recipe $recipe): void
  {
    $recipe->setStatus('online');
    $this->entityManager->flush();

    $this->recorder->record(new ActivityRecord(
      ActivityAction::Update,
      module: 'recipes',
      objectClass: Recipe::class,
      objectId: $recipe->getId(),
      label: (string) $recipe,
      changes: ['status' => ['before' => 'draft', 'after' => 'online']],
    ));
  }
}
```

- **Enregistrez d'abord, notez ensuite** : appelez `record()` une fois l'action en base.
- **Donnez le module.** Une entrée avec un élément et sans module n'est lue que par un utilisateur root.
- L'utilisateur, la source et la date sont ajoutés tout seuls.

> Les valeurs de `changes` sont enregistrées telles quelles : elles ne sont **pas masquées** ici. N'y mettez jamais un secret.

## Une action sans élément

```php
$recorder->record(new ActivityRecord(ActivityAction::Update, label: 'Import des recettes'));
```

## Quand l'entrée est-elle écrite ?

| Contexte | Moment |
|----------|--------|
| Page web | Avec la réponse, toutes les entrées ensemble |
| Commande, worker | Tout de suite |

`record()` ne lève jamais d'erreur. Une entrée qui ne peut pas être écrite est perdue, et l'erreur va dans les logs.

`record()` ne fait rien si `enabled` vaut `false`, si l'action n'est pas dans `actions` ou si le module est écarté.

## Tous les paramètres

| Paramètre | Contenu |
|-----------|---------|
| `action` | Un cas d'`ActivityAction` : la liste est fermée |
| `module` | Chemin du module, par exemple `website/pages` |
| `objectClass`, `objectId`, `label` | L'élément |
| `changes` | `['champ' => ['before' => …, 'after' => …]]` |
| `source` | `ActivitySource::Admin` ou `ActivitySource::Other` |
| `userId`, `userName` | Remplacent l'utilisateur connecté, par exemple dans une commande |
| `createdAt` | Remplace la date du jour |

## Réagir à la purge

`ActivityEvents::PURGED` (`austral.activity.purged`) est envoyé après une purge, avec un `ActivitiesPurgedEvent` : `activities` (nombre d'entrées supprimées) et `before` (la date limite).
