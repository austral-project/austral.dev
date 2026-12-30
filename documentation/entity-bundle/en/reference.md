# Reference

[Contents](README.md)

## Commands

### `austral:entity:initialise-bundle`

```bash
php bin/console austral:entity:initialise-bundle
```

Creates in the project the entities provided by the installed Austral bundles, in `src/Entity/Austral/<Bundle>/`. A file that already exists is **never** changed: the command can be run again after a bundle is added.

Bundles concerned: content-block, domain, email, graphic-items, log, mcp, security, seo.

With Symfony Flex and the Austral recipes, these files are already copied at the installation.

### `austral:entity:decode-text`

```bash
php bin/console austral:entity:decode-text [--dry-run]
```

Converts to plain text the values saved as HTML by Austral 3.1. To run only once: see [Cleaning texts](nettoyage-des-textes.md#convert-the-texts-of-austral-31).

## Parameter

| Parameter | Default value | Role |
|-----------|-------------------|------|
| `austral.entity.initialise-bundle.path` | `%kernel.project_dir%/src/Entity/Austral` | Folder created by `austral:entity:initialise-bundle` |

```yaml
# config/services.yaml
parameters:
  austral.entity.initialise-bundle.path: '%kernel.project_dir%/src/Domain/Entity'
```

The command does not change the namespace of the files: adapt it if you change the folder.

## Public services

| Alias | Class (`Austral\EntityBundle\…`) | Role |
|-------|-----------------------------------|------|
| `austral.entity_manager` | `EntityManager\EntityManager` | Entity manager without a class |
| `austral.entity.mapping` | `Mapping\Mapping` | Mapping of the entities |
| `austral.entity.entities-attributes` | `EntityAttributes\EntitiesAttributes` | Attributes read on the entities |
| `austral.entity.sanitizer` | `Services\Sanitizer` | Cleaning of the texts |
| `austral.entity.initialise-bundle` | `Services\InitialiseBundleEntities` | Copy of the entities of the bundles |

Autowiring by class works for all five. The identifiers with the name of the class are private: with `$container->get()`, use the alias.

## Tag

| Tag | Interface | Added |
|-----|-----------|-------|
| `austral_entity.sanitizer_rule` | `Sanitizer\AustralSanitizerInterface` | Automatically in an application, by hand in a bundle |

## Attributes

| Attribute | Target | Argument |
|----------|-------|----------|
| `#[AustralEntitySanitize]` | Property | `config`: name of the rule, `default` by default |
| `#[Slugger]` | Class | `slugger`: slug of the entity in the mapping |

## Methods of the entity manager

`T` is the class of the entity. "Repository" means that the method also exists on the repository.

### Reading

| Method | Returns | Repository |
|---------|--------|------------|
| `retrieveById(string $id, ?callable $closure = null)` | `?T` | ✓ |
| `retrieveByKey(string $key, string $value, ?callable $closure = null)` | `?T` | ✓ |
| `retrieveByClosure(?callable $closure = null)` | `?T` | ✓ |
| `selectAll(string $orderByAttribute = 'id', string $orderByType = 'ASC', ?callable $closure = null)` | `array` | ✓ |
| `selectByClosure(?callable $closure, string $alias = 'root')` | `array` | ✓ |
| `selectByQueryBuilder(QueryBuilder $queryBuilder)` | `array` | ✓ |
| `selectArrayLanguages(EntityInterface $object, ?callable $closure = null)` | `array` | ✓ |
| `paginatorByQueryBuilder(QueryBuilder $queryBuilder)` | `PaginatorResult` | ✓ |
| `paginatorByClosure(?callable $closure, string $alias = 'root')` | `PaginatorResult` | ✓ |
| `countAll(?callable $closure = null)` | `int` | ✓ |
| `countByQueryBuilder(QueryBuilder $queryBuilder)` | `int` | ✓ |
| `createQueryBuilder(string $alias = 'root', ?string $indexBy = null)` | `?QueryBuilder` | ✓ (alias required) |

### Writing

| Method | Returns |
|---------|--------|
| `create(array $values = [])` | `T`, not saved |
| `duplicate(EntityInterface $sourceObject)` | The copy, not saved |
| `update(EntityInterface $object, bool $andFlush = true, bool $dispatchToFlush = false)` | `$this` |
| `delete(EntityInterface $object, bool $andFlush = true)` | `$this` |
| `deletes(array $objects)` | `$this` |
| `deleteByClosure(?callable $closure, string $alias = 'root')` | `bool` |
| `truncate()` | `$this` |
| `flush()`, `refresh($object)`, `clear()` | `$this` |

### Information

| Method | Returns |
|---------|--------|
| `getClass()` | The class managed, or `null` |
| `getRepository(?string $entity = null)` | The repository of the entity manager, or the one of the class given |
| `getClassMetadata(?string $class = null)` | The Doctrine metadata |
| `getFieldsMapping(?string $class = null)` | The simple fields |
| `getFieldsMappingWithAssociation()` | The relations |
| `getFieldsMappingAll()` | Both |
| `getDoctrineEntityManager()` | The entity manager of Doctrine |
| `isPgsql()` | `true` if the database is PostgreSQL |

## Migrate from 3.1

The incompatible changes and the replacement commands are in the `UPGRADE-4.0.md` file of the repository.
