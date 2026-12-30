# Layout

[Contents](README.md)

| Element | Role |
|---------|------|
| Block (`Fieldset`) | A section with a title |
| Group (`Group`) | Fields side by side or stacked |
| Dialog (`Modal`) | Fields opened by a button |

## Blocks

```php
use Austral\FormBundle\Layout\Fieldset;

$mapper->addFieldset('content', 'recipe.content')
  ->add(Field\TextField::create('title'));

$mapper->addFieldset('publication', 'recipe.publication', Fieldset::POSITION_RIGHT)
  ->setCollapse()
  ->add(Field\SwitchField::create('isPublished'));
```

| Argument | Role |
|----------|------|
| 1. name | Identifier of the block |
| 2. title | Translation key; the name if missing, `false` for no title |
| 3. position | `POSITION_MASTER` (default), `POSITION_RIGHT`, `POSITION_LEFT`, `POSITION_BOTTOM`, `POSITION_NONE` |

- Calling `addFieldset()` with a name that exists **returns the existing block**, without changing its title nor its position.
- `setCollapse()`: block closed when the page opens.
- `setTheme(Fieldset::THEME_PRIMARY)`: highlighted block.
- A field added directly to the mapper goes in a block without a title, at the bottom.

## Groups

```php
use Austral\FormBundle\Layout\Group;

$mapper->addFieldset('content')
  ->add(Field\TextField::create('title'))
  ->addGroup('details')
    ->add(Field\NumberField::create('servings', ['size' => Group::SIZE_COL_4]))
    ->add(Field\SelectField::create('level', $levels, ['size' => Group::SIZE_COL_8]))
    ->end()
  ->add(Field\TextareaField::create('content'));
```

- `end()` goes back to the parent element. **Without it, what follows is added to the group.**
- `setDirection(Group::DIRECTION_COLUMN)` stacks the fields; they are side by side by default.
- The row has 12 columns: `SIZE_COL_1` to `SIZE_COL_12`. `setSize()` sets the width of the group itself.
- A group can contain others.

## Dialogs

```php
$mapper->addFieldset('content')
  ->addModal('advanced', options: ['label' => 'recipe.advanced', 'button' => ['picto' => 'austral-picto/settings']])
    ->add(Field\TextField::create('source'));
```

The fields of a dialog are part of the same form: they are saved with it.

## Order

The elements follow the order in which they are added. The second argument of `add()` and `setOrder()` give a position. The other elements have the one of their addition: 0, 1, 2…

```php
$fieldset->add(Field\TextField::create('subtitle'), -1);   // before all the others
$mapper->getFieldset('publication')?->setOrder(-1);
```

When the positions are equal, the element added first comes first. To be sure to be first, use `-1`.

## Show on a condition

```php
$mapper->addFieldset('seo')
  ->setVisible(fn (): bool => $security->isGranted('ROLE_SEO'))
  ->add(Field\TextField::create('refTitle'));

Field\TextField::create('code', ['visible' => $recipe->isPublished()]);
```

A hidden field **is not in the form**: it is neither shown nor saved, and its value does not change. If someone sends it anyway, the form is refused.

It is therefore a real protection, not just hidden with CSS.

> The condition is read when the form is created. It does not react to what is typed.

## Title from the entity

```php
$fieldset->setLabelParametersResolver(fn (Fieldset $fieldset, ?object $step): array => ['%position%' => (string) $step?->getPosition()]);
```

The translation contains `Step %position%`. Mostly useful in a [collection](collections.md).

## Block reserved for developers

```php
$mapper->addDevFieldset()
  ->setVisible($security->isGranted('ROLE_ROOT'))
  ->add(Field\TextField::create('keyname'));
```

This block is closed and always first. Think of `setVisible()`: without it, everyone sees it.

## Reuse a part of a form

`adds()` accepts a list, which lets you share fields:

```php
$mapper->addFieldset('seo')->adds($this->seoFields());
```

A `null` in the list is ignored.

> Two fields of the same name cannot exist: the second one **replaces** the first, wherever it is.
