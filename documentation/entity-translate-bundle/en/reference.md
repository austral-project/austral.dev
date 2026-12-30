# Reference

[Contents](README.md)

## `#[Translate]`

To place on the class of the master.

| Argument | Default | Role |
|----------|--------|------|
| `relationClass` | required | Class of the translations, or interface resolved by Doctrine |
| `fieldname` | `'translate'` | No effect in the bundle today |

## Methods of the master

### Language

| Method | Result |
|---------|----------|
| `setCurrentLanguage(?string $language)` | Chooses the current language |
| `getLanguageCurrent()` | Current language, or `null` |
| `getLanguages()` | Existing languages, in alphabetical order |

### Read the translations

| Method | Result |
|---------|----------|
| `getTranslateCurrent()` | Current translation. Missing language: temporary copy of the reference |
| `getTranslateByLanguage('en')` | Translation in this language, or `null` |
| `getTranslateReferent()` | Reference translation, or `null` |
| `getTranslatesByLanguage()` | Array `['en' => …, 'fr' => …]` |
| `getTranslates()` | Doctrine collection |

### Edit the translations

| Method | Effect |
|---------|-------|
| `createNewTranslateByLanguage()` | Creates an empty translation in the current language. To write in your entity |
| `getTranslateForWrite('title')` | Translation to write in. Creates the first one, error if the language does not exist. Protected: to use in the setters of your entity |
| `addTranslateByLanguage($translation)` | Adds a translation, without checking for duplicates |
| `setTranslateCurrent($translation)` | Adds it and makes it the current translation |
| `removeTranslates($translation)` | Removes it from the object, not from the database |
| `removeAllTranslates()` | Empties the list of the object, not the database |

## Methods of the translation

`getMaster()` / `setMaster()`, `getLanguage()` / `setLanguage()`, `getIsReferent()` / `setIsReferent()`.

## Events listened to

| Event | Action |
|-----------|--------|
| `postLoad` (Doctrine) | Gives the master the language of the request |
| `onFlush` (Doctrine) | Deletes the master when its last translation is deleted |
| `austral.entity_manager.duplicate` | Copies the translations |
| `austral.event.entity.initialise.mapping` | Attaches the attributes of the translation to the master |

The bundle has neither a command, nor a parameter, nor a service to call.

## Common errors

| Symptom | Cause |
|----------|-------|
| `The field "…" of "…" cannot be written` | The language does not exist yet, or no language is chosen. See [the trap](modifier.md#the-trap-to-know) |
| A change is not saved, without an error | Writing through `getTranslateCurrent()` in a missing language. Same page |
| `Call to undefined method …::getTitle()` | Write `$page->title` |
| A page is shown in another language | Missing translation: the [reference](lire.md#the-reference-language) is shown |
| `The field "…" is writable neither on … nor on its translation` | Typing mistake, or missing setter |
| `$translates must not be accessed before initialization` | `$this->translates = new ArrayCollection()` is missing in the constructor |
| A field always shows `null` | Misspelled name: reading throws no error |

## Migrate from 3.1

The incompatible changes are in the `UPGRADE-4.0.md` file of the repository. To remember:

- the interfaces come from `Austral\Contracts\Translate`;
- each master must have `getTranslateClassname()`;
- reading a field no longer creates an empty translation.
