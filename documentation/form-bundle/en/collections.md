# Collections

[Contents](README.md)

`CollectionEmbedField` shows a list of items that are added, edited, sorted and removed in the same form: the steps of a recipe, the images of a gallery.

## Example

Each item has its own mapper:

```php
$stepMapper = new FormMapper('step', Step::class);
$stepMapper->addFieldset('step', false)
  ->add(Field\TextField::create('text', ['required' => true]));

$mapper->addFieldset('steps', 'recipe.steps')
  ->add(Field\CollectionEmbedField::create('steps', [
    'entry' => ['mapper' => $stepMapper],
    'sortable' => ['value' => 'position', 'editable' => true],
    'button' => 'recipe.step.new',
    'form_options' => ['by_reference' => false],
  ]));
```

In the entity:

```php
#[ORM\OneToMany(targetEntity: Step::class, mappedBy: 'recipe', cascade: ['persist'], orphanRemoval: true)]
#[ORM\OrderBy(['position' => 'ASC'])]
private Collection $steps;

public function addStep(Step $step): self
{
  if (!$this->steps->contains($step))
  {
    $this->steps->add($step);
    $step->setRecipe($this);
  }

  return $this;
}

public function removeStep(Step $step): self
{
  $this->steps->removeElement($step);

  return $this;
}
```

> **Three points not to forget:**
>
> - `by_reference: false`, otherwise Symfony does not call `addStep()`: the step has no recipe, and saving fails;
> - `cascade: ['persist']`, to save the new items;
> - `orphanRemoval: true`, to delete from the database those that are removed.

## Options

| Option | Default | Role |
|--------|------------|------|
| `entry.mapper` | | Form of an item |
| `entry.type` | | A Symfony type, instead of the mapper |
| `button` | | Text of the add button |
| `title` | | Title of the collection |
| `allow.add`, `allow.delete` | `true` | Add, remove |
| `sortable.value` | | Property of the position |
| `sortable.editable` | `false` | Change the order with the mouse |
| `children_parameters.min`, `.max` | | Number of items, **in the browser only** |

The server does not check `min` and `max`. If they matter, add the `Count` constraint:

```php
'constraints' => [new Count(min: 1, max: 10)],
```

## One title per item

```php
$stepMapper->addFieldset('step', 'recipe.step.title')
  ->setLabelParametersResolver(fn (Fieldset $fieldset, ?object $step): array => [
    '%position%' => $step instanceof Step ? (string) $step->getPosition() : '',
  ]);
```

`$step` is `null` for the model used to add an item.

## Validation

Each item has its [automatic constraints](traitement.md#automatic-constraints) and its messages. A single error blocks the whole form.

## Several kinds of items

> For bundle authors.

`addVariant()` puts several collections together, one per kind of item. Each one reads and writes its part of the property, with `getter` and `setter`. content-block-bundle uses it for its blocks.
