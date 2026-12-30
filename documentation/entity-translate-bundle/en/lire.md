# Read in the right language

[Contents](README.md)

## The current language

Each master has a current language. It decides which translation is used.

| Situation | Current language |
|-----------|-----------------|
| Web page | The one of the request: `language` attribute of the route, otherwise `_locale`, otherwise the locale of Symfony |
| Command, Messenger worker | **None** |
| Entity you have just created | **None** |

In a web page, the choice is made by itself, when the entity is loaded. Elsewhere, make it yourself:

```php
$page->setCurrentLanguage('en');
```

The effect is immediate and only concerns this object.

## In Twig

```twig
{{ page.title }}
{{ page.isPublished ? 'En ligne' : 'Brouillon' }}
```

A translated field is written like an ordinary field. The bundle first looks in the master, then in the translation.

For a precise language:

```twig
{{ page.translateByLanguage('en').title }}
```

To list the languages:

```twig
{% for language in page.languages %}
  <a href="{{ path('page', {id: page.id, _locale: language}) }}">{{ language }}</a>
{% endfor %}
```

## In PHP

```php
$page->title;                                   // field of the current translation
$page->getValueByFieldname('title');            // same thing, with a variable name
$page->getTranslateCurrent()?->getTitle();      // through the translation
$page->getTranslateByLanguage('en')?->getTitle();
```

> `$page->getTitle()` **does not exist**: the master only has its own methods. Write `$page->title`, or go through the translation. The latter has an advantage: your editor and PHPStan understand it.

An unknown field returns `null`, without an error: beware of typing mistakes.

## The reference language

One translation per entity is the **reference** (`is_referent`). It is usually the first one created.

When the requested language does not exist, the master shows the reference:

| Translations | Current language | `page.title` |
|-------------|-----------------|--------------|
| `fr` (reference), `en` | `en` | English title |
| `fr` (reference), `en` | `de` | **French** title |
| `fr` (reference), `en` | none | **French** title |
| none | `fr` | `null` |

If no translation is marked as the reference, the first one in alphabetical order takes its place.

A German visitor therefore sees a page in French rather than an empty page. To know whether the language really exists:

```php
if (null === $page->getTranslateByLanguage('de'))
{
  // no German version
}
```

> Do not do this test with `getTranslateCurrent()`: for a missing language, this method returns a **temporary copy** of the reference. It is meant for reading, and is [never saved](modifier.md#the-trap-to-know).

Reading never creates anything in the database.
