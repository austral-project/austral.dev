# Cleaning texts

[Contents](README.md)

`#[AustralEntitySanitize]` cleans a text field before it is saved, to prevent the injection of HTML or scripts.

```php
use Austral\EntityBundle\Attribute\AustralEntitySanitize;

#[AustralEntitySanitize('text')]
#[ORM\Column(name: 'title', type: 'string', length: 255, nullable: true)]
protected ?string $title = null;

#[AustralEntitySanitize('html')]
#[ORM\Column(name: 'body', type: 'text', nullable: true)]
protected ?string $body = null;
```

## Choose a rule

| Rule | For | In the template |
|-------|------|------------------|
| `text` | Name, title, summary, URL: everything that is not HTML | `{{ article.title }}` |
| `html` | Content of an editor, with a precise list of tags | `{{ article.body\|raw }}` |
| `default` | HTML, with all the tags considered safe by Symfony | `{{ article.body\|raw }}` |

Without an argument, the rule is `default`. For a title, always write `text`.

### Result on the same text

| Input | `text` | `html` and `default` |
|--------|--------|---------------------|
| `Anna's café & co` | `Anna's café & co` | `Anna&#039;s café &amp; co` |
| `<b>Title</b>` | `Title` | `<b>Title</b>` |
| `A<script>alert(1)</script>` | `A` | `A` |
| `a < b` | `a < b` | Encoded character |

`text` keeps the characters as they were typed: Twig escapes them when they are displayed. **So never display a `text` field with `|raw`.** Conversely, an `html` field displayed without `|raw` would show `Anna&#039;s café`.

### Tags of the `html` rule

- Text: `p`, `br`, `strong`, `b`, `em`, `i`, `u`, `s`, `h1` to `h6`, `blockquote`, `q`
- Lists: `ul`, `ol`, `li`
- Containers: `div` and `span`, with `class`
- Links: `a`, with `href`, `title`, `target`, `rel`. Addresses `http`, `https`, `mailto`, `tel`, and relative links
- Images: `img`, with `src`, `alt`, `width`, `height`, `loading`

The other tags and attributes are removed. A table (`table`), for example, disappears with its content.

`default` accepts more tags, including tables, but removes the `class` attribute.

### Length of the text

The rules provided **do not limit the length** of the text. If a public form fills in an `html` field, limit its size with a validation constraint (`#[Assert\Length]`): cleaning a huge text costs time and memory.

## Write your own rule

```php
<?php

declare(strict_types=1);

namespace App\Sanitizer;

use Austral\EntityBundle\Sanitizer\AustralSanitizerInterface;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerInterface;

final class ArticleHtmlSanitizer implements AustralSanitizerInterface
{
  public function getName(): string
  {
    return 'article_html';
  }

  public function getSanitizer(): HtmlSanitizerInterface
  {
    $config = new HtmlSanitizerConfig()
      ->allowSafeElements()
      ->allowRelativeLinks()
      ->allowRelativeMedias()
      ->withMaxInputLength(500_000);

    return new HtmlSanitizer($config);
  }
}
```

```php
#[AustralEntitySanitize('article_html')]
```

**Keep the call to `withMaxInputLength()`.** Without it, Symfony cuts the text at 20,000 bytes, without an error. The value `-1` removes the limit.

The service is recognized automatically, thanks to the autoconfiguration of the application. In a bundle, add the tag `austral_entity.sanitizer_rule`.

An unknown rule name throws an `\InvalidArgumentException` when saving.

### Replace a provided rule

Giving the name `html` to a new rule is not enough: the one of the bundle is loaded after it and wins. Replace the service:

```yaml
# config/services.yaml
services:
  Austral\EntityBundle\Sanitizer\AustralHtmlSanitizer:
    class: App\Sanitizer\ProjectHtmlSanitizer
    tags: [ austral_entity.sanitizer_rule ]
```

`ProjectHtmlSanitizer` is a class like the previous one, whose `getName()` returns `html`. The rule then changes for every bundle.

## When the text is cleaned

The cleaning is done by a Doctrine listener when saving, for a new object as well as for a modified one. A new object is also cleaned as soon as `persist()` is called. All this works even without the entity manager of Austral.

**These are not cleaned:**

- DQL and SQL queries;
- the entities of a Doctrine connection other than `default`;
- the values that are not strings, such as a JSON array;
- the values already in the database: they will be at their next change.

## Convert the texts of Austral 3.1

In 3.1, titles were saved as HTML (`Anna&#039;s café`). After you have moved a field to the `text` rule, convert the existing values. **Back up the database first.**

```bash
php bin/console austral:entity:decode-text --dry-run   # counts, without changing anything
php bin/console austral:entity:decode-text
```

The command processes all the fields that have the `text` rule, in a transaction, without changing the `updated` dates. **Run it only once**: a second run would also decode the texts where `&lt;` was written on purpose.
