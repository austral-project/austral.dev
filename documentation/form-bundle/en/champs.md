# Fields

[Contents](README.md)

A field is created with `create()`. The first argument is the name of the property of the entity:

```php
use Austral\FormBundle\Field;

$mapper->add(Field\TextField::create('title', ['required' => true]));
```

## Choose a field

| Need | Field |
|--------|-------|
| Short text | `TextField` |
| Long text | `TextareaField` |
| Formatted text | `WysiwygField` |
| Number | `NumberField` |
| Yes / no | `SwitchField` |
| A choice in a list | `SelectField`, `ChoiceField`, `SwitcherField` |
| Another entity | `EntityField` |
| Date, time | `DateField`, `TimeField` |
| Color | `ColorField` |
| Password | `PasswordField` |
| Phone | `PhoneField` |
| File, image | `UploadField` |
| Several items | [`CollectionEmbedField`](collections.md) |
| Protection against robots | `RecaptchaField` |
| Any other Symfony type | `SymfonyField` |
| A text or a template, without input | `TemplateField` |

## Common options

| Option | Default | Role |
|--------|------------|------|
| `label` | `fields.<name>.entitled` | Label, `false` for none |
| `required` | `false` | Required |
| `placeholder` | | Text shown in the empty field |
| `helper` | | Help below the field |
| `picto` | | Icon, for example `austral-picto/calendar` |
| `size` | | Width, for example `Group::SIZE_COL_6` |
| `visible` | `true` | [Show or not](mise-en-page.md#show-on-a-condition) |
| `constraints` | `[]` | Symfony validation constraints |
| `auto_constraints` | `true` | [Automatic constraints](traitement.md#automatic-constraints) |
| `mapped` | `true` | `false`: the value is not written in the entity |
| `getter`, `setter` | | Read and write the value otherwise than through the property |
| `attr`, `row_attr` | `[]` | HTML attributes of the field, of its row |
| `class`, `container_class` | | CSS classes of the field, of its row |
| `before`, `after`, `outside` | | [Content added around it](#add-content-around-it) |
| `template`, `template_vars` | | Template specific to this field |
| `form_options` | `[]` | Options given as they are to the Symfony type |

An unknown option throws an error, with the list of the possible options.

## Text

```php
Field\TextField::create('title');
Field\TextareaField::create('summary', Field\TextareaField::HEIGHT_AUTO);
Field\WysiwygField::create('content', ['wysiwyg_options' => ['minHeight' => 400]]);
```

Heights of a text area: `HEIGHT_AUTO`, `HEIGHT_MIDDLE` (default), `HEIGHT_BIG`.

`WysiwygField` also accepts, in `wysiwyg_options`:

| Option | Role |
|--------|------|
| `toolbar` | Buttons of the editor |
| `variables` | Variables to insert as `%key%`: `[['key' => 'site.name', 'label' => 'Name of the site']]` |
| `linkSelector` | "Internal link" button, with content-block-bundle |
| `buttonLink` | "Button" button: turns a link into a button. `true`, or the address of the button added, such as `'%url%'` |

With `buttonLink`, the HTML saved is `<a href="…" data-button="">`. An [email layout](../../design-bundle/en/emails.md) draws it by itself. On your site, give a style to `a[data-button]`.

> The HTML typed is not cleaned by this field. If people from outside can write, pass it through `sanitize_html` when it is displayed.

## Number

```php
Field\NumberField::create('quantity', ['integer' => true, 'min' => 1, 'max' => 10]);
Field\NumberField::create('rating', ['min' => 0, 'max' => 5, 'step' => 0.5]);
Field\NumberField::create('price', ['counter' => false, 'form_options' => ['scale' => 2]]);
```

`min` and `max` are checked by the server. `counter: false` removes the − and + buttons.

## Yes / no

```php
Field\SwitchField::create('isPublished');
Field\SwitchField::create('acceptTerms', ['appearance' => Field\SwitchField::APPEARANCE_CHECKBOX]);
```

`required` does not force the box to be ticked: unticked is a valid answer. To require it, add the `IsTrue` constraint.

## Choice

Choices are written **label ⇒ value**. The label is translated.

```php
Field\SelectField::create('level', ['recipe.easy' => 'easy', 'recipe.hard' => 'hard']);
Field\SelectField::create('status', [], ['enum' => PublicationStatus::class]);
Field\SelectField::create('days', $days, ['multiple' => true]);
```

| Field | Rendering |
|-------|-------|
| `SelectField` | Drop-down list, with search |
| `ChoiceField` | Radio buttons or checkboxes (`multiple`) |
| `SwitcherField` | Buttons side by side, a single choice |

A choice can have its colors, in `ChoiceField` and `SwitcherField`:

```php
Field\SwitcherField::create('priority', [
  'priority.low' => 'low',
  'priority.high' => ['value' => 'high', 'colors' => ['backgroundHighlight' => '#c00', 'colorChecked' => '#fff']],
]);
```

### Let users add values

```php
Field\SelectField::create('keywords', [], ['multiple' => true, 'select_options' => ['tag' => true]]);
```

The property then contains a list of texts. Any value is accepted: add your constraints.

### Choices that depend on another field

```php
Field\SelectField::create('city', [], [
  'dynamic_choices' => fn (mixed $data): array => $this->cities($data instanceof Address ? $data->getCountry() : ($data['country'] ?? null)),
  'select_options' => ['source' => ['url' => '/villes?pays={value}', 'from' => 'country']],
]);
```

- `dynamic_choices` gives the accepted choices. It receives the entity when the form is shown, then the array sent.
- `source` reloads the list in the browser when the `country` field changes. The address returns `[{"value": "nantes", "label": "Nantes"}]`.

## Another entity

```php
Field\EntityField::create('author', User::class, [
  'choice_label' => 'name',
  'query_builder' => fn (UserRepository $repository) => $repository->createQueryBuilder('user')->orderBy('user.name'),
]);
Field\EntityField::create('tags', Tag::class, ['multiple' => true, 'allow' => ['create' => false]]);
```

In the back office, a button creates or edits the entity in a dialog. `allow` removes these buttons (`create`, `edit`). `admin_module` gives the module to open when several manage the same class.

> The whole table is loaded in the page. Beyond a few hundred rows, limit it with `query_builder`.

## Date and time

```php
Field\DateField::create('publishedAt', ['datepicker_options' => ['language' => 'fr', 'dateLimitMin' => 'now']]);
Field\TimeField::create('opensAt', ['timepicker_options' => ['language' => 'fr']]);
```

- `date_format`: `dd/MM/yyyy` (default) or `yyyy-MM-dd`.
- **`language` is `en` by default**, whatever the language of the site.
- The limits of the calendar are not checked by the server: add a constraint if they matter.
- For a `DateTimeImmutable` property, add `'form_options' => ['input' => 'datetime_immutable']`.

## Password

```php
Field\PasswordField::create('plainPassword', ['mapped' => false]);
```

The password is asked for twice (`repeat: false` for once only). It must have 8 characters, a lowercase letter, a capital letter and a digit; `match` gives another rule, `null` none.

An empty password is accepted: it lets the user keep the current one. Add `required` to require it. The field encrypts nothing: you have to do it before saving.

## Phone

```php
Field\PhoneField::create('phone', [
  'full_field' => 'phoneFull',
  'country_field' => 'phoneCountry',
  'default_country' => 'fr',
]);
```

`phoneFull` receives the international number (`+33612345678`), `phoneCountry` the country (`fr`). These two properties are filled in by the JavaScript of design-bundle.

## File

```php
Field\UploadField::create('photoFile', [
  'max_size' => '2M',
  'mime_types' => ['image/jpeg', 'image/png'],
  'image_sizes' => ['min_width' => 800],
]);
```

The field checks the size, the type and the dimensions. Without `max_size`, it is the limit of the server.

It does not store the file. With [entity-file-bundle](../../entity-file-bundle/en/formulaires.md), these options come from the entity and the file is saved for you.

## Others

```php
Field\ColorField::create('color');
Field\SymfonyField::create('email', EmailType::class, ['required' => true]);
Field\TemplateField::create('help', 'recipe/_help.html.twig', vars: ['url' => $url]);
Field\RecaptchaField::create(['public_key' => $publicKey, 'secret_key' => $secretKey]);
```

- `ColorField` keeps a text `#RRGGBB`. The format is not checked.
- `TemplateField` shows a template at its place in the layout.
- `RecaptchaField` has no name to give. It is always checked with Google.

## Add content around it

```php
Field\NumberField::create('price', ['after' => '€']);
Field\TextField::create('slug', ['before' => ['template' => 'recipe/_domain.html.twig', 'parameters' => ['domain' => $domain]]]);
```

`before` and `after` go in the frame of the field, `outside` below it. Possible keys: `html`, `template`, `component` (Twig component, with design-bundle), `parameters`.

> The HTML given is shown **as it is**. Never put a text that comes from a visitor there: use `template`.
