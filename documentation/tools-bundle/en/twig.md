# Twig

[Contents](README.md)

Each tool of this page exists **as a filter and as a function**, unless stated otherwise:

```twig
{{ 'uploads/doc.pdf'|asset_exist }}
{{ asset_exist('uploads/doc.pdf') }}
```

## Files

| Name | Result | Expected path |
|-----|----------|----------------|
| `asset_exist` | Does the file exist? | Relative to the `public/` folder |
| `file_exist` | Does the file exist? | Complete |
| `file_size` | Size in bytes. `file_size(path, true)`: `2 Mo` | Complete |
| `file_mime_type` | MIME type, or `null` | Complete |
| `file_is_image` | Is the extension the one of an image? | Name or path |
| `file_image_size` | `{width: 800, height: 600}`. With `false` as 2nd argument: `800 x 600` | Complete |

```twig
{% if asset_exist('css/print.css') %}
  <link rel="stylesheet" href="{{ asset('css/print.css') }}" media="print">
{% endif %}
```

A missing file gives a size of `0` and a `null` type, without an error. Never pass these functions a path that comes from a visitor.

`file_is_image` only looks at the extension (`jpg`, `jpeg`, `png`, `gif`, `svg`, `webp`), not at the content.

## Arrays

| Name | Example | Result |
|-----|---------|----------|
| `value_by_key` | `data\|value_by_key('title', 'Untitled')` | The value, or the 2nd argument |
| `add_in_array` | `{a: 1}\|add_in_array('b', 2)` | `{a: 1, b: 2}` |
| `unset_in_array` | `{a: 1, b: 2}\|unset_in_array('a')` | `{b: 2}` |
| `ksort` | `{b: 1, a: 2}\|ksort` | `{a: 2, b: 1}` |
| `array_to_string` | `data\|array_to_string` | The array as text |

`value_by_key` also accepts an object: `value_by_key(article, 'title')` calls `getTitle()`. See [AustralTools](australtools.md#read-a-value).

`array_to_string(data, true)` produces an HTML list whose values **are not escaped**. Only add `|raw` to it if all the values are safe.

## Prices

```twig
{{ product.price|price_format('€') }}                      {# 1 234,56 € #}
{{ product.price|price_format('$', 'symbol_comma_dot') }}  {# $1,234.56 #}
```

| Format | Example |
|--------|---------|
| `space_comma`, default | `1 234,56 €` |
| `dot_comma` | `1.234,56 €` |
| `comma` | `1234,56 €` |
| `integer` | `1234 ₽` |
| `symbol_comma_dot` | `$1,234.56` |
| `symbol_apostrophe_dot` | `CHF 1'234.56` |
| `symbol_dot` | `¥1234.56` |
| `symbol_integer` | `¥1234` |
| `indian` | `₹12,34,567.89` |

- The price is rounded, and a `null` value gives 0.
- The spaces are non-breaking: a price is never cut at the end of a line.
- The currency is written as it is. There is no conversion.
- An unknown format is an error.

In PHP, with the `PriceFormat` enum:

```php
use Austral\ToolsBundle\Enum\PriceFormat;

PriceFormat::SpaceComma->format(1234.56, '€');
```

## Miscellaneous

| Name | Role |
|-----|------|
| `uuid()` | A UUID v4. Function only |
| `tools_is_dev()` | `true` in debug mode. Function only |
| `twig_filter_exists('name')` | Does a Twig filter exist? |
| `remove_multi_br` | Replaces several `<br>` in a row with a new paragraph |

## Test the class of an object

```twig
{% if item is instanceof('App\\Entity\\Article') %}
  {{ item.title }}
{% endif %}
```

- Double the `\`: Twig interprets them in a string.
- A child class or a class that implements the requested interface also answers `true`.
- A value that is not an object, or an unknown class, answers `false`, without an error. A mistake in the name of the class therefore goes unnoticed.

## Debugging

| Name | In debug | In production |
|-----|----------|---------------|
| `tools_dump(…)` | Shows the values | Nothing |
| `tools_dump_kill(…)` | Shows and stops the page | Nothing |
| `tools_dump_force(…)` | Shows the values | **Also shows the values to the visitors** |

Remove `tools_dump_force` before going live.
