# Les éléments à rattacher

[Sommaire](README.md)

Quand un domaine est supprimé, ses entités restent en base mais n'appartiennent plus à aucun site. La page « Éléments à rattacher » (`/austral-admin/domain/unattached`) les liste et leur donne un nouveau domaine.

Une alerte apparaît sur le tableau de bord quand il y en a.

## Ce qui est listé

| Entité | Listée quand |
|--------|--------------|
| D'un seul domaine | Son domaine n'existe plus |
| D'un seul domaine, sans domaine | Il y a plusieurs sites |
| De plusieurs domaines | Un des domaines de sa liste n'existe plus |

Un domaine seulement désactivé existe toujours : ses entités ne sont pas listées.

## Rattacher

1. Cochez les éléments d'un type.
2. Choisissez un site, ou « Tous les domaines » si l'entité l'accepte.
3. Validez, puis confirmez.

Pour une entité de plusieurs domaines, choisissez aussi l'action : remplacer le domaine supprimé, ou le retirer. Le retrait est refusé s'il ne reste aucun domaine.

Si un seul élément est refusé, rien n'est enregistré et la raison est affichée.

| Limite | Valeur |
|--------|--------|
| Éléments affichés par type | 200 |
| Éléments rattachés à la fois | 500 |

## Qui peut le faire

Il faut les [rôles de la page](administration.md#les-rôles), et un droit sur les éléments eux-mêmes :

- pour voir un type, pouvoir lister un de ses modules ;
- pour le rattacher, pouvoir modifier un de ses modules.

Un type qui n'a pas de module n'est accessible qu'à `ROLE_ROOT`.

## Les entités en arbre

> Section destinée aux auteurs de bundles et de thèmes.

Le bundle ne connaît pas vos arbres. Deux événements permettent de déplacer une branche entière. website-bundle le fait déjà pour ses pages.

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Category;
use Austral\DomainBundle\Event\DomainReassignEvent;
use Austral\DomainBundle\Event\DomainUnattachedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class CategoryDomainListener
{
  #[AsEventListener(event: DomainUnattachedEvent::NAME)]
  public function onUnattached(DomainUnattachedEvent $event): void
  {
    $elements = $event->getAllElements();
    foreach ($elements as $element)
    {
      if ($element instanceof Category && \in_array($element->getParent(), $elements, true))
      {
        $event->remove($element);
      }
    }
  }

  #[AsEventListener(event: DomainReassignEvent::NAME)]
  public function onReassign(DomainReassignEvent $event): void
  {
    foreach ($event->getSelected() as $category)
    {
      if (!$category instanceof Category)
      {
        continue;
      }
      $parent = $category->getParent();
      if (null !== $parent && !$event->has($parent) && $parent->getDomainId() !== $event->getDomainId())
      {
        $event->refuse($category, 'category.other_domain', ['%name%' => (string) $category]);
        continue;
      }
      $this->addBranch($event, $category);
    }
  }

  private function addBranch(DomainReassignEvent $event, Category $category): void
  {
    foreach ($category->getChildren() as $child)
    {
      if ($event->isUnattached($child->getDomainId()) && !$event->has($child))
      {
        $event->add($child);
        $this->addBranch($event, $child);
      }
    }
  }
}
```

Ici, seules les racines sont listées, chaque racine emmène ses enfants, et une catégorie ne peut pas quitter le domaine de son parent.

### Les événements

| Nom | Constante | Rôle |
|-----|-----------|------|
| `austral.domain.unattached` | `DomainUnattachedEvent::NAME` | Retirer des éléments de la liste |
| `austral.domain.reassign` | `DomainReassignEvent::NAME` | Ajouter la branche, ou refuser |
| `austral.domain.reassign.apply` | `DomainReassignEvent::NAME_APPLY` | Agir après le changement de domaine, avant l'enregistrement |

| Méthode de `DomainReassignEvent` | Rôle |
|----------------------------------|------|
| `getSelected()` | Éléments cochés |
| `getObjects()`, `has($object)` | Tous les éléments à changer |
| `getDomainId()` | Domaine choisi, `null` pour un retrait |
| `getMode()` | `MODE_REPLACE` ou `MODE_REMOVE` |
| `isUnattached($domainId)` | Cette valeur n'appartient à aucun domaine |
| `add($object)` | Ajoute un élément |
| `refuse($object, $key, $parameters)` | Refuse tout, avec une raison traduite |
| `notify($key, $parameters)` | Message affiché après l'enregistrement |

- Les textes sont lus dans le domaine de traduction `austral`.
- Pendant `NAME`, ne modifiez aucun élément : un autre listener peut encore refuser.
- Pendant `NAME_APPLY`, `add()` et `refuse()` lèvent une `LogicException`. C'est le moment de renommer une clé déjà prise, par exemple.

## En PHP

Le service `Austral\DomainBundle\Services\DomainReassignment` fait le même travail, **sans vérifier les droits** :

```php
foreach ($this->reassignment->unattached() as $key => $group)
{
  // $key : type d'élément, $group['objects'] : éléments, $group['more'] : nombre non lus
}

$result = $this->reassignment->reassign('recipe', [$recipe->getId()], DomainReassignEvent::MODE_REPLACE, $site->getId());
$result->isRefused();
$result->getRefusals();
```

`targets($class)` donne les domaines possibles. Un autre domaine lève une `InvalidArgumentException`.
