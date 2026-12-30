# Columns

[Contents](README.md)

```php
$mapper->add(new ValueColumn('title', ['label' => 'recipe.title', 'class' => 'flex-1']));
```

The first argument is the name of the column, and of the property that is read. The columns follow the order in which they are added.

## Choose a column

| Need | Column |
|--------|---------|
| Text, number | `ValueColumn` |
| Date | `DateColumn` |
| Image | `ImageColumn` |
| Value among a list, with a color | `ChoicesColumn` |
| Yes / no | `SwitchColumn` |
| Everything else | `TemplateColumn` |

## Read the value

| Option | Example |
|--------|---------|
| nothing | Reads the property of the same name |
| `property_path` | `'property_path' => 'author.name'` |
| `getter` | `'getter' => fn (Recipe $recipe): int => $recipe->getSteps()->count()` |
| `format` | `'format' => fn (mixed $value, Recipe $recipe): string => "$value people"` |
| `translate_value` | The value is a translation key |

> **A property that does not exist gives no error**: the cell is empty. If a column stays empty, check its name.

> `author.name` or `getSteps()->count()` can run one query per row. Load the relations with the query of the list.

## Presentation

| Option | Role |
|--------|------|
| `label` | Title of the column, `false` for none |
| `size` | Width, such as `col--6` |
| `align` | `left`, `center` or `right` |
| `class`, `attr` | Class and attributes of the cell. `attr` accepts a function that receives the item |
| `header_class`, `header_attr` | The same ones for the title |
| `visible` | `false`: neither shown nor exported |
| `template`, `template_vars` | Template specific to this cell |

To reserve a column for certain people: `'visible' => $security->isGranted('ROLE_ADMIN')`.

## Date

```php
new DateColumn('updated', ['date_format' => 'd/m/Y H:i']);
```

`date_format` follows the [letters of PHP](https://www.php.net/manual/fr/datetime.format.php). Default: `Y-m-d`. The names of the months and days are in English.

## Image

```php
new ImageColumn('photo', [
  'getter' => fn (Recipe $recipe): ?string => $this->photoUrl($recipe),
  'alt' => fn (Recipe $recipe): string => (string) $recipe->getTitle(),
  'width' => 80,
  'default_template' => 'recipe/_no_photo.html.twig',
]);
```

The value is the **address** of the image. Without an image, `default_template` is shown.

## Choices

```php
new ChoicesColumn('status', ['choices' => [
  'draft' => ['label' => 'status.draft', 'status' => 'neutral'],
  'published' => ['label' => 'status.published', 'status' => 'success', 'confirm' => true],
]]);
```

Choices are written **value ⇒ label**, the opposite of the forms.

| Key of a choice | Role |
|----------------|------|
| `label` | Translated text, required |
| `status` | Color: `success`, `warning`, `error`, `info`, `neutral` |
| `picto`, `class`, `style` | Icon, class, style |
| `confirm` | Asks for a confirmation before this value is chosen |

With `url`, the value is changed from the list:

```php
'url' => fn (Recipe $recipe, string $value): string => $this->generateUrl('app_recipe_status', ['id' => $recipe->getId(), 'value' => $value]),
'granted' => fn (Recipe $recipe): bool => $this->isGranted('EDIT', $recipe),
```

## Yes / no

```php
new SwitchColumn('isPublished', [
  'url' => fn (Recipe $recipe, int $value): string => $this->generateUrl('app_recipe_publish', ['id' => $recipe->getId(), 'value' => $value]),
  'granted' => $this->isGranted('ROLE_EDITOR'),
]);
```

Without `url`, or without the right, the switch is shown but disabled. `on_value` and `off_value` change the values sent (1 and 0).

The texts are `switch.value.1` and `switch.value.0`. They are read by screen readers, and shown with `show_label`.

## Change a value from the list

The switches and the choices send the address in **POST**, with a CSRF token: another site cannot trigger the change.

In the back office, there is nothing to do. Elsewhere, write the route that receives the change:

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Recipe;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class RecipePublishController extends AbstractController
{
  #[Route('/recipes/{id}/publish/{value}', name: 'app_recipe_publish', requirements: ['value' => '0|1'], methods: ['POST'])]
  #[IsCsrfTokenValid('austral_list')]
  public function __invoke(Recipe $recipe, bool $value, EntityManagerInterface $entityManager): Response
  {
    $recipe->setIsPublished($value);
    $entityManager->flush();

    return $this->redirectToRoute('app_recipe_list');
  }
}
```

- `methods: ['POST']` refuses a simple link.
- `#[IsCsrfTokenValid('austral_list')]` checks the token of the theme of design-bundle. The attribute needs `symfony/security-bundle`, and the CSRF protection enabled.
- Also check the rights in this controller: the `granted` option only disables the switch on the screen.

> Without `methods` nor the check of the token, the route works too, but it is not protected.

To use your own token, give `list_switch_token` and `select_status_token` to the [blocks of the theme](personnaliser.md#write-a-theme).

## Template

```php
new TemplateColumn('author', ['template' => 'recipe/_author.html.twig', 'template_vars' => ['size' => 'sm']]);
```

The template receives `item` (the item), `value`, `cell`, `row`, `list` and your variables.
