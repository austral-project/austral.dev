# Référence

[Sommaire](README.md)

## Configuration

Valeurs par défaut :

```yaml
# config/packages/austral_trash.yaml
austral_trash:
    enabled: true
    modules:
        include: []
        exclude: []
    purge:
        after_days: 30
    entities:
        item: App\Entity\Austral\TrashBundle\TrashItem
```

| Clé | Rôle |
|-----|------|
| `enabled` | `false` : les suppressions de l'administration redeviennent définitives. [Ce qui reste caché](corbeille.md#désactiver-la-corbeille) |
| `modules.include` | Seulement ces modules et leurs enfants. Vide : tous ceux dont l'entité implémente `TrashableInterface` |
| `modules.exclude` | Jamais ces modules, ni leurs enfants |
| `purge.after_days` | Jours à la corbeille avant la suppression définitive. `0` : pas de purge |
| `entities.item` | Votre classe, si elle est ailleurs |

## Commande

| Commande | Options | Code de retour |
|----------|---------|----------------|
| `austral:trash:purge` | `--days`, `--dry-run` | `1` si un élément n'a pas pu être supprimé |

## Services

| Alias public | Classe (`Austral\TrashBundle\…`) | Rôle |
|--------------|----------------------------------|------|
| `austral.trash.manager` | `Trash\TrashManager` | [Mettre à la corbeille, restaurer, supprimer](dans-le-code.md) |
| `austral.trash.deletion_guard` | `Trash\DeletionGuard` | [Vérifier avant une vraie suppression](dans-le-code.md#supprimer-vraiment) |
| `austral.trash.purger` | `Purge\TrashPurger` | `count($jours)` et `purge($jours)`, qui retourne un `TrashPurgeResult` (`purged`, `failures`) |
| `austral.entity_manager.trash_item` | `EntityManager\TrashItemEntityManager` | Lire les lignes de la corbeille |

Les classes s'injectent aussi dans un constructeur.

## Événements

Cinq événements, avec un `TrashEvent` : voir [Garder vos propres données](dans-le-code.md#garder-vos-propres-données).

## Table

| Entité | Table | Contenu |
|--------|-------|---------|
| `TrashItem` | `austral_trash_item` | Une ligne par élément à la corbeille : classe et identifiant de l'objet, module, nom, date, utilisateur, liens à rendre, données des événements |

Vous pouvez ajouter des colonnes à votre entité. Ne renommez ni la table ni ses colonnes : le filtre les lit par leur nom.

L'utilisateur est gardé en texte (identifiant et nom) : la ligne reste lisible s'il est supprimé.

## Filtre Doctrine

Le filtre `austral_trash` est ajouté à l'entity manager par défaut et toujours actif.

> Ne le désactivez pas dans votre code : les éléments de la corbeille redeviendraient visibles. Pour lire l'objet d'une ligne, utilisez `getObject()` de `TrashManager`.

## Un élément supprimé ne va pas à la corbeille ?

1. Son entité implémente-t-elle `TrashableInterface` ?
2. Son identifiant est-il un texte, un GUID ou un entier ? Un identifiant binaire ou composé n'est pas pris en charge.
3. Est-elle dans l'entity manager par défaut ?
4. Son module est-il écarté par `modules`, ou `enabled` vaut-il `false` ?
5. La suppression vient-elle de votre code ? `remove()` est toujours définitif.
