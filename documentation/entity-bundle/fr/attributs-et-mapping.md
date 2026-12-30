# Attributs et mapping

[Sommaire](README.md)

> Cette page s'adresse à ceux qui veulent **étendre** Austral : créer leurs propres attributs ou écrire un bundle. Pour créer et enregistrer des entités, vous pouvez la sauter.

Un bundle ou un projet peut décrire ses entités avec des attributs PHP. Le **mapping** (`austral.entity.mapping`) rassemble ces descriptions et les rend disponibles partout, sans relire les classes.

## Fonctionnement

1. À la première lecture du mapping, entity-bundle lit les attributs Austral de toutes les entités Doctrine.
2. Il émet `austral.event.entity.initialise.mapping`.
3. Chaque bundle transforme ses attributs en objets de mapping.
4. Le résultat est conservé dans le service, jusqu'à la fin de la requête ou du processus.

Le mapping est disponible dans les requêtes HTTP, les commandes et les workers Messenger.

Sont pris en compte les attributs qui implémentent `AustralEntityAttributeInterface`, posés sur la classe, une propriété ou une méthode. Pour ceux de la classe, le parent **direct** est lu aussi ; l'attribut de l'entité l'emporte sur celui du parent.

## Le slug d'une entité

Chaque entité du mapping a un slug, tiré du nom de sa classe : `BlogPost` devient `blog-post`. Il évite d'exposer un nom de classe, dans une URL par exemple.

```php
use Austral\EntityBundle\Attribute\Slugger;

#[Slugger('actualite')]
class Article extends Entity
```

Donnez un slug explicite quand deux entités ont le même nom court (`App\Entity\Category` et `App\Entity\Blog\Category`) : sinon, le slug ne mène qu'à la dernière enregistrée. `#[Slugger]` se pose sur l'entité elle-même, il n'est pas hérité.

`#[Slugger]` seul ne fait pas entrer l'entité dans le mapping : il lui faut au moins un autre attribut Austral.

## Lire le mapping

```php
use Austral\EntityBundle\Mapping\Mapping;

public function __construct(private readonly Mapping $mapping)
{
}
```

| Méthode | Résultat |
|---------|----------|
| `getEntityMapping($classOrSlug)` | Le mapping d'une entité, ou `null` |
| `getSlugger($class)` | Son slug |
| `getObject($classOrSlug, $id)` | L'objet lu en base, ou `null` |
| `getFieldsMappingByClass($class, $mappingClass)` | Les champs qui ont ce type de mapping, indexés par nom de champ |
| `getFieldsMappingByFieldname($class, $mappingClass, $field)` | Le mapping d'un champ |
| `getAllFieldsMappingClassByFieldname($class, $field)` | Tous les mappings d'un champ |
| `getEntityClassMapping($class, $mappingClass)` | Un mapping posé sur la classe |
| `getEntitiesMapping()` | Toutes les entités |

`getObject()` ne contrôle aucun droit : si l'identifiant vient d'une URL, vérifiez l'accès à l'objet.

## Créer son propre attribut

Exemple : marquer les champs à exporter, avec un libellé.

### 1. L'attribut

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

### 2. Le mapping du champ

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

entity-bundle prépare les entrées du mapping avec une priorité de 1024. À la priorité par défaut, `getEntityMapping()` trouve donc déjà toute entité qui a un attribut Austral.

### 3. L'utilisation

```php
$row = [];
foreach ($this->mapping->getFieldsMappingByClass(Article::class, ExportableMapping::class) as $field)
{
  $row[$field->label] = $field->getObjectValue($article);
}
// ['Titre' => 'Bienvenue']
```

### Un attribut sur la classe

Le principe est le même, avec `EntityClassMapping` à la place de `FieldMapping` :

- l'attribut vise `\Attribute::TARGET_CLASS` ;
- le listener le lit dans `$entityAttributes->getClassAttributes()` ;
- il l'ajoute avec `$entityMapping->addEntityClassMapping(…)`.

`DomainFilter` et `DomainFilterMapping`, dans domain-bundle, en sont un exemple complet.

## Lire une valeur ailleurs que sur l'entité

`getObjectValue()` et `setObjectValue()` passent par un **accesseur**. Celui par défaut, `EntityValueAccessor`, appelle `getValueByFieldname()` et `setValueByFieldname()` sur l'entité. Sur une entité traduite, entity-translate-bundle le remplace pour lire la traduction courante.

Pour votre propre logique, implémentez `ValueAccessorInterface` et donnez l'accesseur au champ :

```php
$fieldMapping->setValueAccessor(new MyValueAccessor());
```

Un accesseur ne doit contenir **ni closure ni service** : le mapping est prévu pour être mis en cache.

## Entités traduites

Les attributs posés sur la classe de traduction sont rattachés à l'entité **maître**. Cherchez-les donc sous `Page::class`, et non `PageTranslate::class`.
