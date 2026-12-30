# Filters

[Contents](README.md)

All the filters are in `Austral\FilterBundle\Filter`. The first argument is the name, the second one the options:

```php
new TextFilter('title', ['operator' => 'starts_with'])
```

## Choose a filter

| Need | Filter |
|--------|--------|
| Search a text in several properties | [`SearchFilter`](#searchfilter) |
| Search a text in one property | [`TextFilter`](#textfilter) |
| Choose in a list | [`ChoiceFilter`](#choicefilter) |
| Choose a case of a PHP enumeration | [`EnumFilter`](#enumfilter) |
| Choose a related entity | [`EntityFilter`](#entityfilter) |
| Yes or no | [`BooleanFilter`](#booleanfilter) |
| Filled in or not | [`ExistsFilter`](#existsfilter) |
| Compare a number | [`NumberFilter`](#numberfilter) |
| A precise day | [`DateFilter`](#datefilter) |
| Between two dates or two numbers | [`RangeFilter`](#rangefilter) |
| "This week", "this month"… | [`PeriodFilter`](#periodfilter) |

## Common options

| Option | Default | Role |
|--------|------------|------|
| `label` | `fields.<name>.entitled` | Title, `false` for none |
| `property_path` | the name | Filtered property: `category.name` |
| `field_options` | `[]` | Options of the form-bundle field: `placeholder`, `size`, `form_options`… |
| `visible` | `true` | `false`: neither shown, nor read in the address |
| `format` | | Function that writes the value of the active filter |

The name is used in the address: letters, digits and `_` only. To filter a relation, give a simple name and a path:

```php
new TextFilter('category_name', ['property_path' => 'category.name'])
```

With `format`, you choose the text shown:

```php
new NumberFilter('servings', ['format' => fn (int|float $value): string => "$value personnes"])
```

## SearchFilter

A single field, several properties. It is enough for one of them to contain the text:

```php
new SearchFilter('search', ['properties' => ['title', 'content', 'steps.text']])
```

`properties` is required. The other options are those of `TextFilter`. Its title is `filter.search.entitled`.

> The text is searched as a single piece: "pie apple" does not find "Apple pie". For a real search by words, use elastic-search-bundle.

## TextFilter

| Option | Default | Values |
|--------|------------|---------|
| `operator` | `contains` | `contains`, `equal`, `starts_with`, `ends_with` |
| `case_sensitive` | `false` | `true` to distinguish capital and lowercase letters |

`%` and `_` typed by the visitor are searched as they are. Accents depend on your database.

On a number or a date, the text of the value is compared: "6" finds 6 and 16. For an exact number, use `NumberFilter` instead.

## ChoiceFilter

```php
new ChoiceFilter('level', ['choices' => ['level.easy' => 'easy', 'level.hard' => 'hard']])
```

| Option | Default | Role |
|--------|------------|------|
| `choices` | required | Text => value |
| `multiple` | `false` | Several choices possible |
| `widget` | `select` | `choice`: buttons instead of the drop-down list |
| `placeholder` | `filter.all` | Text of the empty choice |
| `translate_choices` | `true` | `false`: texts shown as they are |

## EnumFilter

A `ChoiceFilter` filled with the cases of a backed enumeration:

```php
new EnumFilter('level', ['enum' => Level::class, 'label_prefix' => 'level.'])
```

| Option | Role |
|--------|------|
| `enum` | Class of the enumeration, required |
| `label_prefix` | Translation key: prefix followed by the value. Without it, the name of the case |
| `cases` | To keep only certain cases |

## EntityFilter

```php
new EntityFilter('category', [
  'class' => Category::class,
  'choice_label' => 'name',
  'query_builder' => fn (CategoryRepository $repository) => $repository->createQueryBuilder('category')->orderBy('category.name'),
])
```

| Option | Default | Role |
|--------|------------|------|
| `class` | required | Class of the entity |
| `multiple` | `false` | Several entities |
| `choice_label` | | Text of each choice: property or function |
| `query_builder` | | Limit or sort the choices |
| `placeholder` | `filter.all` | Text of the empty choice |

The address contains the identifiers. An identifier that is not among the choices is ignored.

`choice_label` is used in the drop-down list and for the active filter. Without it, the entity must have a `__toString()` method.

> With `multiple`, the `format` option receives an array of entities.

## BooleanFilter

All, yes or no. With `'empty' => true`, a fourth choice finds the values that are not filled in.

| Option | Default |
|--------|------------|
| `empty` | `false` |
| `yes_label` | `filter.boolean.yes` |
| `no_label` | `filter.boolean.no` |
| `empty_label` | `filter.boolean.empty` |
| `placeholder` | `filter.all` |

## ExistsFilter

All, filled in or not filled in. It works on a property, a relation or a collection:

```php
new ExistsFilter('steps') // With or without steps
```

Options: `yes_label` (`filter.exists.yes`), `no_label` (`filter.exists.no`), `placeholder` (`filter.all`).

> An empty text (`''`) counts as filled in. Only `null` does not.

## NumberFilter

`operator` is `=` by default. Other values: `<>`, `>`, `>=`, `<`, `<=`.

```php
new NumberFilter('servings', ['operator' => '>='])
```

With `<>`, the items without a value are not found: this is the rule of SQL.

## DateFilter

Finds the whole day, whether the column contains a time or not.

| Option | Default | Role |
|--------|------------|------|
| `display_format` | the one of the field: `d/m/Y` | Format of the date of the active filter |

For dates such as `2026-12-24`, in the field and the active filter: `'field_options' => ['date_format' => 'yyyy-MM-dd']`.

In the address, the date follows the format of the field: `filters[default][updatedAt]=24/12/2026`.

## RangeFilter

Two fields, "from" and "to". Only one can be filled in. The limits are included, and the end day counts as a whole.

```php
new RangeFilter('updatedAt')
new RangeFilter('servings', ['type' => 'number'])
```

| Option | Default |
|--------|------------|
| `type` | `date`, or `number` |
| `from_label` | `fields.<name>.from.entitled` |
| `to_label` | `fields.<name>.to.entitled` |
| `display_format` | the one of the field: `d/m/Y` |

In the address, the fields are named `<name>_from` and `<name>_to`.

## PeriodFilter

A period calculated from today:

```php
new PeriodFilter('updatedAt', ['periods' => [PeriodFilter::TODAY, PeriodFilter::THIS_WEEK, PeriodFilter::THIS_MONTH]])
```

| Value | Period |
|--------|---------|
| `today`, `yesterday` | The day |
| `last_7_days`, `last_30_days` | Today included |
| `this_week`, `last_week` | From Monday to Sunday |
| `this_month`, `last_month` | The month |
| `this_year`, `last_year` | The year |

Without `periods`, they are all offered. The texts are `filter.period.<value>`, or the prefix given by `label_prefix`. The `now` option replaces the current date in your tests.
