# Dans votre code

[Sommaire](README.md)

Seule l'administration met à la corbeille d'elle-même. Dans votre code, `$entityManager->remove()` reste une suppression définitive.

## Mettre à la corbeille et restaurer

`TrashManager` s'injecte dans un constructeur :

```php
<?php

declare(strict_types=1);

namespace App\Recipe;

use App\Entity\Recipe;
use Austral\TrashBundle\Exception\TrashRefusedException;
use Austral\TrashBundle\Trash\TrashManager;
use Symfony\Contracts\Translation\TranslatorInterface;

final class RecipeRemover
{
  public function __construct(
    private readonly TrashManager $trash,
    private readonly TranslatorInterface $translator,
  ) {
  }

  /**
   * @return string|null Message du refus, null quand la recette est à la corbeille
   */
  public function remove(Recipe $recipe): ?string
  {
    try
    {
      $this->trash->trash($recipe, 'recipes');
    }
    catch (TrashRefusedException $exception)
    {
      return $this->translator->trans($exception->getReason(), $exception->getParameters(), 'austral');
    }

    return null;
  }
}
```

Le deuxième argument est le chemin du module d'administration. **Donnez-le** : sans lui, seul un utilisateur root voit l'élément dans la corbeille.

| Méthode | Effet |
|---------|-------|
| `supports($objetOuClasse)` | L'entité peut-elle aller à la corbeille ? |
| `trash($objet, $module)` | Met à la corbeille, avec ce qui en dépend |
| `restore($item)` | Restaure l'objet et ses liens, et le retourne |
| `purge($item)` | Supprime définitivement l'objet et ce qui l'a suivi |
| `getItem($objet)` | La ligne de corbeille d'un objet, ou `null` |
| `isTrashed($objet)` | L'objet est-il à la corbeille ? |
| `getObject($item)` | L'objet d'une ligne, caché des autres requêtes |

`trash()`, `restore()` et `purge()` **enregistrent elles-mêmes** : pas de `flush()` à ajouter. Elles lèvent une `TrashRefusedException` en cas de refus : `getReason()` est une clé de traduction du domaine `austral`, à utiliser avec `getParameters()`.

`trash()` lève aussi une `\InvalidArgumentException` si l'entité n'a pas de corbeille : testez avec `supports()` en cas de doute.

> Enregistrez un objet neuf avant de le mettre à la corbeille. Une entité Austral reçoit son identifiant dès sa création : `trash()` ne voit pas qu'elle n'est pas encore en base.

## Supprimer vraiment

Une vraie suppression ne voit pas les éléments de la corbeille qui utilisent l'objet : la base la refuse, ou les supprime avec lui sans rien dire. Appelez `DeletionGuard` avant :

```php
use Austral\TrashBundle\Trash\DeletionGuard;

$guard->prepare($category);            // TrashRefusedException si un élément de la corbeille en a besoin
$entityManager->remove($category);
$entityManager->flush();
```

L'administration le fait déjà.

## Garder vos propres données

Cinq événements sont envoyés, pour l'objet et pour chacun de ceux qui le suivent :

| Constante de `TrashEvents` | Nom | Moment |
|----------------------------|-----|--------|
| `TRASHING` | `austral.trash.trashing` | Avant l'enregistrement de la mise à la corbeille |
| `TRASHED` | `austral.trash.trashed` | L'objet est à la corbeille |
| `RESTORING` | `austral.trash.restoring` | Avant l'enregistrement de la restauration |
| `RESTORED` | `austral.trash.restored` | L'objet est restauré |
| `PURGED` | `austral.trash.purged` | L'objet est supprimé définitivement |

Exemple : une recette mise en avant perd cette place à la corbeille, puis la retrouve :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Recipe;
use Austral\TrashBundle\Event\TrashEvent;
use Austral\TrashBundle\Event\TrashEvents;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class FeaturedRecipeListener
{
  #[AsEventListener(event: TrashEvents::TRASHING)]
  public function trashing(TrashEvent $event): void
  {
    if ($event->object instanceof Recipe)
    {
      $event->item->setData('recipe', ['featured' => $event->object->getIsFeatured()]);
      $event->object->setIsFeatured(false);
    }
  }

  #[AsEventListener(event: TrashEvents::RESTORING)]
  public function restoring(TrashEvent $event): void
  {
    if ($event->object instanceof Recipe)
    {
      $event->object->setIsFeatured($event->item->getData('recipe')['featured'] ?? false);
    }
  }
}
```

- `$event->item` est la ligne de corbeille, `$event->object` l'objet. Pour `PURGED`, l'objet vaut `null` s'il n'existait déjà plus.
- `$event->isRoot()` vaut `true` pour l'objet supprimé par l'utilisateur, `false` pour ceux qui l'ont suivi.
- `setData()` garde des valeurs simples, enregistrées en JSON.
