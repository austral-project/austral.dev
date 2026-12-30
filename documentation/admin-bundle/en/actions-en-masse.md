# Batch actions

[Contents](README.md)

Select several rows of a list, then apply the same action to the whole selection.

## Enable them

They are disabled by default. For every module, then case by case:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    batch_actions: true
    modules:
        category:
            batchActions: false    # not here; true enables it only here
```

With the attribute: `#[AsAdminModule(…, batchActions: true)]`.

## What you get without code

| Name | Action | Role |
|-----|--------|------|
| `delete` | Delete the selection | `_DELETE` |
| `change.<column>` | Give a value to a column that can be changed in the list: a switch, a status | `_CHANGE` |

A column can be changed when it receives [`$event->toggle()`](liste.md#change-a-value-from-the-list).

- People only see the actions they can do. Without any action, the list has no checkboxes.
- "Select all" applies to the rows of the page shown.
- One request handles 500 items at most. The right is checked on each one, and `configureQuery()` applies: an entity outside the module is never changed.

## Ask for a confirmation

The deletion is **always** confirmed. For the rest, without a setting:

- a value of a `ChoicesColumn` is confirmed if its choice has `confirm: true`;
- a switch is not.

`batchConfirm` changes this behavior, module by module:

```yaml
austral_admin:
    modules:
        recipes:
            batchConfirm:
                change.status: [archived, draft]    # these values only
                change.isPublished: true            # all of them; [false] only confirms "no"
                send: false                         # jamais
```

With the attribute: `batchConfirm: ['change.status' => ['archived']]`.

This setting only applies to the selection: a change from the cell keeps its own `confirm`.

> A name or a value that the list does not have is ignored, without an error. Check the list after a change.

## Add an action

In the Admin class:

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

Here, `archive` is also an [action of the module](pages-et-actions.md#an-action-on-an-entity): it is the one that gives the role.

| Option | Default | Role |
|--------|------------|------|
| `granted` | required | `true`, `false` or a function. Called without an entity for the button, then with each entity: a refused entity is not changed |
| `handler` | required | The work. Receives 100 entities at most at each call. The back office then saves: no `flush()` |
| `confirm`, `confirm_text`, `confirm_parameters` | | Question of the confirmation, text below it, parameters of both |
| `choices` | `[]` | The action asks for a value, read with `$event->getValue()` |
| `flash`, `flash_parameters` | `flash.batch`, `[]` | Final message, with `%count%` |

The other options are those of an action: `label`, `picto`, `color`… The texts are keys of the `austral` domain.

`refuse()` leaves the entity unchanged: call it **before** you change it. The user sees how many items were processed, how many were not, and the first three reasons.

> Do not write a message that starts with a word and a colon, such as `Archived: %count% recipes`: Symfony reads a plural form there and removes the beginning. Write `{1} 1 recipe is archived.|]1,Inf[ %count% recipes are archived.`

## Remove a provided action

```php
$event->removeBatchAction('delete')->removeBatchAction('change.status');
```

## React

`AdminEvents::BATCH` is dispatched once the action is saved, with the entities processed. The [deletion](classe-admin.md#react-to-actions) events and `TOGGLE` are also dispatched, for each entity.
