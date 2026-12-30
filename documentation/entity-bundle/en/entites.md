# Entities

[Contents](README.md)

An Austral entity extends `Austral\EntityBundle\Entity\Entity`, which implements `Austral\Contracts\Entity\EntityInterface`. The bundles only depend on the interface.

## What the base class maps

**Nothing.** `Entity` declares PHP properties (`id`, `isCreate`…), but no column. Each entity therefore declares its identifier:

```php
#[ORM\Id]
#[ORM\Column(name: 'id', type: 'string', length: 40)]
protected string $id;
```

The identifier is a **string**, a UUID v4 in every Austral bundle, given in the constructor:

```php
public function __construct()
{
  parent::__construct();
  $this->id = Uuid::uuid4()->toString();
}
```

The object thus has an identifier even before it is saved. An auto-incremented identifier is not suitable: `getId()` returns a `string`.

## New object or existing object

`getIsCreate()` tells whether the object has just been created.

- The constructor sets it to `true`.
- Doctrine does not call the constructor when it loads an object: the value is then `false`.
- A [copy](entity-manager.md#duplicate) keeps the value of its source object.

The value does not change after saving: an object created then saved in the same request always answers `true`.

## Methods to override

| Method | Default | Override it to |
|---------|------------|------------------|
| `__toString()` | The identifier | Show a label, for example in a choice list |
| `arrayObject()` | `['id' => …]` | Choose the data exposed by `json()` |
| `getKeyname()` | `article-<id>` | Return your own `keyname` field |

```php
public function arrayObject(): array
{
  return ['id' => $this->id, 'title' => $this->title];
}
```

`json()` encodes the result of `arrayObject()`, and returns `{}` if the encoding fails.

## Names of the class

For an entity `App\Entity\BlogPost`:

| Method | Result |
|---------|----------|
| `getClassname()` | `BlogPost` |
| `getSnakeClassname()` | `blog_post` |
| `getSluggerClassname()` | `blogpost` |
| `getEntityName()` | `App\Entity\BlogPost` |
| `getClassnameForMapping()` | `App\Entity\BlogPost`, the key of the entity in the [mapping](attributs-et-mapping.md) |
| `objectKey()` | `App\Entity\BlogPost:<id>` |

`getSluggerClassname()` is not the slug of the mapping, which is `blog-post`.

`keynameGenerator()` turns a text into a key: `Mon Été Au Soleil` becomes `mon-ete-au-soleil`.

## Read and write a field by its name

```php
$article->getValueByFieldname('title');
$article->setValueByFieldname('title', 'Nouveau titre');
```

These methods follow the rules of the PropertyAccess component of Symfony (getters, setters, public properties). **A field that cannot be accessed triggers no error**: reading returns `null`, writing does nothing. So check the name of the field if a value seems to be ignored.

### `hydrate()`

```php
$article->hydrate(['title' => 'Titre', 'isPublished' => true]);
```

`hydrate()` writes **directly in the properties**, without going through the setters. The keys that are not properties are ignored. Use it only for data that you control: never give it the content of an HTTP request, because every property can be changed, `id` included.

### `FieldAccessor`

`Austral\EntityBundle\PropertyAccess\FieldAccessor` offers the same rules, but **without ever calling the magic methods** `__get()` and `__set()`. It can therefore be called from these methods without an infinite loop.

```php
use Austral\EntityBundle\PropertyAccess\FieldAccessor;

FieldAccessor::isReadable(Article::class, 'title'); // a class is enough
FieldAccessor::isWritable($article, 'title');
FieldAccessor::getValue($article, 'title');
FieldAccessor::setValue($article, 'title', 'Titre');
```

Unlike the methods of the entity, `getValue()` and `setValue()` throw an exception when the field cannot be accessed.

## Creation and update dates

```php
use Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait;

class Article extends Entity
{
  use EntityTimestampableTrait;
}
```

The trait adds the columns `created` and `updated`, filled in automatically. The Gedmo listener that does it is declared by tools-bundle: no configuration is needed.

- `updated` only changes if the object has really been modified.
- `getCreated()` and `getUpdated()` return **the current date** when the column is empty. To know whether a date exists in the database, check the column in a query.
- A DQL `UPDATE` query or direct SQL does not change `updated`.

## Entities provided by the bundles

Some bundles ship abstract entities (`#[ORM\MappedSuperclass]`) that the project extends, to be able to add fields to them. These classes go in `src/Entity/Austral/<Bundle>/`. They are created:

- by the Symfony Flex recipe of the bundle, at the installation;
- or by the command [`austral:entity:initialise-bundle`](reference.md#australentityinitialise-bundle).
