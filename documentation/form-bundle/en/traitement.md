# Validation and saving

[Contents](README.md)

## Automatic constraints

The form reads the Doctrine definition of the entity and adds the obvious constraints:

| In the entity or the field | Constraint |
|---------------------------|------------|
| `required` field, or column without `nullable` | `NotNull`; the field becomes required |
| Text column with a length | `Length` |
| Unique column, text field | `UniqueEntity` |
| Text field on an `integer`, `float`, `datetime` column | Type of the value |
| `min` / `max` of a number | `Range` |
| Size, type and dimensions of a file | `File`, `Image` |
| Password, phone | `Regex` |

You only write your own rules:

```php
Field\TextField::create('title', ['constraints' => [new Length(min: 3)]]);
```

- Your constraint **replaces** the one of the same class. One exception: a `Length` without `max`, as here, keeps the maximum length of the column.
- `auto_constraints: false` removes them all for this field.
- For a translated entity, the columns of its translation count too.
- The constraints written in the entity (`#[Assert\…]`) are added, as in any Symfony form.

### When the field is emptied

| Column | Field | Result |
|---------|-------|----------|
| `nullable` | not `required` | `null` is saved |
| without `nullable` | nothing written, or `required: true` | "Required" message; the entity keeps its value |
| text without `nullable` | text with `required: false` | An empty text is saved |
| other, without `nullable` | number, date, choice or password | Always required |

For another value, give it: `'form_options' => ['empty_data' => 'Untitled']`.

## Error messages

The messages are provided in French and in English. To change one, use its key in your project, `validators` domain:

```yaml
# translations/validators.en.yaml
errors:
  not_null: Please fill in this field.
```

| Key | When |
|-----|-------|
| `errors.not_null` | Required value missing |
| `errors.length.max` | Text too long (`{{ limit }}`) |
| `errors.type.string`, `.integer`, `.float`, `.datetime` | Wrong type of value |
| `form.errors.unique` | Value already used |
| `file.error.maxSize`, `file.error.mimeTypes` | File too heavy, format refused |
| `errors.plainPassword.regex`, `field.error.plainPassword.repeat` | Password too weak, two different passwords |
| `errors.phone.number`, `.full`, `.country` | Phone |
| `errors.antispam` | Submission refused by [the antispam](antispam.md) |

> The keys of a password contain the **name of the field**. For a name other than `plainPassword`, write them in your project, otherwise the visitor sees the key.

> In a language other than French and English, translate all these keys.

Your own constraints follow the same rule: if their `message` is a key, it goes in `validators`, not in `form`.

## Save

```php
$result = $formHandler->process($form, $request, fn () => $entityManager->flush());
```

The function is only called if the form is valid.

| Method | Answer |
|---------|---------|
| `isSaved()` | Saved |
| `isSubmitted()` | Sent, valid or not |
| `getStatus()` | `not_submitted`, `error` or `success` |
| `getForm()` | The form |

An error thrown in the function is not caught.

After a refusal, the entity **already contains** the values typed. So do not call `flush()` further on in the same request.

## The CSRF token

It is the one of Symfony. `form_end(form)` shows it with the remaining fields: always keep it.

## Act when saving

| Event | When |
|-----------|--------|
| `FormEvents::SUBMIT` | Form sent, before knowing whether it is valid |
| `FormEvents::SAVE_BEFORE` | Valid, before saving |
| `FormEvents::SAVE_AFTER` | After saving |

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Recipe;
use Austral\FormBundle\Event\FormEvents;
use Austral\FormBundle\Event\FormProcessEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FormEvents::SAVE_BEFORE)]
final class RecipeSaveListener
{
  public function __invoke(FormProcessEvent $event): void
  {
    $recipe = $event->getData();
    if (!$recipe instanceof Recipe)
    {
      return;
    }
    foreach ($recipe->getSteps()->getValues() as $index => $step)
    {
      $step->setPosition($index + 1);
    }
  }
}
```

Each event is dispatched for the form, then for **each item** of its collections: always check the class of the data.

These events are only dispatched by `FormHandler`, so also in the back office. For a rule valid everywhere, prefer an event of the entity.
