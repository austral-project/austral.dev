# Référence

[Sommaire](README.md)

## Commandes

### `austral:entity:initialise-bundle`

```bash
php bin/console austral:entity:initialise-bundle
```

Crée dans le projet les entités fournies par les bundles Austral installés, dans `src/Entity/Austral/<Bundle>/`. Un fichier qui existe déjà n'est **jamais** modifié : la commande peut être relancée après l'ajout d'un bundle.

Bundles concernés : content-block, domain, email, graphic-items, log, mcp, security, seo.

Avec Symfony Flex et les recipes d'Austral, ces fichiers sont déjà copiés à l'installation.

### `austral:entity:decode-text`

```bash
php bin/console austral:entity:decode-text [--dry-run]
```

Convertit en texte simple les valeurs enregistrées en HTML par Austral 3.1. À lancer une seule fois : voir [Nettoyage des textes](nettoyage-des-textes.md#convertir-les-textes-daustral-31).

## Paramètre

| Paramètre | Valeur par défaut | Rôle |
|-----------|-------------------|------|
| `austral.entity.initialise-bundle.path` | `%kernel.project_dir%/src/Entity/Austral` | Dossier créé par `austral:entity:initialise-bundle` |

```yaml
# config/services.yaml
parameters:
  austral.entity.initialise-bundle.path: '%kernel.project_dir%/src/Domain/Entity'
```

La commande ne modifie pas le namespace des fichiers : adaptez-le si vous changez de dossier.

## Services publics

| Alias | Classe (`Austral\EntityBundle\…`) | Rôle |
|-------|-----------------------------------|------|
| `austral.entity_manager` | `EntityManager\EntityManager` | Entity manager sans classe |
| `austral.entity.mapping` | `Mapping\Mapping` | Mapping des entités |
| `austral.entity.entities-attributes` | `EntityAttributes\EntitiesAttributes` | Attributs lus sur les entités |
| `austral.entity.sanitizer` | `Services\Sanitizer` | Nettoyage des textes |
| `austral.entity.initialise-bundle` | `Services\InitialiseBundleEntities` | Copie des entités des bundles |

L'autowiring par classe fonctionne pour les cinq. Les identifiants au nom de la classe sont privés : avec `$container->get()`, utilisez l'alias.

## Tag

| Tag | Interface | Ajout |
|-----|-----------|-------|
| `austral_entity.sanitizer_rule` | `Sanitizer\AustralSanitizerInterface` | Automatique dans une application, manuel dans un bundle |

## Attributs

| Attribut | Cible | Argument |
|----------|-------|----------|
| `#[AustralEntitySanitize]` | Propriété | `config` : nom de la règle, `default` par défaut |
| `#[Slugger]` | Classe | `slugger` : slug de l'entité dans le mapping |

## Méthodes de l'entity manager

`T` désigne la classe de l'entité. « Repository » indique que la méthode existe aussi sur le repository.

### Lecture

| Méthode | Retour | Repository |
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
| `createQueryBuilder(string $alias = 'root', ?string $indexBy = null)` | `?QueryBuilder` | ✓ (alias obligatoire) |

### Écriture

| Méthode | Retour |
|---------|--------|
| `create(array $values = [])` | `T`, non enregistré |
| `duplicate(EntityInterface $sourceObject)` | La copie, non enregistrée |
| `update(EntityInterface $object, bool $andFlush = true, bool $dispatchToFlush = false)` | `$this` |
| `delete(EntityInterface $object, bool $andFlush = true)` | `$this` |
| `deletes(array $objects)` | `$this` |
| `deleteByClosure(?callable $closure, string $alias = 'root')` | `bool` |
| `truncate()` | `$this` |
| `flush()`, `refresh($object)`, `clear()` | `$this` |

### Informations

| Méthode | Retour |
|---------|--------|
| `getClass()` | La classe gérée, ou `null` |
| `getRepository(?string $entity = null)` | Le repository de l'entity manager, ou celui de la classe donnée |
| `getClassMetadata(?string $class = null)` | Les métadonnées Doctrine |
| `getFieldsMapping(?string $class = null)` | Les champs simples |
| `getFieldsMappingWithAssociation()` | Les relations |
| `getFieldsMappingAll()` | Les deux |
| `getDoctrineEntityManager()` | L'entity manager de Doctrine |
| `isPgsql()` | `true` si la base est PostgreSQL |

## Migrer depuis la 3.1

Les changements incompatibles et les commandes de remplacement sont dans le fichier `UPGRADE-4.0.md` du dépôt.
