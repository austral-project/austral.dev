# Customize

[Contents](README.md)

> Page for authors of bundles and themes.

## Change the filters of another bundle

`FilterMapperFactory` dispatches `CONFIGURE_AFTER` when the description is finished:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\FilterBundle\Event\FilterEvents;
use Austral\FilterBundle\Event\FilterMapperEvent;
use Austral\FilterBundle\Filter\PeriodFilter;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FilterEvents::CONFIGURE_AFTER)]
final class RecipeFilterListener
{
  public function __invoke(FilterMapperEvent $event): void
  {
    $mapper = $event->getMapper();
    if ('recipes' === $mapper->getName())
    {
      $mapper->filter()
        ->remove('category')
        ->add(new PeriodFilter('updatedAt'));
    }
  }
}
```

`add()` adds at the end and refuses a name already taken: first remove the old filter. `CONFIGURE_BEFORE` comes before the description.

## Create a filter

Extend `Filter` and write these methods:

```php
<?php

declare(strict_types=1);

namespace App\Filter;

use Austral\FilterBundle\Criteria\CriteriaGroup;
use Austral\FilterBundle\Criteria\Criterion;
use Austral\FilterBundle\Criteria\Operator;
use Austral\FilterBundle\Filter\Filter;
use Austral\FormBundle\Field\SelectField;
use Austral\FormBundle\Mapper\FormMapper;

final class PublicationFilter extends Filter
{
  private const array CHOICES = ['publication.online' => 'online', 'publication.incomplete' => 'incomplete'];

  public function buildForm(FormMapper $mapper): void
  {
    $mapper->add(SelectField::create($this->name, self::CHOICES, $this->fieldOptions()));
  }

  public function normalize(array $data): ?string
  {
    return $data[$this->name] ?? null;
  }

  public function criteria(mixed $value): array
  {
    if ('online' === $value)
    {
      return [new Criterion('isPublished', Operator::EQUAL, true)];
    }

    return [CriteriaGroup::or(
      new Criterion('content', Operator::IS_NULL),
      new Criterion('category', Operator::IS_NULL),
    )];
  }

  public function display(mixed $value): array
  {
    return [$this->chip($this->getFieldNames(), $this->getOption('label'), (string) array_search($value, self::CHOICES, true), true)];
  }
}
```

| Method | Role |
|---------|------|
| `buildForm()` | Adds the form-bundle field or fields |
| `normalize()` | Turns the data of the field into a value, `null` if the filter is empty |
| `criteria()` | Gives the conditions |
| `display()` | Gives the text of the active filter. Optional: by default, the value itself |
| `getFieldNames()` | Names of the fields, if there are several or if the name changes |
| `configureOptions()` | Adds your options, after the call to `parent::configureOptions()` |

- `fieldOptions()` prepares the options of the field: title, optional field, `field_options`.
- `chip()` prepares an active filter. Its fourth argument asks for the translation of the value.
- `normalize()` only receives the valid fields.

## Change the display

Extend the theme and redefine the blocks you want:

```twig
{# templates/filter/recipes.html.twig #}
{% extends '@AustralDesign/filter/austral-filter.html.twig' %}

{% block austral_filter_active_item %}
  {% set values = active.value is iterable ? active.value : [active.value] %}
  {% if active.translate_value %}
    {% set values = values|map(value => value|trans({}, domain)) %}
  {% endif %}
  <li>
    {{ active.label|trans({}, domain) }} : {{ values|join(', ') }}
    <a href="{{ active.remove_url }}">Retirer</a>
  </li>
{% endblock %}
```

```twig
{{ include('filter/recipes.html.twig', {filter: filter}) }}
```

`domain` is the translation domain of the mapper.

| Block | Content |
|------|---------|
| `austral_filter` | The whole |
| `austral_filter_open` | Button that opens the filters |
| `austral_filter_modal` | Dialog |
| `austral_filter_form`, `austral_filter_form_content` | Form |
| `austral_filter_fields` | Fields |
| `austral_filter_buttons` | "Filter" and "clear" buttons |
| `austral_filter_active`, `austral_filter_active_item` | Active filters, then each of them |

## Write your own theme

`FilterViewBuilder::build()` gives an array per group:

| Key | Content |
|-----|---------|
| `name`, `id`, `label` | Group, HTML identifier, title |
| `translation_domain` | Translation domain |
| `form` | The form (`FormView`) |
| `action` | Address of the form |
| `preserved` | Hidden fields to keep: `name`, `value` |
| `active` | Active filters |
| `has_values` | At least one active filter |
| `clear_url` | Address without the filters of this group |

Each active filter contains `filter`, `fields`, `label`, `label_parameters`, `value` (text or array), `translate_value` and `remove_url`.

> Send the form in GET and add the fields of `preserved`: without them, the sort and the filters of the other lists are lost.
