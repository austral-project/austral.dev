# Repository et requêtes

[Sommaire](README.md)

Les méthodes de cette page existent sur le repository **et** sur l'entity manager, qui les délègue. Votre code appelle en général l'entity manager.

Le repository doit étendre `Austral\EntityBundle\Repository\EntityRepository` et être déclaré sur l'entité :

```php
#[ORM\Entity(repositoryClass: ArticleRepository::class)]
```

Sans cela, l'entity manager ne trouve rien et ne signale pas d'erreur. Le repository n'est pas un service : passez par l'entity manager au lieu de l'injecter.

## Récupérer un objet

```php
$articles->retrieveById($id);
$articles->retrieveByKey('keyname', 'accueil');
$articles->retrieveByClosure(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->andWhere('root.isPublished = true')
    ->orderBy('root.created', 'DESC');
});
```

| Méthode | Aucun résultat | Plusieurs résultats |
|---------|----------------|---------------------|
| `retrieveById()` | `null` | Impossible |
| `retrieveByKey()` | `null` | `NonUniqueResultException` |
| `retrieveByClosure()` | `null` | Le premier |

- `retrieveByKey()` attend une valeur `string` et un champ de l'entité. Un champ inconnu lève une `\InvalidArgumentException`. Utilisez-la sur un champ unique.
- `retrieveByClosure()` limite la requête à une ligne SQL. N'y chargez pas une collection avec un `addSelect()` sur une jointure : elle serait incomplète.

## Récupérer une liste

```php
$articles->selectAll('title', 'ASC');
$articles->selectByClosure(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->andWhere('root.isPublished = true');
});
$articles->selectByQueryBuilder($queryBuilder);
```

`selectAll()` renvoie un tableau **indexé par l'identifiant**. Les deux autres renvoient une liste indexée à partir de 0.

`createQueryBuilder()` crée une requête avec l'alias `root` par défaut :

```php
$queryBuilder = $articles->createQueryBuilder()
  ->where('root.isPublished = :isPublished')
  ->setParameter('isPublished', true);
```

## Écrire une closure

Presque toutes les méthodes acceptent un `callable` qui reçoit le query builder : une closure, `static` ou non, une méthode (`$this->filter(...)`) ou un objet avec `__invoke()`.

```php
$articles->selectByClosure(static fn (AustralQueryBuilder $queryBuilder) => $queryBuilder->andWhere('root.isPublished = true'));
```

- Modifiez le query builder reçu. Ce que la closure renvoie est ignoré.
- `$this` désigne la classe où la closure est écrite, comme partout en PHP. En 3.1, c'était le repository.
- Utilisez `andWhere()` : avec `retrieveByKey()`, un `where()` remplacerait la condition sur la clé.

## Paginer

```php
$queryBuilder = $articles->createQueryBuilder()
  ->orderBy('root.created', 'DESC')
  ->setFirstResult(($page - 1) * 20)
  ->setMaxResults(20);

$result = $articles->paginatorByQueryBuilder($queryBuilder);
if ($result->getException())
{
  throw $result->getException();
}

$result->getObjects(); // les articles de la page
$result->getCount();   // le total, sans la pagination
$result->first();      // le premier article, ou null
```

**Une requête en erreur ne lève pas d'exception** : le résultat est vide, avec un total de 0. Contrôlez `getException()`, sinon une erreur ressemble à une liste vide.

`paginatorByClosure()` fait la même chose à partir d'une closure. Sans `setMaxResults()`, tous les objets sont renvoyés.

## Compter

```php
$articles->countAll();
$articles->countAll(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->andWhere('root.isPublished = true');
});
$articles->countByQueryBuilder($queryBuilder);
```

`countByQueryBuilder()` ignore le tri et la pagination de la requête, et ne la modifie pas : vous pouvez l'exécuter ensuite.

## Supprimer par requête

```php
$articles->deleteByClosure(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->where('root.isPublished = false');
});
```

- **Une condition est obligatoire.** Sans `where`, la méthode lève une `\LogicException` et ne supprime rien. Pour vider la table, utilisez [`truncate()`](entity-manager.md#vider-la-table) ;
- aucun événement n'est émis, ni par Austral ni par Doctrine : les fichiers liés, par exemple, restent sur le disque ;
- l'alias est `root` par défaut. Le deuxième argument permet d'en donner un autre ;
- la méthode renvoie `true` même si rien n'a été supprimé.

Pour que les événements soient émis, sélectionnez les objets et passez-les à `deletes()`.

## Compléter toutes les requêtes d'une entité

Redéfinissez `queryBuilderExtends()` dans le repository, par exemple pour charger une relation et éviter une requête par ligne :

```php
public function queryBuilderExtends($name, AustralQueryBuilder $queryBuilder): AustralQueryBuilder
{
  if (\in_array($name, ['select-all', 'select-by-closure'], true))
  {
    $queryBuilder->leftJoin('root.category', 'category')->addSelect('category');
  }

  return $queryBuilder;
}
```

| `$name` | Méthode |
|---------|---------|
| `retrieve-by-key` | `retrieveById()`, `retrieveByKey()` |
| `retrieve-by-closure` | `retrieveByClosure()` |
| `select-all` | `selectAll()` |
| `select-by-closure` | `selectByClosure()` |
| `count-all` | `countAll()` |

La méthode n'est **pas** appelée par `createQueryBuilder()`, `selectByQueryBuilder()`, `paginatorBy…()`, `countByQueryBuilder()` et `deleteByClosure()`. Elle ne convient donc pas pour un filtre de sécurité. Un tri ajouté pour `select-all` est remplacé par celui de `selectAll()`.

## Conditions réutilisables

Une condition est un petit objet, appliqué par un listener. Elle évite de recopier un `where` et permet à un bundle d'ajuster la requête.

`src/ORM/PublishedCondition.php`

```php
<?php

declare(strict_types=1);

namespace App\ORM;

use Austral\EntityBundle\ORM\QueryCondition;

final class PublishedCondition extends QueryCondition
{
}
```

`src/EventListener/PublishedConditionListener.php`

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\ORM\PublishedCondition;
use Austral\EntityBundle\Event\QueryBuilderEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: QueryBuilderEvent::EVENT_CONDITION)]
final class PublishedConditionListener
{
  public function __invoke(QueryBuilderEvent $event): void
  {
    $condition = $event->getQueryCondition();
    if (!$condition instanceof PublishedCondition)
    {
      return;
    }
    $queryBuilder = $event->getQueryBuilder();
    $alias = $condition->getAlias() ?? 'root';
    $queryBuilder->{$condition->getConditionType()}("{$alias}.isPublished = :isPublished")
      ->setParameter('isPublished', true);
  }
}
```

Utilisation :

```php
$articles->selectByClosure(function (AustralQueryBuilder $queryBuilder): void {
  $queryBuilder->queryCondition(new PublishedCondition(QueryConditionInterface::AND_WHERE));
});
```

- Le premier argument vaut `where` par défaut, ce qui **remplace** les conditions déjà posées. Préférez `AND_WHERE`.
- Le second est l'alias, pour appliquer la condition à une entité jointe.
- Aucun listener n'est fourni par le bundle : sans le vôtre, la condition n'a pas d'effet.

## Langues d'un objet

`selectArrayLanguages($object)` renvoie les langues d'une entité traduite, sous la forme `[['language' => 'fr'], ['language' => 'en']]`. L'entité doit avoir une relation `translates` (voir entity-translate-bundle).
