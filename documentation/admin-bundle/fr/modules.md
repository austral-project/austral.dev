# Les modules

[Sommaire](README.md)

Un module est une entrée de l'administration : son adresse, son nom, sa classe et ses options. Il se déclare en YAML ou par un attribut.

## Trois sortes de modules

| Sorte | Ce qu'on donne | Ce qu'on obtient |
|-------|----------------|------------------|
| Entité | `class` et `entity_manager` | Liste, formulaire, actions |
| Page | `class` et `actions` | [Une page libre](pages-et-actions.md#une-page-propre-au-projet) |
| Conteneur | ni l'un ni l'autre, seulement `children` | Une page de tuiles vers ses enfants |

Un conteneur qui n'a qu'un enfant visible pour l'utilisateur redirige vers lui.

## En YAML

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        cooking:
            name:           Cuisine
            picto:          austral-picto/book
            navigation:     { position: 10 }
            children:
                recipes:
                    name:               Recettes
                    picto:              austral-picto/file-text
                    class:              App\Admin\RecipeAdmin
                    entity_manager:     App\EntityManager\RecipeEntityManager
                    entity:             App\Entity\Recipe
                    sortable:           true
                    downloadFormats:    [ csv, json ]
                    disabledActions:    [ duplicate ]
```

- `class` est la classe Admin, ou l'identifiant de son service.
- `entity_manager` est l'identifiant du service : sa classe, dans une application Symfony ordinaire.
- Les modules peuvent s'emboîter : jusqu'à quatre niveaux sous le premier.

La configuration est vérifiée quand le cache est construit. Une classe absente, un service inconnu ou une option mal écrite donne tout de suite une erreur claire. Toutes les options sont dans la [référence](reference.md#options-dun-module).

## Par un attribut

Pour vos propres modules, vous pouvez tout écrire sur la classe Admin :

```php
use App\Entity\Category;
use App\EntityManager\CategoryEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Attribute\AsAdminModule;

#[AsAdminModule(
  parent: 'cooking',
  name: 'Catégories',
  entityManager: CategoryEntityManager::class,
  entity: Category::class,
  picto: 'austral-picto/tag',
)]
final class CategoryAdmin extends Admin
{
  // ...
}
```

- Sans `key`, le nom de la classe est utilisé : `CategoryAdmin` donne `category`, `ProductCategoryAdmin` donne `product-category`.
- `parent` contient les clés des parents, séparées par `/`. Le parent doit exister, en YAML ou par un autre attribut.
- Les options ont les mêmes noms qu'en YAML, sauf `entityManager` et `securityKey`. `children` n'existe qu'en YAML : un enfant donne son `parent`.
- L'attribut peut être répété : une classe pour plusieurs modules.
- La classe doit être un service, ce qui est automatique dans `src/`.

Quand un module est décrit aux deux endroits, **le YAML l'emporte**.

## Clé, adresse, nom et traduction

| Élément | D'où il vient | Exemple |
|---------|---------------|---------|
| Clé | La clé YAML | `recipes` |
| Chemin | Les segments des parents, puis le sien | `cooking/recipes` |
| Adresse | Le chemin, après celui de l'administration | `/austral-admin/cooking/recipes` |
| Texte affiché | `pages.names.<chemin en camelCase>` | `pages.names.cookingRecipes.plural` |
| `name` | L'option | Sert au nom des rôles, **pas** à l'affichage |

`route` change le segment de l'adresse, et donc le chemin, la traduction et les rôles :

```yaml
recipes:
    route: recettes     # /austral-admin/cooking/recettes, pages.names.cookingRecettes
```

```yaml
# translations/austral.fr.yaml
pages:
  names:
    cooking: { singular: Cuisine, plural: Cuisine }
    cookingRecipes: { singular: Recette, plural: Recettes }
```

Le pluriel sert au menu et à la liste, le singulier à la page de création.

> Si le menu affiche `pages.names.cookingRecipes.plural`, c'est que cette traduction manque.

> Au premier niveau, un module ne peut pas avoir l'adresse `login`, `logout`, `me`, `passkeys`, `password` ni `two-factor` : ce sont des pages de l'administration. Le cache ne se construit pas. Donnez-lui une autre `route`.

## La classe de l'entité

Donnez toujours `entity` quand l'entity manager est une classe de votre projet. Le bundle ne peut pas la deviner quand il construit les modules. Sans elle :

- un `EntityField` d'un autre formulaire n'a pas les boutons [créer et modifier](classe-admin.md#créer-une-entité-liée-sans-quitter-la-page) ;
- les [variantes](liste.md#variantes) choisies d'après la classe ne trouvent pas le module.

## Retirer des actions

```yaml
disabledActions: [ create, duplicate, delete ]
```

| Action | Effet |
|--------|-------|
| `create`, `edit`, `duplicate`, `delete` | Actives par défaut |
| `toggle` | Changer une valeur depuis la liste, active par défaut |
| `sort`, `export`, `truncate` | Existent seulement si `sortable`, `downloadFormats` ou `truncate` sont réglés |
| Une action ajoutée | Par son nom |

Une action désactivée n'a plus ni bouton ni adresse, même pour un utilisateur root. Pour fermer la liste elle-même, désactivez le module.

## Modifier un module d'un bundle

Les bundles déclarent leurs modules avant votre configuration. Reprenez leurs clés pour changer une option :

```yaml
austral_admin:
    modules:
        austral_admin_configuration_status: { enabled: false }
        security:
            navigation: { position: 500 }
            children:
                user: { enabled: false }
```

`enabled: false` retire aussi les enfants. Utilisez bien la **clé** du module, pas son adresse : le module `security/users` a pour clé `user`. Une clé inconnue crée un nouveau module, sans prévenir.

Pour voir les clés et le résultat final :

```bash
php bin/console debug:config austral_admin modules
php bin/console debug:router | grep austral_admin.module
```

`debug:config` ne montre pas les modules déclarés par attribut ; `debug:router` les montre tous.
