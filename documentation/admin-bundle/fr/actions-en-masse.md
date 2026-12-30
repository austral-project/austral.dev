# Actions en masse

[Sommaire](README.md)

Cochez plusieurs lignes d'une liste, puis appliquez la même action à toute la sélection.

## Les activer

Elles sont désactivées par défaut. Pour tous les modules, puis au cas par cas :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    batch_actions: true
    modules:
        category:
            batchActions: false    # pas ici ; true l'active seulement ici
```

Avec l'attribut : `#[AsAdminModule(…, batchActions: true)]`.

## Ce que vous obtenez sans code

| Nom | Action | Rôle |
|-----|--------|------|
| `delete` | Supprimer la sélection | `_DELETE` |
| `change.<colonne>` | Donner une valeur à une colonne modifiable de la liste : un interrupteur, un statut | `_CHANGE` |

Une colonne est modifiable quand elle reçoit [`$event->toggle()`](liste.md#changer-une-valeur-depuis-la-liste).

- Chacun ne voit que les actions qu'il peut faire. Sans aucune action, la liste n'a pas de cases à cocher.
- « Tout sélectionner » porte sur les lignes de la page affichée.
- Une demande traite 500 éléments au plus. Le droit est vérifié sur chacun, et `configureQuery()` s'applique : une entité hors du module n'est jamais changée.

## Demander une confirmation

La suppression est **toujours** confirmée. Pour le reste, sans réglage :

- une valeur d'une `ChoicesColumn` est confirmée si son choix a `confirm: true` ;
- un interrupteur ne l'est pas.

`batchConfirm` change ce comportement, module par module :

```yaml
austral_admin:
    modules:
        recipes:
            batchConfirm:
                change.status: [archived, draft]    # ces valeurs seulement
                change.isPublished: true            # toutes ; [false] confirme seulement « non »
                send: false                         # jamais
```

Avec l'attribut : `batchConfirm: ['change.status' => ['archived']]`.

Ce réglage ne vaut que pour la sélection : un changement depuis la cellule garde son propre `confirm`.

> Un nom ou une valeur que la liste n'a pas est ignoré, sans erreur. Contrôlez la liste après un changement.

## Ajouter une action

Dans la classe Admin :

```php
use Austral\AdminBundle\Event\BatchAdminEvent;
use Austral\AdminBundle\Page\BatchAction;

public function configureListMapper(ListAdminEvent $event): void
{
  $module = $event->getModule();
  $event->addBatchAction(new BatchAction('archive', [
    'label' => 'actions.archive',
    'picto' => 'austral-picto/archive',
    'confirm' => 'confirm.batch_archive',
    'flash' => 'flash.batch_archived',
    'granted' => static fn (?object $recipe = null): bool => $module->isGranted('archive', $recipe),
    'handler' => static function (BatchAdminEvent $event): void {
      foreach ($event->getObjects() as $recipe)
      {
        if ($recipe->getIsFeatured())
        {
          $event->refuse($recipe, 'recipes.refused.featured', ['%name%' => (string) $recipe]);
          continue;
        }
        $recipe->setStatus('archived');
      }
    },
  ]));
}
```

Ici, `archive` est aussi une [action du module](pages-et-actions.md#une-action-sur-une-entité) : c'est elle qui donne le rôle.

| Option | Par défaut | Rôle |
|--------|------------|------|
| `granted` | obligatoire | `true`, `false` ou une fonction. Appelée sans entité pour le bouton, puis avec chaque entité : une entité refusée n'est pas changée |
| `handler` | obligatoire | Le travail. Reçoit 100 entités au plus à chaque appel. L'administration enregistre ensuite : pas de `flush()` |
| `confirm`, `confirm_text`, `confirm_parameters` | | Question de la confirmation, texte en dessous, paramètres des deux |
| `choices` | `[]` | L'action demande une valeur, lue avec `$event->getValue()` |
| `flash`, `flash_parameters` | `flash.batch`, `[]` | Message final, avec `%count%` |

Les autres options sont celles d'une action : `label`, `picto`, `color`… Les textes sont des clés du domaine `austral`.

`refuse()` laisse l'entité inchangée : appelez-la **avant** de la modifier. L'utilisateur voit combien d'éléments ont été traités, combien ne l'ont pas été, et les trois premières raisons.

> N'écrivez pas un message qui commence par un mot et deux-points, comme `Archivées : %count% recettes` : Symfony y lit une forme plurielle et retire le début. Écrivez `{1} 1 recette est archivée.|]1,Inf[ %count% recettes sont archivées.`

## Retirer une action fournie

```php
$event->removeBatchAction('delete')->removeBatchAction('change.status');
```

## Réagir

`AdminEvents::BATCH` est envoyé une fois l'action enregistrée, avec les entités traitées. Les événements de [suppression](classe-admin.md#réagir-aux-actions) et `TOGGLE` partent aussi, pour chaque entité.
