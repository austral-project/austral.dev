# Interfaces

[Contents](README.md)

An entity says what it can do through the interfaces it implements. The bundles adapt to it:

```php
if ($object instanceof FileInterface)
{
  // the entity has files
}
```

You rarely write these methods yourself: each bundle provides a class or a trait that implements them.

| Interface | An entity that… | Implementation provided |
|-----------|-----------------|------------------------|
| `EntityInterface` | is managed by Austral | `Entity` (entity-bundle) |
| `TranslateMasterInterface` | has translations | `EntityTranslateMasterTrait` (entity-translate-bundle) |
| `TranslateChildInterface` | is the translation of another one | `EntityTranslateChildTrait` (entity-translate-bundle) |
| `FileInterface` | has files | `EntityFileTrait` (entity-file-bundle) |
| `CropperInterface` | has cropped images | `EntityFileCropperTrait` (entity-file-bundle) |
| `FilterByDomainInterface` | belongs to a domain | `FilterByDomainTrait` (domain-bundle) |
| `TrashableInterface` | goes to the trash when it is deleted | Nothing to write: no method |

They all extend `EntityInterface`, except `TrashableInterface`, a simple mark.

## `EntityInterface`

The base of any entity: identifier, conversion to an array and to JSON, reading and writing a field by its name. The details are in the documentation of entity-bundle, page "Entities".

## Translated entities

A translated entity is made of two classes:

- the **master** (`TranslateMasterInterface`) holds what is common to every language;
- the **child** (`TranslateChildInterface`) holds the texts of a language. There is one per language.

The most useful methods of the master:

| Method | Role |
|---------|------|
| `setCurrentLanguage('fr')` | Chooses the current language |
| `getTranslateCurrent()` | The translation of the current language, or `null` |
| `getTranslateByLanguage('en')` | The translation of a language, or `null` |
| `getTranslateReferent()` | The reference translation, or `null` |
| `getLanguages()` | The existing languages |
| `createNewTranslateByLanguage()` | Creates a translation |

And on the child: `getMaster()`, `getLanguage()`, `getIsReferent()`.

## Files and images

`FileInterface` carries the files sent by a form until they are saved: `setUploadFileByFieldname()`, `getUploadFileByFieldname()`, and `setDeleteFileByFieldname()` to ask for a deletion. `CropperInterface` keeps the chosen crops.

## Domains

`FilterByDomainInterface` has two methods, `getDomainId()` and `setDomainId()`. The value `FilterByDomainInterface::DOMAIN_ID_MASTER` (`master`) means the main site.

## Trash

`TrashableInterface` has neither a method nor a column. It only says that the entity can go to the trash. Without [trash-bundle](../../trash-bundle/en/README.md), it has no effect.

## Internal links

`LinkResolverInterface` turns an entity into a public URL:

```php
use Austral\Contracts\Link\LinkResolverInterface;

final class LinkRenderer
{
  public function __construct(private readonly ?LinkResolverInterface $linkResolver = null)
  {
  }

  public function url(string $entityClass, string $id): ?string
  {
    return $this->linkResolver?->resolve($entityClass, $id)?->url;
  }
}
```

The argument is **optional**: without seo-bundle, no service implements the interface, and the method returns `null`. Make it required only if your code makes no sense without a URL.

`resolve()` returns `null` if the entity has no public URL, otherwise a `ResolvedLink`:

| Property | Content |
|-----------|---------|
| `url` | The URL |
| `label` | The default label, usually the name of the entity |
| `object` | The entity |
| `source` | The object specific to the provider, for example the URL of seo-bundle |

Each property can be `null`.

### Provide your own resolution

Without seo-bundle, implement the interface in the project. The autowiring of Symfony links it automatically if your class is the only one to implement it.

## Publication status

The `PublicationStatus` enum has three values: `Published`, `Unpublished` and `Draft`, saved in the database as `published`, `unpublished` and `draft`.

```php
use Austral\Contracts\Enum\PublicationStatus;

PublicationStatus::from('draft')->isPublished(); // false
```

`isPublished()` only answers `true` for `Published`.
