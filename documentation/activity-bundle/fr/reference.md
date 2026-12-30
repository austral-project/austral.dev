# Référence

[Sommaire](README.md)

## Configuration

Valeurs par défaut :

```yaml
# config/packages/austral_activity.yaml
austral_activity:
    enabled: true
    actions: [create, update, delete, trash, restore, purge, duplicate, change, sort, batch, login, logout, clear]
    changes:
        enabled: true
        ignored_fields: []
        max_length: 500
    modules:
        exclude: []
    purge:
        after_days: 365
    entities:
        activity: App\Entity\Austral\ActivityBundle\Activity
```

| Clé | Rôle |
|-----|------|
| `enabled` | `false` : rien n'est enregistré, les entrées déjà là restent lisibles. La recette le met à `false` pour les tests |
| `actions` | Actions enregistrées, une au moins. `clear` l'est toujours |
| `changes.enabled` | `false` : les actions, sans les valeurs avant et après |
| `changes.ignored_fields` | Mots de plus à [masquer](donnees.md#les-valeurs-masquées) dans les noms de champs |
| `changes.max_length` | Caractères gardés par valeur, de 50 à 10000 |
| `modules.exclude` | Modules à ne pas enregistrer, leurs enfants compris. Sans effet sur `clear` |
| `purge.after_days` | Durée de conservation en jours. `0` : pas de purge |
| `entities.activity` | Votre classe, si elle est ailleurs |

## Commande

| Commande | Options |
|----------|---------|
| `austral:activity:purge` | `--days`, `--dry-run` |

## Services

| Alias public | Classe (`Austral\ActivityBundle\…`) | Rôle |
|--------------|-------------------------------------|------|
| `austral.activity.recorder` | `Record\ActivityRecorder` | [Ajouter une entrée](enregistrer.md) |
| `austral.activity.purger` | `Purge\ActivityPurger` | `count($jours)` et `purge($jours)` |
| `austral.entity_manager.activity` | `EntityManager\ActivityEntityManager` | Lire les entrées |

Les classes s'injectent aussi dans un constructeur.

## Événement

| Constante | Nom | Moment |
|-----------|-----|--------|
| `ActivityEvents::PURGED` | `austral.activity.purged` | Après une purge : `activities`, `before` |

## Table

| Entité | Table | Contenu |
|--------|-------|---------|
| `Activity` | `austral_activity` | Une ligne par entrée : action, module, élément, utilisateur, source, valeurs, date |

L'entité n'a pas de setters : une entrée ne se modifie pas. Vous pouvez ajouter des colonnes, à condition qu'elles acceptent une valeur vide ou aient une valeur par défaut **dans la base** : le bundle écrit en SQL.

## Une action n'apparaît pas ?

1. `austral_activity.enabled` vaut-il `true` dans cet environnement ?
2. La table existe-t-elle ? Lancez les migrations.
3. L'action est-elle dans `actions`, et son module absent de `modules.exclude` ?
4. Vient-elle de votre code ou d'`extendActions` ? [Enregistrez-la vous-même](enregistrer.md).
5. Pour `update` : une valeur a-t-elle vraiment changé ?
6. Pouvez-vous lister ce module ? [Chacun ne lit que ses modules](journal.md#les-droits).
