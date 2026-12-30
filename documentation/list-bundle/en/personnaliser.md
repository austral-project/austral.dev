# Customize

[Contents](README.md)

> Page for authors of bundles and themes.

## Change the list of another bundle

`ListMapperFactory` dispatches `CONFIGURE_AFTER` when the description is finished:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\ListBundle\Column\ValueColumn;
use Austral\ListBundle\Event\ListEvents;
use Austral\ListBundle\Event\ListMapperEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ListEvents::CONFIGURE_AFTER)]
final class RecipeListListener
{
  public function __invoke(ListMapperEvent $event): void
  {
    $mapper = $event->getMapper();
    if ('recipes' === $mapper->getName())
    {
      $mapper->add(new ValueColumn('servings'))->removeRowAction('archive');
    }
  }
}
```

`add()` adds at the end and refuses a name already taken. To replace a column, remove it first; it will then come last.

`CONFIGURE_BEFORE` comes before the description, to add the first columns.

## Change each row

`ROW_BUILD` gives the view of a row before it is added:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Recipe;
use Austral\ListBundle\Event\ListEvents;
use Austral\ListBundle\Event\RowBuildEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ListEvents::ROW_BUILD)]
final class RecipeRowListener
{
  public function __invoke(RowBuildEvent $event): void
  {
    $recipe = $event->getItem();
    if ($recipe instanceof Recipe && !$recipe->isPublished())
    {
      $row = $event->getRow();
      $row['class'] = trim(($row['class'] ?? '').' is-draft');
      $event->setRow($row);
    }
  }
}
```

The sub-items come before their parent. This event comes for each row of **every** list: check the class, and do not run a query in it.

## Create a column

```php
<?php

declare(strict_types=1);

namespace App\List;

use Austral\ListBundle\Column\Column;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class RatingColumn extends Column
{
  protected string $widget = 'rating';

  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefault('max', 5);
    $resolver->setAllowedTypes('max', 'int');
  }

  public function buildVars(object|array $item, mixed $value, string $cellId): array
  {
    return ['max' => $this->options['max'], 'stars' => str_repeat('★', (int) $value)];
  }
}
```

- `$widget` gives the name of the block of the theme: `austral_list_cell_rating`.
- `buildVars()` gives its variables, read in `cell.vars`.
- `viewValue()` changes the value shown and exported.

Without this block in the theme, the value is shown as text.

## Write a theme

Extend the one of design-bundle and change the blocks you need:

```twig
{# templates/recipe/theme.html.twig #}
{% extends '@AustralDesign/list/austral-list.html.twig' %}

{% block austral_list_cell_rating %}
  <span aria-label="{{ cell.value }} out of {{ cell.vars.max }}">{{ cell.vars.stars }}</span>
{% endblock %}
```

```twig
{{ include('recipe/theme.html.twig', {list: list}) }}
```

| Block | Content |
|------|---------|
| `austral_list_table`, `austral_list_list` | The two layouts |
| `austral_list_header`, `austral_list_table_row`, `austral_list_list_row` | Title, row |
| `austral_list_cell_<widget>` | Cell: `value`, `date`, `image`, `choices`, `switch` |
| `austral_list_action`, `austral_list_action_button` | Buttons |
| `austral_list_pagination` | Pages |

Without design-bundle, write your own template from `list`: `headers`, `rows` (with `cells` and `actions`), `actions` and `pagination`. The details of the keys are in the [README of the bundle](https://github.com/austral-project/list-bundle#view-contract). Escape the attributes (`attr`).
