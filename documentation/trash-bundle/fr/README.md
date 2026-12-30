# trash-bundle

`austral/trash-bundle` ajoute une corbeille : un élément supprimé disparaît du site et de l'administration, puis il est restauré avec ses liens, ou supprimé définitivement.

L'administration montre qui a supprimé quoi, et quand.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, choisir les entités |
| [Utiliser la corbeille](corbeille.md) | Tous | Administration, droits, purge, désactiver, retirer le bundle |
| [Objets liés](objets-lies.md) | Développeurs | Ce qui suit l'élément, ce qui bloque la suppression, limites |
| [Dans votre code](dans-le-code.md) | Développeurs | Mettre à la corbeille, restaurer, événements |
| [Référence](reference.md) | Tous | Configuration, commande, services, table |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3, avec [entity-bundle](../../entity-bundle/fr/README.md)

## Installation

```bash
composer require austral/trash-bundle
```

Avec les recettes Austral, Symfony Flex déclare le bundle, crée la configuration et l'entité. Créez ensuite la table :

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

> **En production, lancez la migration avant de mettre le nouveau code en ligne.** Chaque requête sur une entité qui a une corbeille lit la table `austral_trash_item`, sur le site aussi. Sans cette table, ces requêtes échouent.

Il n'y a pas de filtre Doctrine à déclarer : le bundle ajoute le sien.

<details>
<summary>Sans les recettes</summary>

Déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\TrashBundle\AustralTrashBundle::class => ['all' => true],
];
```

Puis créez l'entité `src/Entity/Austral/TrashBundle/TrashItem.php` :

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\TrashBundle;

use Austral\TrashBundle\Entity\TrashItem as BaseTrashItem;
use Austral\TrashBundle\Repository\TrashItemRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: BaseTrashItem::TABLE)]
#[ORM\UniqueConstraint(name: 'austral_trash_item_object', columns: ['object_class', 'object_id'])]
#[ORM\Index(name: 'austral_trash_item_deleted_at', columns: ['deleted_at'])]
#[ORM\Entity(repositoryClass: TrashItemRepository::class)]
class TrashItem extends BaseTrashItem
{
}
```

</details>

## Choisir les entités

Rien ne va à la corbeille tant qu'une entité n'implémente pas `TrashableInterface`. Cette interface n'a aucune méthode et n'ajoute aucune colonne :

```php
use Austral\Contracts\Trash\TrashableInterface;

class Recipe extends Entity implements TrashableInterface
{
  // ...
}
```

Ajoutez-la aussi aux entités supprimées avec celle-ci, par exemple les étapes d'une recette : voir [Objets liés](objets-lies.md).

L'entité doit être dans l'entity manager par défaut et avoir un seul identifiant : texte, GUID ou entier.

> Une entité avec un identifiant composé ou binaire (type `uuid` de Symfony) ne va jamais à la corbeille : elle est vraiment supprimée, sans avertissement.

C'est tout. Dans l'administration, la confirmation annonce maintenant que l'élément va à la corbeille, et pour combien de jours.

## Ce qui se passe à la suppression

L'élément **ne change pas** dans sa table. Une ligne est ajoutée à la corbeille : l'élément, son nom, son module, la date et l'utilisateur. Un filtre Doctrine le cache ensuite de toutes les requêtes : DQL, `find()`, collections et jointures.

| Suppression | Résultat |
|-------------|----------|
| Supprimer, tout supprimer, suppression en masse dans l'administration | Corbeille |
| `$entityManager->remove()` dans votre code | **Définitive** : utilisez [`TrashManager`](dans-le-code.md) |
| Requête SQL écrite à la main | Définitive |

## À prévoir en production

| Commande | Quand | Effet |
|----------|-------|-------|
| `austral:trash:purge` | Chaque jour | [Supprime définitivement les éléments trop anciens](corbeille.md#la-purge) |

Sans cette commande, rien n'est supprimé automatiquement.

## Avec les autres bundles Austral

Rien à configurer : chaque lien s'active quand le bundle est installé.

| Bundle | Effet |
|--------|-------|
| [admin-bundle](../../admin-bundle/fr/README.md) | Les suppressions vont à la corbeille, le module Corbeille est ajouté |
| [seo-bundle](../../seo-bundle/fr/README.md) | Les URL publiées de l'élément sont dépubliées, puis republiées à la restauration, sauf celles dont l'état a changé entre-temps |
| [cache-bundle](../../cache-bundle/fr/README.md) | Les rendus et résultats en cache de l'élément sont effacés |
| [elastic-search-bundle](../../elastic-search-bundle/fr/README.md) | L'élément quitte l'index de recherche, puis y revient à la restauration |
| [activity-bundle](../../activity-bundle/fr/README.md) | Mises à la corbeille, restaurations et suppressions définitives sont notées dans le journal |

## Place dans Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  trash-bundle  ←  admin-bundle (facultatif)
```
