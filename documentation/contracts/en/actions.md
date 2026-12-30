# Actions

[Contents](README.md)

An `Action` describes a button or a link: "Edit" on the row of a list, "Export" above it, "Preview" in a form. It contains **no HTML**: it says what the action does, and the theme of design-bundle displays it.

## Where to use them

| Place | Method |
|-------------|---------|
| Row of a list | `ListMapper::addRowAction()` (list-bundle) |
| Whole list | `ListMapper::addAction()` (list-bundle) |
| Form | `FormMapper::addAction()` (form-bundle) |

## A first action

```php
use Austral\Contracts\Action\Action;

$preview = new Action('preview', [
  'url' => fn (Article $article): string => $this->urlGenerator->generate('article_preview', ['id' => $article->getId()]),
  'picto' => 'austral-picto/eye',
  'granted' => fn (Article $article): bool => !$article->getIsPublished(),
]);
```

- The first argument is the **name** of the action, unique in the list or the form.
- `url`, `granted` and `attr` accept a value or a closure. The closure receives the object of the row.
- A **global** action has no object: its closure receives `null`. Write `fn (?Article $article)` in this case, or give a value directly, otherwise PHP throws a `TypeError`.

> `granted` only decides about the **display**. Always check the right in the controller too: hiding a button does not prevent anyone from calling its URL.

## Options

| Option | Default | Role |
|--------|------------|------|
| `label` | `actions.<name>` | Translation key of the label |
| `label_parameters` | `[]` | Parameters of the translation |
| `translation_domain` | `null` | Translation domain. `null`: the one of the list or of the page |
| `url` | `null` | Text or closure. Without a URL, the action is a `<button>` |
| `granted` | `true` | Boolean or closure. A refused action is not shown |
| `picto` | `null` | Name of the icon, with its folder |
| `theme`, `color` | `null` | Style and color of the button. `null`: chosen by the theme |
| `class` | `null` | CSS class |
| `target` | `null` | `_self`, `_blank`, `_parent` or `_top` |
| `is_internal` | `true` | `false`: normal link, which reloads the whole page in the back office |
| `attr` | `[]` | HTML attributes: array or closure |
| `data_url` | `false` | `true`: a `<button data-url="…">` instead of a link, for a script |
| `keyboard_shortcut` | `null` | Keyboard shortcut, placed in `data-keyboard-shortcut` |

An unknown option or one of the wrong type throws an exception as soon as the action is created.

## Group actions

`ActionGroup` places several actions behind a single button:

```php
use Austral\Contracts\Action\ActionGroup;

$more = new ActionGroup('more')
  ->add($preview)
  ->add($duplicate);
```

The group disappears when none of its actions is allowed and it has no URL. Two actions of the same name: the second one replaces the first.

## Write a theme

`buildView($item)` returns the data to display, or `null` if the action is refused:

```php
$view = $preview->buildView($article);
// ['name' => 'preview', 'widget' => 'action', 'tag' => 'a', 'url' => '…', 'label' => 'actions.preview', …]
```

The view has the options `label`, `label_parameters`, `translation_domain`, `url`, `picto`, `class`, `theme`, `color`, `is_internal`, `target` and `attr`. It adds:

| Key | Content |
|-----|---------|
| `name` | Name of the action |
| `widget` | `action` or `group` |
| `tag` | `a` or `button` |
| `actions` | The views of the actions of the group |

`data_url` and `keyboard_shortcut` end up in `attr`.

## Create your type of action

Extend `Action` and add your options:

```php
final class ConfirmAction extends Action
{
  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefault('message', 'confirm.default');
    $resolver->setAllowedTypes('message', 'string');
  }

  public function buildView(object|array|null $item = null): ?array
  {
    $view = parent::buildView($item);

    return null === $view ? null : [...$view, 'message' => $this->options['message']];
  }
}
```

The theme must know how to display the new key. `FormAction`, in admin-bundle, works this way.
