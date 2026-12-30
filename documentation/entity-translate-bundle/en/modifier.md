# Create and edit translations

[Contents](README.md)

## The trap to know

> **You can only write in a language that already exists.**

```php
// The page only exists in French
$page->setCurrentLanguage('en');
$page->title = 'Hello';         // LogicException
```

The same error happens in a command, when `setCurrentLanguage()` is forgotten. The message says which language is missing.

The rule: **add the language first, write afterwards.** Only exception: the very first translation, created automatically.

> This protection acts on `$page->title = …`. It does not see `$page->getTranslateCurrent()->setTitle(…)`: for a missing language, you then write in a temporary copy, and the value is lost **without an error**. To write, use `getTranslateByLanguage()` instead.
>
> If you add a `setTitle()` to the master, write with `getTranslateForWrite()`, which has the same protection:
>
> ```php
> public function setTitle(?string $title): self
> {
>   $this->getTranslateForWrite('title')->setTitle($title);
>
>   return $this;
> }
> ```

## Add a language

### From the reference

This is what the back office does: the texts of the reference are copied, and only have to be translated.

```php
// src/EntityManager/PageEntityManager.php
public function addLanguage(Page $page, string $language): void
{
  $referent = $page->getTranslateReferent();
  if (null === $referent || null !== $page->getTranslateByLanguage($language))
  {
    return;
  }
  $translate = $this->duplicate($referent);
  $translate->setLanguage($language);
  $translate->setIsReferent(false);
  $page->addTranslateByLanguage($translate);
  $this->update($page);
}
```

Then:

```php
$this->pages->addLanguage($page, 'en');

$page->setCurrentLanguage('en');
$page->title = 'Hello';
$this->pages->update($page);
```

`duplicate()` gives a new identifier to the copy.

### From nothing

```php
$page->setCurrentLanguage('de');
$page->createNewTranslateByLanguage()->setTitle('Hallo');
$this->pages->update($page);
```

> First check that the language does not exist. These methods add a translation without checking: you would have two in the same language, or an error with the uniqueness constraint.

## Edit

```php
$page->setCurrentLanguage('en');
$page->title = 'Hello';
```

Or directly:

```php
$page->getTranslateByLanguage('en')?->setTitle('Hello');
```

In both cases, save the master: `$this->pages->update($page)`.

Writing a field that exists neither in the master nor in the translation throws a `LogicException`.

## Delete a language

```php
$translate = $page->getTranslateByLanguage('en');
if (null !== $translate)
{
  $this->pages->delete($translate);
}
```

- `$page->removeTranslates($translate)` **is not enough**: the translation leaves the object, not the database.
- The `$page` object already loaded keeps the old list of languages. To go on using it, also call `$page->removeTranslates($translate)`.
- Deleting the **last** translation also deletes the page: a page without any language makes no sense.
- If you delete the reference, mark another one with `setIsReferent(true)`. Otherwise, it is the first one in alphabetical order.

## Delete or duplicate the entity

```php
$this->pages->delete($page);              // supprime aussi ses traductions

$copy = $this->pages->duplicate($page);   // copie aussi ses traductions
$this->pages->update($copy);
```

## In a command or a worker

Without a web request, no language is chosen. To process every language:

```php
foreach ($page->getTranslates() as $translate)
{
  $translate->setTitle(trim((string) $translate->getTitle()));
}
$this->pages->update($page);
```
