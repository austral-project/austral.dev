# Unattached elements

[Contents](README.md)

When a domain is deleted, its entities stay in the database but no longer belong to any site. The page "Unattached elements" (`/austral-admin/domain/unattached`) lists them and gives them a new domain.

An alert appears on the dashboard when there are some.

## What is listed

| Entity | Listed when |
|--------|--------------|
| Of a single domain | Its domain no longer exists |
| Of a single domain, without a domain | There are several sites |
| Of several domains | One of the domains of its list no longer exists |

A domain that is only disabled still exists: its entities are not listed.

## Attach

1. Tick the elements of a type.
2. Choose a site, or "All the domains" if the entity accepts it.
3. Submit, then confirm.

For an entity of several domains, also choose the action: replace the deleted domain, or remove it. The removal is refused if no domain remains.

If a single element is refused, nothing is saved and the reason is shown.

| Limit | Value |
|--------|--------|
| Elements shown per type | 200 |
| Elements attached at once | 500 |

## Who can do it

You need the [roles of the page](administration.md#the-roles), and a right on the elements themselves:

- to see a type, be able to list one of its modules;
- to attach it, be able to edit one of its modules.

A type that has no module is only accessible to `ROLE_ROOT`.

## The tree entities

> Section for the authors of bundles and themes.

The bundle does not know your trees. Two events let you move a whole branch. website-bundle already does it for its pages.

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

Here, only the roots are listed, each root takes its children with it, and a category cannot leave the domain of its parent.

### The events

| Name | Constant | Role |
|-----|-----------|------|
| `austral.domain.unattached` | `DomainUnattachedEvent::NAME` | Remove elements from the list |
| `austral.domain.reassign` | `DomainReassignEvent::NAME` | Add the branch, or refuse |
| `austral.domain.reassign.apply` | `DomainReassignEvent::NAME_APPLY` | Act after the change of domain, before saving |

| Method of `DomainReassignEvent` | Role |
|----------------------------------|------|
| `getSelected()` | Elements ticked |
| `getObjects()`, `has($object)` | All the elements to change |
| `getDomainId()` | Domain chosen, `null` for a removal |
| `getMode()` | `MODE_REPLACE` or `MODE_REMOVE` |
| `isUnattached($domainId)` | This value belongs to no domain |
| `add($object)` | Adds an element |
| `refuse($object, $key, $parameters)` | Refuses everything, with a translated reason |
| `notify($key, $parameters)` | Message shown after saving |

- The texts are read in the translation domain `austral`.
- During `NAME`, do not change any element: another listener can still refuse.
- During `NAME_APPLY`, `add()` and `refuse()` throw a `LogicException`. It is the time to rename a key already taken, for example.

## In PHP

The service `Austral\DomainBundle\Services\DomainReassignment` does the same work, **without checking the rights**:

```php
foreach ($this->reassignment->unattached() as $key => $group)
{
  // $key: type of element, $group['objects']: elements, $group['more']: number not read
}

$result = $this->reassignment->reassign('recipe', [$recipe->getId()], DomainReassignEvent::MODE_REPLACE, $site->getId());
$result->isRefused();
$result->getRefusals();
```

`targets($class)` gives the possible domains. Another domain throws an `InvalidArgumentException`.
