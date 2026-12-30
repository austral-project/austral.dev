# Utiliser la corbeille

[Sommaire](README.md)

## Dans l'administration

Avec admin-bundle, le module **Corbeille** est ajouté au menu :

- la liste des éléments supprimés, le dernier en premier : élément, module, supprimé par, supprimé le ;
- les filtres par module et par date, la recherche par nom d'élément et d'utilisateur ;
- restaurer un élément ou le supprimer définitivement, un par un ou pour une sélection ;
- vider la corbeille.

Un élément qui a suivi un autre n'est pas dans la liste : il est restauré ou supprimé avec lui.

La page de configuration de l'administration vérifie aussi que la corbeille est active, que sa table existe et que les chemins de modules sont connus.

## Les droits

| Action | Rôle |
|--------|------|
| Liste | `ROLE_TRASH` |
| Restaurer | `ROLE_TRASH_RESTORE` |
| Supprimer définitivement | `ROLE_TRASH_DELETE` |
| Vider la corbeille | `ROLE_TRASH_TRUNCATE` |

`php bin/console austral:admin:roles` crée ces rôles.

Ils ne suffisent pas : un utilisateur ne voit que les éléments des modules qu'il peut lister **et** où il peut supprimer. Les restrictions du module (`configureQuery()`) et les [droits par objet](../../admin-bundle/fr/droits.md#les-droits-par-objet) s'appliquent aussi. « Vider la corbeille » ne supprime que ce qu'il voit.

Un élément sans module, ou d'un module qui n'existe plus, n'est visible que par un utilisateur root.

## Choisir les modules

Par défaut, tous les modules dont l'entité implémente `TrashableInterface` ont une corbeille. Pour en choisir :

```yaml
# config/packages/austral_trash.yaml
austral_trash:
    modules:
        include: [website/pages]    # seulement ceux-ci
        exclude: [blog/tags]        # jamais ceux-ci
```

Ce sont les chemins des modules, et leurs enfants sont compris. Dans un module écarté, la suppression est définitive.

## La purge

```bash
php bin/console austral:trash:purge
```

Supprime définitivement les éléments à la corbeille depuis plus de 30 jours, les plus anciens d'abord.

| Option | Effet |
|--------|-------|
| `--dry-run` | Compte sans supprimer |
| `--days=7` | Autre durée, 1 jour au minimum |

```yaml
austral_trash:
    purge:
        after_days: 30    # 0 : pas de purge
```

Exemple de tâche cron, chaque nuit :

```
0 3 * * * cd /var/www/site && php bin/console austral:trash:purge
```

Un élément qui ne peut pas être supprimé reste à la corbeille et il est affiché. Les autres sont supprimés, et la commande se termine en erreur (code 1).

## Désactiver la corbeille

```yaml
austral_trash:
    enabled: false
```

Les suppressions redeviennent définitives. Les éléments déjà à la corbeille **restent cachés** : restaurez-les ou supprimez-les depuis le module Corbeille, qui fonctionne encore. La page de configuration affiche un avertissement s'il en reste.

Pour retirer seulement le module du menu :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        trash: { enabled: false }
```

## Retirer le bundle

> **Videz la corbeille avant de retirer le bundle.** Sans son filtre, tous les éléments de la corbeille redeviennent visibles sur le site.
