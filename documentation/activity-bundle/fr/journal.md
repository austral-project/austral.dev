# Consulter le journal

[Sommaire](README.md)

## Dans l'administration

Avec admin-bundle, le menu **Journal › Activité** est ajouté, à côté des erreurs de log-bundle. Une entrée ne se crée pas et ne se modifie pas à la main. Vous y trouvez :

- la liste des entrées, la dernière en premier : date, action, élément, module, utilisateur ;
- les filtres par action, module, utilisateur, source et date, la recherche par nom et identifiant d'élément ;
- la fiche d'une entrée : les détails, les valeurs avant et après, et un lien vers l'élément si vous pouvez le modifier ;
- l'export CSV et JSON, **sans** les valeurs avant et après ;
- la [suppression](#supprimer-des-entrées) d'une entrée ou de toutes.

La page de configuration de l'administration vérifie que l'enregistrement est actif, que la table existe et que la purge est réglée.

## Les droits

| Action | Rôle |
|--------|------|
| Voir le menu | `ROLE_LOG` |
| Liste | `ROLE_LOG_ACTIVITY` |
| Fiche, avec les valeurs | `ROLE_LOG_ACTIVITY_SHOW` |
| Exporter | `ROLE_LOG_ACTIVITY_DOWNLOAD` |
| Supprimer une entrée | `ROLE_LOG_ACTIVITY_DELETE` |
| Tout supprimer | `ROLE_LOG_ACTIVITY_TRUNCATE` |

`php bin/console austral:admin:roles` crée ces rôles. Donnez-les seulement aux personnes qui peuvent voir ce que font les autres, et les deux derniers à personne, sauf besoin particulier : un utilisateur root peut déjà supprimer.

Ensuite, chacun ne lit que ce qui concerne ses modules :

| Entrée | Lue par |
|--------|---------|
| D'un module | Ceux qui peuvent lister ce module |
| D'un module avec les [droits par objet](../../admin-bundle/fr/droits.md#les-droits-par-objet) | Ceux qui ont aussi son rôle `_ALL_OBJECTS`. Les autres n'en lisent aucune |
| Sans module ni élément (connexion, entrée libre) | Tous ceux qui ont `ROLE_LOG_ACTIVITY` |
| Avec un élément mais sans module, ou d'un module disparu | Un utilisateur root |

## Supprimer des entrées

Une entrée se supprime depuis la liste, et « Tout supprimer » vide le journal. Chacun ne supprime que les entrées qu'il peut lire. Gardez ces deux droits pour les utilisateurs root, qui les ont sans rôle à donner.

Une suppression laisse toujours une trace : une seule entrée « Suppression dans le journal » (`clear`) par opération. Elle garde qui, quand, le nombre d'entrées supprimées et leur période, par exemple `230 (2026-01-02 10:00 - 2026-08-19 10:00)`. Le contenu supprimé n'est pas gardé.

- La trace est écrite même si `clear` n'est pas dans `actions` ou si le module `log` est écarté. Seul `enabled: false` l'empêche.
- Tous ceux qui ont `ROLE_LOG_ACTIVITY` lisent cette trace.
- Elle est **verrouillée** : personne ne peut la supprimer dans l'administration, même un utilisateur root. « Tout supprimer » la laisse en place. Seule la [purge](#la-purge) l'efface, avec les autres entrées trop anciennes.

Pour interdire la suppression à tout le monde, root compris :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        log:
            children:
                activity:
                    disabledActions: [create, edit, duplicate, toggle, sort, delete, truncate]
```

## Retirer le menu

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        log:
            children:
                activity: { enabled: false }
```

L'enregistrement continue. Pour l'arrêter aussi :

```yaml
# config/packages/austral_activity.yaml
austral_activity:
    enabled: false
```

Les entrées déjà présentes restent lisibles.

## Changer la fiche

Copiez le template dans `templates/bundles/AustralActivityBundle/admin/activity.html.twig`.

## La purge

```bash
php bin/console austral:activity:purge
```

Supprime les entrées de plus de 365 jours.

| Option | Effet |
|--------|-------|
| `--dry-run` | Compte sans supprimer |
| `--days=90` | Autre durée, 1 jour au minimum |

```yaml
austral_activity:
    purge:
        after_days: 365    # 0 : pas de purge
```

Exemple de tâche cron, chaque nuit :

```
30 3 * * * cd /var/www/site && php bin/console austral:activity:purge
```

Supprimer un utilisateur ou un élément ne supprime pas ses entrées : elles restent jusqu'à la purge, ou jusqu'à ce qu'on les supprime dans l'administration. La purge ne laisse pas d'entrée dans le journal.
