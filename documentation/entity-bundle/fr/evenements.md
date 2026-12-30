# Les événements

[Sommaire](README.md)

L'[entity manager](entity-manager.md) émet un événement à chaque étape. Tous sont des `Austral\EntityBundle\Event\EntityManagerEvent`.

| Constante | Nom | Moment |
|-----------|-----|--------|
| `EVENT_CREATE` | `austral.entity_manager.create` | `create()` : l'objet vient d'être instancié |
| `EVENT_UPDATE` | `austral.entity_manager.update` | `update()` : avant que l'objet soit confié à Doctrine |
| `EVENT_DUPLICATE` | `austral.entity_manager.duplicate` | `duplicate()` : la copie est prête, pas enregistrée |
| `EVENT_DELETE` | `austral.entity_manager.delete` | `delete()` : avant la suppression |
| `EVENT_PUSH_BEFORE` | `austral.entity_manager.push.before` | Juste avant l'enregistrement en base |
| `EVENT_PUSH_AFTER` | `austral.entity_manager.push.after` | Juste après |

## Ordre des événements

| Votre code | Événements émis |
|------------|-----------------|
| `create()` puis `update()` | `create`, `update`, `push.before`, `push.after` |
| `update()` d'un objet existant | `update` |
| `update($object, true, true)` | `update`, `push.before`, `push.after` |
| `duplicate()` puis `update()` | `duplicate`, `update`, `push.before`, `push.after` |
| `delete()` ou `deletes()` | `delete`, `push.before`, `push.after` |

Les événements `push` gardent le nom de l'opération d'origine : après un `create()` puis un `update()`, `getName()` vaut `create`. C'est ce qui permet de distinguer une création d'une suppression.

## Écrire un listener

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Article;
use Austral\EntityBundle\Event\EntityManagerEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class ArticlePublishedListener implements EventSubscriberInterface
{
  public function __construct(private readonly LoggerInterface $logger)
  {
  }

  public static function getSubscribedEvents(): array
  {
    return [
      EntityManagerEvent::EVENT_UPDATE => 'fillKeyname',
      EntityManagerEvent::EVENT_DUPLICATE => 'unpublish',
      EntityManagerEvent::EVENT_PUSH_AFTER => 'log',
    ];
  }

  public function fillKeyname(EntityManagerEvent $event): void
  {
    $article = $event->getObject();
    if ($article instanceof Article && !$article->getKeyname())
    {
      $article->setKeyname($article->keynameGenerator((string) $article->getTitle()));
    }
  }

  public function unpublish(EntityManagerEvent $event): void
  {
    $article = $event->getObject();
    if ($article instanceof Article)
    {
      $article->setIsPublished(false);
    }
  }

  public function log(EntityManagerEvent $event): void
  {
    if ($event->getObject() instanceof Article)
    {
      $this->logger->info('Article saved', ['action' => $event->getName(), 'id' => $event->getObject()->getId()]);
    }
  }
}
```

Un événement est émis pour **toutes** les entités : vérifiez toujours la classe de l'objet.

### Quel événement choisir

- **Compléter ou corriger une valeur avant l'enregistrement** : `update`. Il couvre les créations et les modifications.
- **Agir une fois la donnée en base** (envoi d'un message, fichier, cache) : `push.after`, en gardant en tête qu'une simple modification ne l'émet pas par défaut.

N'appelez pas `update()` sur le même objet dans un listener de `update` : il se rappellerait sans fin. Modifiez simplement l'objet, il sera enregistré.

## Contenu de l'événement

| Méthode | Contenu |
|---------|---------|
| `getObject()` | L'objet concerné (la copie, pour `duplicate`) |
| `getSourceObject()` | L'objet d'origine, pour une copie uniquement |
| `getName()` | `create`, `update`, `duplicate` ou `delete` |
| `getEntityManager()` | L'entity manager qui a émis l'événement |
| `getHydrateValues()` | Les valeurs données à `create()` |
| `getDateNow()` | La date de l'opération |

## Adapter une copie

```php
public function duplicate(EntityManagerEvent $event): void
{
  $copy = $event->getObject();
  $source = $event->getSourceObject();
  if ($copy instanceof Article && $source instanceof Article)
  {
    $copy->setTitle($source->getTitle().' (copie)');
  }
}
```

Le bundle régénère l'identifiant et les champs uniques avec une priorité de 1024. Un listener à la priorité par défaut (0) reçoit donc une copie qui a déjà son nouvel identifiant.

## Ce qui n'émet pas d'événement

- `deleteByClosure()` et `truncate()` ;
- un `persist()` ou un `flush()` sur l'entity manager de Doctrine ;
- les requêtes DQL et SQL.

Pour réagir à **tout** enregistrement, même hors d'Austral, utilisez les événements de Doctrine.

## Autres événements

| Événement | Classe | Usage |
|-----------|--------|-------|
| `austral.event.entity.initialise.mapping` | `EntityMappingEvent` | [Compléter le mapping](attributs-et-mapping.md#2-le-mapping-du-champ) |
| `austral.event.entity.query_builder.condition` | `QueryBuilderEvent` | [Appliquer une condition](repository.md#conditions-réutilisables) |
| `austral.entity_manager.mapping_association` | `EntityManagerMappingEvent` | Modifier la liste des relations renvoyée par `getFieldsMappingWithAssociation()` |
