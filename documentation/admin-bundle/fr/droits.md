# Les droits

[Sommaire](README.md)

## Trois types d'utilisateurs

| Type | Accès |
|------|-------|
| Root | Tout, sans rôle à donner |
| Administrateur | L'administration, puis seulement ce que ses rôles permettent |
| Utilisateur | Pas d'accès à l'administration |

Un administrateur reçoit ses rôles par ses groupes, ou directement. La gestion se fait dans le menu **Sécurité**, fourni par security-bundle : voir [Dans l'administration](../../security-bundle/fr/administration.md).

## Un rôle par action

Le rôle est `ROLE_`, le chemin du module, puis l'action :

| Action | Rôle du module `cooking/recipes` |
|--------|----------------------------------|
| Ouvrir le module, voir la liste | `ROLE_COOKING_RECIPES` |
| Créer | `ROLE_COOKING_RECIPES_CREATE` |
| Modifier, trier, créer une traduction, [modifier depuis le site](modifier-depuis-le-site.md) | `ROLE_COOKING_RECIPES_EDIT` |
| Dupliquer | `ROLE_COOKING_RECIPES_DUPLICATE` |
| Supprimer | `ROLE_COOKING_RECIPES_DELETE` |
| Tout supprimer | `ROLE_COOKING_RECIPES_TRUNCATE` |
| Changer une valeur depuis la liste | `ROLE_COOKING_RECIPES_CHANGE` |
| Exporter | `ROLE_COOKING_RECIPES_DOWNLOAD` |
| Action ajoutée `archive` | `ROLE_COOKING_RECIPES_ARCHIVE` |

- Une action demande **aussi** le rôle du module : `_EDIT` seul ne suffit pas.
- Un conteneur s'ouvre dès que l'un de ses enfants est permis. Il n'a pas besoin de son propre rôle.
- Le tableau de bord et « Mon compte » sont ouverts à tous les administrateurs.

> Le rôle vient de l'adresse. Changer `route` ou déplacer un module change ses rôles, et les groupes perdent leur accès. Fixez alors la base du rôle :

```yaml
recipes:
    route: recettes
    security_key: cooking/recipes     # ROLE_COOKING_RECIPES…
```

## Créer les rôles en base

```bash
php bin/console austral:admin:roles --dry-run   # montre les rôles manquants
php bin/console austral:admin:roles             # les crée
```

Lancez-la après l'ajout d'un module, ou pendant le déploiement. Elle ne supprime rien. Le formulaire d'un groupe crée aussi un rôle absent au moment où vous le donnez.

Le nom d'un rôle est fait avec l'option `name` des modules : « Cuisine / Recettes - edit ». Deux rôles ne peuvent pas avoir le même nom : la commande s'arrête alors sans rien écrire. Changez l'un des `name`.

Dans le formulaire d'un groupe, chaque droit est un interrupteur, rangé par module. Son texte est `roles.<action>`, à traduire pour vos propres actions. Un administrateur ne peut donner que les droits qu'il a lui-même.

## Ajouter un rôle qui n'est pas une action

Votre code vérifie un droit à lui, par exemple l'accès à un espace du site ? Déclarez son rôle dans un module, avec un nom :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        cooking:
            roles:
                ROLE_COOKING_CLUB: club-access
```

```yaml
# translations/austral.fr.yaml
roles:
  club-access: Ouvrir l'espace du club
```

La commande le crée avec les autres (« Cuisine - club-access »), et le formulaire d'un groupe l'affiche avec les droits du module. Avec l'attribut, écrivez `roles: ['ROLE_COOKING_CLUB' => 'club-access']`.

- `ROLE_COOKING_CLUB: false` retire un rôle déclaré par un bundle. Un module désactivé n'en déclare aucun.
- Un rôle commence par `ROLE_`, suivi de majuscules, de chiffres et de `_`. `ROLE_ROOT`, `ROLE_ADMIN_ACCESS` et `ROLE_USER_ACCESS` sont refusés : ils viennent du type d'utilisateur.

## Vérifier un droit

Dans un événement de l'administration :

```php
if ($event->getModule()->isGranted('delete'))
{
  // ...
}
```

Donnez l'entité en deuxième argument quand vous la connaissez, `isGranted('delete', $recipe)` : les [droits par objet](#les-droits-par-objet) sont alors vérifiés aussi.

Sans argument, `isGranted()` teste l'ouverture du module. La réponse est `false` pour une action désactivée, même en root.

Dans un service, avec le chemin du module :

```php
$this->modules->create('cooking/recipes')->isGranted('edit');   // Austral\AdminBundle\Module\ModuleFactory
```

Partout ailleurs, le rôle suffit : `is_granted('ROLE_COOKING_RECIPES_EDIT')`. Voir [Vérifier les droits](../../security-bundle/fr/droits.md).

## Limiter les entités visibles

Pour limiter une équipe à un site ou à une langue, rien n'est à coder : réglez son [groupe](../../security-bundle/fr/administration.md#une-équipe-par-site-ou-par-langue).

Les rôles portent sur tout un module. Pour ne montrer que certaines entités, ajoutez la condition dans [`configureQuery()`](classe-admin.md#la-requête). Elle vaut pour la liste, l'édition, la suppression, l'export et vos actions : une entité interdite répond 404, même si quelqu'un devine son adresse.

## Les droits par objet

Un rôle ouvre tout un module. Avec les droits par objet, un utilisateur ne travaille que sur certains éléments, par exemple ses propres recettes. L'option est désactivée par défaut :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        recipes:
            objectRights: true
```

Avec l'attribut : `#[AsAdminModule(…, objectRights: true)]`.

La règle est fournie par [security-bundle](../../security-bundle/fr/administration.md#droits-par-objet) : chaque élément a un **propriétaire** et des **groupes**. Vous pouvez aussi [écrire la vôtre](#écrire-votre-règle). Sans aucune règle, le cache ne se construit pas.

- Les rôles du module restent nécessaires : une règle ne fait que retirer des droits.
- Le module gagne le rôle `_ALL_OBJECTS` (`ROLE_RECIPES_ALL_OBJECTS`), « Accéder à tous les éléments » dans le formulaire d'un groupe. Celui qui l'a n'est pas limité. Un utilisateur root l'a toujours.
- Un élément interdit n'existe pas pour l'utilisateur : absent de la liste et de l'export, 404 sur son formulaire.
- Un élément visible dont l'action est refusée n'a pas le bouton, et l'action répond 403.
- Avec [mcp-bundle](../../mcp-bundle/fr/README.md), l'IA d'un utilisateur a les mêmes limites que lui.

> **Les éléments existants n'ont pas de propriétaire.** Dès l'activation, seuls les utilisateurs root et ceux qui ont `_ALL_OBJECTS` les voient. Donnez ce rôle avant.

### Partager ses éléments

`objectRightsSharing: true`, avec `objectRights: true`, laisse le propriétaire d'un élément l'ouvrir à ses propres groupes. Sans cette option, seuls ceux qui ont `_ALL_OBJECTS` donnent un élément à un groupe. Le cache ne se construit pas si `objectRights` manque.

Avec l'attribut : `#[AsAdminModule(…, objectRights: true, objectRightsSharing: true)]`. Les groupes proposés se choisissent dans [security-bundle](../../security-bundle/fr/administration.md#choisir-les-groupes-proposés).

### Pour tous les modules

`austral_admin.object_rights: true` active l'option **partout**, y compris sur les utilisateurs, les rôles, les modèles d'emails et les domaines. Écartez ce qui ne doit pas l'être :

```yaml
austral_admin:
    object_rights: true
    modules:
        security:
            children:
                admin-user: { objectRights: false }
                user:       { objectRights: false }
                group:      { objectRights: false }
                role:       { objectRights: false }
```

« Mon compte » n'est pas concerné.

### Écrire votre règle

```php
<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Recipe;
use Austral\AdminBundle\Module\Module;
use Austral\AdminBundle\Security\ObjectRightRuleInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;

final class AuthorRule implements ObjectRightRuleInterface
{
  public function __construct(private readonly Security $security)
  {
  }

  public function restrict(Module $module, QueryBuilder $queryBuilder, string $rootAlias, string $context): void
  {
    if (Recipe::class !== $module->getEntityClass())
    {
      return;
    }
    $queryBuilder
      ->andWhere("{$rootAlias}.author = :author_rule")
      ->setParameter('author_rule', $this->security->getUser()?->getUserIdentifier());
  }

  public function isGranted(Module $module, string $action, object $object): bool
  {
    return !$object instanceof Recipe || $object->getAuthor() === $this->security->getUser()?->getUserIdentifier();
  }
}
```

- La classe est reconnue toute seule comme service.
- Ici, `author` contient l'**id** du compte : c'est ce que renvoie [`getUserIdentifier()`](../../security-bundle/fr/utilisateurs.md#lidentifiant-technique).
- `restrict()` limite les requêtes, avec `andWhere()` seulement. `isGranted()` répond pour un élément et une action. Les deux doivent dire la même chose.
- **Chaque règle est un veto** : il faut l'accord de toutes. Elles sont appelées pour tous les modules qui ont l'option : sortez tout de suite pour une entité qui ne vous concerne pas.
- Si vous n'utilisez pas les propriétaires et les groupes, supprimez l'entité `ObjectRight` du projet. Sinon les deux règles s'ajoutent.

### Ce qui n'est pas limité

- Les choix d'un `EntityField` ou d'un `EntityFilter`, les chiffres du tableau de bord et vos propres requêtes. Ils peuvent montrer le **nom** d'un élément interdit : utilisez leur option `query_builder`.
- Dans une liste avec des sous-éléments, un enfant dont le parent est caché n'est pas affiché, même si l'utilisateur y a droit.
- Le tri à la main est refusé sans `_ALL_OBJECTS`, car il change la position de tous les éléments.

## Limiter une action selon l'entité

Votre règle ne concerne qu'une action ? Pour une suppression, refusez-la avec un message :

```php
use Austral\AdminBundle\Event\DeleteAdminEvent;

public function getEvents(): array
{
  return [AdminEvents::DELETE => 'refusePublished'];
}

protected function refusePublished(DeleteAdminEvent $event): void
{
  $recipe = $event->getObject();
  if ($recipe instanceof Recipe && $recipe->getIsPublished())
  {
    $event->refuse('recipes.refused.published');    // clé de traduction, domaine austral
  }
}
```

Dans une suppression de plusieurs éléments, les autres sont supprimés et les refus sont comptés.

Pour une autre action, cachez son bouton et contrôlez à nouveau au moment où elle s'exécute.

> Cacher un bouton ou un lien du menu n'est jamais une protection. Seuls comptent le rôle, `configureQuery()`, les droits par objet et le contrôle au moment de l'action.
