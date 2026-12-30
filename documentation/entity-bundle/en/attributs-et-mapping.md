# Attributes and mapping

[Contents](README.md)

> This page is for those who want to **extend** Austral: create their own attributes or write a bundle. To create and save entities, you can skip it.

A bundle or a project can describe its entities with PHP attributes. The **mapping** (`austral.entity.mapping`) gathers these descriptions and makes them available everywhere, without reading the classes again.

## How it works

1. At the first reading of the mapping, entity-bundle reads the Austral attributes of all the Doctrine entities.
2. It dispatches `austral.event.entity.initialise.mapping`.
3. Each bundle turns its attributes into mapping objects.
4. The result is kept in the service, until the end of the request or of the process.

The mapping is available in HTTP requests, commands and Messenger workers.

The attributes taken into account are those that implement `AustralEntityAttributeInterface`, placed on the class, a property or a method. For those of the class, the **direct** parent is read too; the attribute of the entity wins over the one of the parent.

## The slug of an entity

Each entity of the mapping has a slug, taken from the name of its class: `BlogPost` becomes `blog-post`. It avoids exposing a class name, in a URL for example.

```php
use Austral\EntityBundle\Attribute\Slugger;

#[Slugger('actualite')]
class Article extends Entity
```

Give an explicit slug when two entities have the same short name (`App\Entity\Category` and `App\Entity\Blog\Category`): otherwise, the slug only leads to the last one registered. `#[Slugger]` is placed on the entity itself, it is not inherited.

`#[Slugger]` alone does not bring the entity into the mapping: it needs at least one other Austral attribute.

## Read the mapping

```php
use Austral\EntityBundle\Mapping\Mapping;

public function __construct(private readonly Mapping $mapping)
{
}
```

| Method | Result |
|---------|----------|
| `getEntityMapping($classOrSlug)` | The mapping of an entity, or `null` |
| `getSlugger($class)` | Its slug |
| `getObject($classOrSlug, $id)` | The object read in the database, or `null` |
| `getFieldsMappingByClass($class, $mappingClass)` | The fields that have this type of mapping, indexed by field name |
| `getFieldsMappingByFieldname($class, $mappingClass, $field)` | The mapping of a field |
| `getAllFieldsMappingClassByFieldname($class, $field)` | All the mappings of a field |
| `getEntityClassMapping($class, $mappingClass)` | A mapping placed on the class |
| `getEntitiesMapping()` | All the entities |

`getObject()` checks no right: if the identifier comes from a URL, check the access to the object.

## Create your own attribute

Example: mark the fields to export, with a label.

### 1. The attribute

```php
<?php

declare(strict_types=1);

namespace App\Attribute;

use Austral\EntityBundle\Attribute\AustralEntityAttribute;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class Exportable extends AustralEntityAttribute
{
  public function __construct(public string $label)
  {
  }
}
```

```php
#[Exportable(label: 'Titre')]
#[ORM\Column(name: 'title', type: 'string', length: 255, nullable: true)]
protected ?string $title = null;
```

### 2. The mapping of the field

```php
<?php

declare(strict_types=1);

namespace App\Mapping;

use Austral\EntityBundle\Mapping\FieldMapping;

/**
 * @extends FieldMapping<object>
 */
final class ExportableMapping extends FieldMapping
{
  public function __construct(public readonly string $label)
  {
  }
}
```

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Attribute\Exportable;
use App\Mapping\ExportableMapping;
use Austral\EntityBundle\Event\EntityMappingEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: EntityMappingEvent::EVENT_AUSTRAL_ENTITY_INITIALISE_MAPPING)]
final class ExportableMappingListener
{
  public function __invoke(EntityMappingEvent $event): void
  {
    foreach ($event->getEntitiesAttributes()->all() as $entityAttributes)
    {
      $entityMapping = $event->getMapping()->getEntityMapping($entityAttributes->getClassname());
      foreach ($entityAttributes->getFieldsAttributes() as $fieldname => $attributes)
      {
        $exportable = $attributes[Exportable::class] ?? null;
        if ($exportable instanceof Exportable)
        {
          $entityMapping?->addFieldMapping($fieldname, new ExportableMapping($exportable->label));
        }
      }
    }
  }
}
```

entity-bundle prepares the entries of the mapping with a priority of 1024. At the default priority, `getEntityMapping()` therefore already finds any entity that has an Austral attribute.

### 3. Usage

```php
$row = [];
foreach ($this->mapping->getFieldsMappingByClass(Article::class, ExportableMapping::class) as $field)
{
  $row[$field->label] = $field->getObjectValue($article);
}
// ['Titre' => 'Bienvenue']
```

### An attribute on the class

The principle is the same, with `EntityClassMapping` instead of `FieldMapping`:

- the attribute targets `\Attribute::TARGET_CLASS`;
- the listener reads it in `$entityAttributes->getClassAttributes()`;
- it adds it with `$entityMapping->addEntityClassMapping(…)`.

`DomainFilter` and `DomainFilterMapping`, in domain-bundle, are a complete example of it.

## Read a value elsewhere than on the entity

`getObjectValue()` and `setObjectValue()` go through an **accessor**. The default one, `EntityValueAccessor`, calls `getValueByFieldname()` and `setValueByFieldname()` on the entity. On a translated entity, entity-translate-bundle replaces it to read the current translation.

For your own logic, implement `ValueAccessorInterface` and give the accessor to the field:

```php
$fieldMapping->setValueAccessor(new MyValueAccessor());
```

An accessor must contain **neither a closure nor a service**: the mapping is meant to be cached.

## Translated entities

The attributes placed on the translation class are attached to the **master** entity. Look for them under `Page::class`, not `PageTranslate::class`.
