# AustralTools

[Contents](README.md)

`Austral\ToolsBundle\AustralTools` is a class of static methods. There is nothing to inject:

```php
use Austral\ToolsBundle\AustralTools;
```

## Texts and slugs

| Method | Example | Result |
|---------|---------|----------|
| `slugger()` | `'Café in Nantes'` | `cafe-in-nantes` |
| | `'BlogPost'` | `blog-post` |
| `strip()` | `'The Café is very big!'` | `the-cafe-is-very-big` |
| `stripFilter()` | `'Le blog et le site sont super'` | `blog-site-sont-super` |
| `generatorKey()` | `'Café in Nantes, 2026'` | `cafe-in-nantes,-2026` |
| `removeAccents()` | `'café'` | `cafe` |
| `random(12)` | | 12 letters and digits |

- For a URL, use **`slugger()`**. `slugger($text, true, true)` keeps the `/`: `blog/Café 2026` becomes `blog/cafe-2026`.
- `stripFilter()` only removes the small words of French (`le`, `et`, `de`…): its example is in French for this reason.
- `generatorKey()` keeps the punctuation: use it only for simple names.
- `removeAccents()` also removes the `!`.
- `random()` accepts a type: `AustralTools::RANDOM_TYPE_LETTERS` or `RANDOM_TYPE_NUMBERS`. The draw is cryptographically secure.

### Replace variables

```php
AustralTools::replaceKeyByValue('Hello %name%', ['name' => 'Lea']); // Hello Lea
```

A variable without a value stays in the text. With `false` as third argument, it is replaced by nothing. These count as no value: `null`, `''`, `false` and `[]`. The value `0` is shown.

## Read a value

```php
AustralTools::valueByKey($data, 'title', 'Untitled');
```

- **Array**: the value of the key, or the default value if it is missing or `null`.
- **Object**: the result of the `title()` method, otherwise of `getTitle()`, otherwise of the current translation.

As the key can name **any method without argument** of the object, never take it from an HTTP request.

## Files

| Method | Result |
|---------|----------|
| `join('/var/www', 'public', '/a.jpg')` | `/var/www/public/a.jpg`. The result is always an absolute path |
| `mimeType($path)` | MIME type read in the content, or `null` |
| `extension($path)` | Extension, or `null` if the file does not exist |
| `isImage($name)` | From the extension only |
| `imageDimension($path, true)` | `['width' => 800, 'height' => 600]` |
| `humanizeSize($bytes)` | `1.5 Go`. Also accepts the path of a file |
| `unHumanizeSize('10Mo')` | `10485760` |

`join()` assembles the pieces without handling `..`: check a file name provided by a user before you use it.

`unHumanizeSize()` accepts decimals, with a point or a comma, and a space before the unit: `1.5Go`, `1,5 Go`, `512k`. Without a unit, the number is in bytes. A text that is not recognized gives `0`.

## Arrays

| Method | Role |
|---------|------|
| `first($array, $default)`, `last(…)` | First and last item |
| `unsetInArray($array, ['a', 'b'])` | Removes `$array['a']['b']` and returns the array. The path must exist |
| `flattenArray('.', ['a' => ['b' => 1]])` | `['a.b' => 1]`. A list stays whole under its key |
| `arrayToString($array)` | Readable text. With `true`, an HTML list that is **not escaped** |

## Classes

| Method | Role |
|---------|------|
| `usedImplements($class, $interfaces)` | Does the class implement one of the interfaces? |
| `usedClass($class, $traitOrParent)` | Does the class, or a parent, use this trait or this class? |
| `createGetterFunction('is_published')` | `getIsPublished` |
| `createSetterFunction('title')` | `setTitle` |

## Debugging

| Method | In debug | In production |
|---------|----------|---------------|
| `dump(…)` | Shows, with the file and the line of the call | Nothing |
| `dumpKill(…)` | Shows and stops the script | Nothing |
| `dumpForce(…)` | Shows | **Also shows** |
| `dumpKillForce(…)` | Shows and stops | **Also shows and stops** |

`memoryUsageStart('name')` and `memoryUsageEnd('name')` measure the memory used between two points.
