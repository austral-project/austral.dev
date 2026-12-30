# activity-bundle

`austral/activity-bundle` tient le journal de l'administration : qui a fait quoi, quand, sur quel élément, avec les valeurs avant et après.

À ne pas confondre avec [log-bundle](../../log-bundle/fr/README.md), qui enregistre les **erreurs techniques** du site.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, ce qui est enregistré |
| [Consulter le journal](journal.md) | Tous | Administration, droits, purge |
| [Valeurs et données personnelles](donnees.md) | Tous | Avant et après, valeurs masquées, ce qu'il faut prévoir |
| [Enregistrer vos actions](enregistrer.md) | Développeurs | Ajouter une entrée depuis votre code |
| [Référence](reference.md) | Tous | Configuration, commande, services, table |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3, avec [entity-bundle](../../entity-bundle/fr/README.md)

## Installation

```bash
composer require austral/activity-bundle
```

Avec les recettes Austral, Symfony Flex déclare le bundle, crée la configuration et l'entité. Créez ensuite la table :

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

> **L'enregistrement commence tout de suite**, avec le nom des personnes. Lisez [Données personnelles](donnees.md#données-personnelles) avant de mettre en ligne.

<details>
<summary>Sans les recettes</summary>

Déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\ActivityBundle\AustralActivityBundle::class => ['all' => true],
];
```

Créez l'entité `src/Entity/Austral/ActivityBundle/Activity.php` :

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\ActivityBundle;

use Austral\ActivityBundle\Entity\Activity as BaseActivity;
use Austral\ActivityBundle\Repository\ActivityRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_activity')]
#[ORM\Index(name: 'austral_activity_created_at', columns: ['created_at'])]
#[ORM\Index(name: 'austral_activity_object', columns: ['object_class', 'object_id'])]
#[ORM\Index(name: 'austral_activity_user', columns: ['user_id'])]
#[ORM\Entity(repositoryClass: ActivityRepository::class)]
class Activity extends BaseActivity
{
}
```

Et coupez l'enregistrement pendant vos tests, comme le fait la recette :

```yaml
# config/packages/austral_activity.yaml
when@test:
    austral_activity:
        enabled: false
```

</details>

## Ce qui est enregistré

| Action | Quand |
|--------|-------|
| `create`, `update` | Un formulaire de l'administration est enregistré. `update` seulement si une valeur a changé |
| `delete` | Un élément est supprimé. Une entrée par élément pour une sélection ou une liste entière |
| `trash`, `restore`, `purge` | Avec [trash-bundle](../../trash-bundle/fr/README.md) : mis à la corbeille, restauré, supprimé définitivement |
| `duplicate` | Un élément est dupliqué : l'entrée parle de la copie |
| `change` | Une valeur est changée depuis la liste (interrupteur, statut) |
| `sort` | L'ordre d'une liste change : une seule entrée, avec les positions |
| `batch` | Une action en masse de votre application : une entrée par élément |
| `login`, `logout` | Connexion à l'administration (firewall `austral_admin`). Avec la double authentification, après le code |
| `clear` | Des entrées du journal sont supprimées dans l'administration : [une seule entrée](journal.md#supprimer-des-entrées), avec leur nombre et leur période |

Chaque entrée garde l'action, le module, l'élément, l'utilisateur, la source et la date. L'élément et l'utilisateur sont gardés **en texte** : l'entrée reste lisible quand ils sont supprimés.

Avec domain-bundle, un compte [limité à certains sites](../../domain-bundle/fr/administration.md#une-équipe-par-site) ne lit que les entrées de leurs contenus.

La source vaut « Administration » pour une page de l'administration, « Autre » pour le reste : serveur MCP, commande, votre code.

## Ce qui n'est pas enregistré

- **Votre propre code** : une commande ou un contrôleur doit [enregistrer lui-même](enregistrer.md) ses actions.
- **Les actions ajoutées à un module** avec `extendActions` : le bundle ne sait pas ce qu'elles font.
- **Le bouton « Créer la traduction »**. Les modifications enregistrées ensuite dans le formulaire le sont.
- **L'adresse IP.**
- Une action qui n'a pas été enregistrée en base : si le formulaire échoue, il n'y a pas d'entrée.

## Et si le journal tombe en panne ?

Il ne bloque jamais une action. L'entrée est perdue et l'erreur est écrite dans les logs.

> Le journal n'est pas une preuve : une personne qui a accès à la base peut le modifier, et un utilisateur qui en a le rôle peut [supprimer des entrées](journal.md#supprimer-des-entrées).

## À prévoir en production

| Commande | Quand | Effet |
|----------|-------|-------|
| `austral:activity:purge` | Chaque jour | [Supprime les entrées trop anciennes](journal.md#la-purge) |

Sans cette commande, les entrées sont gardées sans limite.

## Place dans Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  activity-bundle  ←  admin-bundle, trash-bundle (facultatifs)
```
