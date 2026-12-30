# Rows, buttons and pages

[Contents](README.md)

## Make a row clickable

```php
$mapper->setRowUrl(fn (Recipe $recipe): string => $this->generateUrl('app_recipe_show', ['id' => $recipe->getId()]));
```

Return `null` for a row without a link. The click needs the JavaScript of design-bundle: also add a button, which can be used with the keyboard.

## Class and attributes of a row

```php
$mapper->setOptions([
  'row_class' => fn (Recipe $recipe): ?string => $recipe->isPublished() ? null : 'is-draft',
  'row_attr' => fn (Recipe $recipe): array => ['data-level' => $recipe->getLevel()],
]);
```

## The buttons

```php
use Austral\Contracts\Action\Action;

$mapper->addRowAction(new Action('edit', [
  'url' => fn (Recipe $recipe): string => $this->generateUrl('app_recipe_edit', ['id' => $recipe->getId()]),
  'picto' => 'austral-picto/edit',
  'granted' => fn (Recipe $recipe): bool => $this->isGranted('EDIT', $recipe),
]), 10);
```

| Method | Button |
|---------|--------|
| `addRowAction($action, $position)` | On each row |
| `addAction($action, $position)` | On the page: "Add", "Export" |

- The number gives the position, the smallest first.
- An action of the same name **replaces** the previous one.
- An action without `granted` is visible to everyone. The controller must check the right too.

> **The buttons of the page are not shown with the list.** Place them where you want, from `list.actions`:

```twig
{% for action in list.actions %}
  <a href="{{ action.url }}">{{ action.label|trans(action.label_parameters, action.translation_domain ?? list.translation_domain) }}</a>
{% endfor %}
```

| Option of an action | Default | Role |
|---------------------|------------|------|
| `label` | `actions.<name>` | Text |
| `url` | | Address, or function |
| `picto`, `theme`, `color` | | Look |
| `granted` | `true` | Right, or function |
| `target` | | `_blank` for a new tab |
| `is_internal` | `true` | `false`: normal link, without the partial loading of design-bundle. To use for a file to download or another site |
| `attr` | `[]` | Attributes, or function |
| `keyboard_shortcut` | | Keyboard shortcut |

A deletion must never be a simple link. Send to a confirmation page, or use the back office.

### Group buttons

```php
use Austral\Contracts\Action\ActionGroup;

$group = new ActionGroup('more');
$group
  ->add(new Action('duplicate', ['url' => fn (Recipe $recipe): string => "/recipes/{$recipe->getId()}/copy"]))
  ->add(new Action('archive', ['url' => fn (Recipe $recipe): string => "/recipes/{$recipe->getId()}/archive"]));
$mapper->addRowAction($group, 20);
```

The group is hidden when none of its actions is allowed.

## Sub-items

```php
$mapper
  ->setLayout(ListMapper::LAYOUT_LIST)
  ->children(fn (Page $page): iterable => $page->getChildren());
```

- `LAYOUT_LIST` shows nested lists, which can be opened and closed. `LAYOUT_TABLE`, the default, puts the sub-items one after the other.
- Then only give the items of the first level: the others come through `children()`.
- The depth stops at 10 levels (`max_depth`), and a loop is ignored.

## The pages

```php
$pagination = new Pagination($page, 20, $total, fn (int $page): string => $this->generateUrl('app_recipe_list', ['page' => $page]));
$recipes = $repository->findBy([], $order, $pagination->getPerPage(), $pagination->getOffset());
```

- **Count first, load afterwards**: a page that does not exist (`?page=99`) is brought back to the last one.
- Keep the filters and the sort in the address of each page.
- The navigation only appears if there is more than one page.

## Export

```php
foreach ($recipes as $recipe)
{
  fputcsv($file, $listViewBuilder->values($mapper, $recipe), escape: '');
}
```

`values()` gives the values of the visible columns, with formatted dates. The translation keys and the labels of the choices are not translated.

> In a spreadsheet, a text that starts with `=`, `+`, `-` or `@` is executed as a formula. Protect the texts typed by visitors, for example by adding an apostrophe in front.
