# Generate a back office module

[Contents](README.md)

```bash
php bin/console austral:make:admin Recipe
```

The entity must exist, with its entity manager `App\EntityManager\RecipeEntityManager`. The database is not read: the command works before the migration.

## What is created

```php
#[AsAdminModule(entityManager: RecipeEntityManager::class, entity: Recipe::class)]
class RecipeAdmin extends Admin
{
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new ValueColumn('title'))
      ->add(new ValueColumn('servings'))
      ->add(new SwitchColumn('isPublished', $event->toggle('isPublished')))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['title']]))
      ->add(new BooleanFilter('isPublished'));
  }

  public function configureFormMapper(FormAdminEvent $event): void
  {
    $event->getMapper()->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('title'))
      ->add(TextareaField::create('content'))
      ->add(NumberField::create('servings'))
      ->add(SwitchField::create('isPublished'));
  }
}
```

The `#[AsAdminModule]` attribute declares the module: there is nothing to write in YAML. To change its icon, its address or its actions, complete this attribute. Its options are in [admin-bundle](../../admin-bundle/en/modules.md#with-an-attribute).

The name of the module is added to `translations/austral.en.yaml` and `translations/austral.fr.yaml`. A file that exists keeps its content and its comments.

## What each field gives

| Field of the entity | List | Filter | Form |
|-------------------|-------|--------|------------|
| Short text (`string`) | `ValueColumn` | Search | `TextField` |
| Long text (`text`) | | | `TextareaField` |
| Yes / no | `SwitchColumn`, editable | `BooleanFilter` | `SwitchField` |
| Number | `ValueColumn` | | `NumberField` |
| Date | `DateColumn` | | `DateField` |
| Date and time | `DateColumn`, with the time | | `SymfonyField` with `DateTimeType` |
| PHP enumeration (`enumType`) | `ValueColumn` | `EnumFilter` | `SelectField` |
| Time | | | `TimeField` |
| File (attribute of entity-file-bundle) | | | `UploadField` |
| Relation to a single entity | `ValueColumn` | | `EntityField` |
| `updated` | `DateColumn`, last | | |
| Content blocks | | | `ContentBlockField` |

- The collections and the types such as `json` are ignored.
- So are the fields managed by Austral: `id`, `created`, `language`, `domainId`, `position`…
- For a translated entity, the fields of the translation come afterwards, without a filter or a search.

## What has to be checked

### An optional text

A field whose column is not `nullable` is required. When emptied, it gives a message that says the value is required. To accept an empty text, add `required` set to `false`:

```php
->add(TextField::create('subtitle', ['required' => false]))
```

See [form-bundle](../../form-bundle/en/traitement.md#when-the-field-is-emptied).

### The text of an enumeration

The filter and the form show the name of the cases (`Easy`), the list their value (`easy`). To translate them, give [`label_prefix`](../../filter-bundle/en/filtres.md#enumfilter) to the filter and `choice_label` to the field:

```php
->add(SelectField::create('level', [], [
  'enum' => Level::class,
  'form_options' => ['choice_label' => fn (Level $level) => 'level.'.$level->value],
]))
```

### A date with a time

The field keeps the hours and the minutes, not the seconds. To keep them too, add `'with_seconds' => true` next to `widget`.

### A relation

The list and the drop-down list show the result of `__toString()` of the linked entity. A generated entity returns its identifier there: change this method.

The column also runs one query per row. Load the relation in [the query of the module](../../admin-bundle/en/classe-admin.md#the-query).

## Put the module in another one

```bash
php bin/console austral:make:admin Recipe --parent=cooking
```

`--parent` takes the key of the parent module, or several separated by `/`. `--key` changes the key of the module, therefore its address: `recipe` by default, `blog-post` for `BlogPost`.

Both are checked before anything is written: the parent must be an existing module, and the key must not be already taken. It accepts letters, digits, `_` and `-`. Without a parent, `login`, `logout`, `me`, `password` and `two-factor` are reserved for the pages of the back office.

## Start again

The command does not overwrite an Admin class. After a change of the entity, add the column or the field yourself. To start from scratch, delete `src/Admin/RecipeAdmin.php` and run it again.
