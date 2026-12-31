# Suivre les erreurs

[Sommaire](README.md)

## Les statuts

| Statut | Sens | Si l'erreur revient |
|--------|------|---------------------|
| Nouvelle | Pas encore regardée | Reste nouvelle |
| En cours | Quelqu'un s'en occupe | Reste en cours |
| Résolue | Corrigée | **Redevient nouvelle** |
| Ignorée | Connue, sans importance | Reste ignorée |
| Archivée | Rangée | **Redevient nouvelle** |

Dans tous les cas, le compteur continue. Une erreur qui revient après avoir été résolue ou archivée est une **régression** : sa date de retour est notée.

Marquez donc « Résolue » une fois la correction **en ligne**, pas avant.

## Dans l'administration

Avec admin-bundle, le menu **Journal › Erreurs** est ajouté tout seul :

- la liste, la dernière erreur vue en premier, avec filtres et recherche ;
- la fiche d'une erreur, avec ses 20 dernières occurrences : adresse, contexte, chemin dans le code ;
- le changement de statut, la suppression, l'export CSV et JSON.

| Action | Rôle |
|--------|------|
| Voir le menu | `ROLE_LOG` |
| Liste | `ROLE_LOG_ERRORS` |
| Fiche | `ROLE_LOG_ERRORS_SHOW` |
| Changer le statut | `ROLE_LOG_ERRORS_STATUS` |
| Supprimer, tout supprimer | `ROLE_LOG_ERRORS_DELETE`, `ROLE_LOG_ERRORS_TRUNCATE` |
| Exporter | `ROLE_LOG_ERRORS_DOWNLOAD` |

`php bin/console austral:admin:roles` crée ces rôles.

> Une erreur montre des adresses, des identifiants d'utilisateurs et des chemins du code. Réservez ces rôles aux personnes techniques.

Pour retirer le menu :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        log:
            children:
                errors: { enabled: false }
```

## Dans votre code

```php
use Austral\LogBundle\Enum\ErrorStatus;

$statusManager->change($error, ErrorStatus::Resolved);
$statusManager->changeAll($errors, ErrorStatus::Archived);   // nombre d'erreurs changées
```

`change()` retourne `false` si l'erreur avait déjà ce statut.

Passez toujours par `StatusManager` : il note la date du changement, dont la purge se sert.

## La purge

```bash
php bin/console austral:log:purge
```

Supprime les erreurs **résolues ou archivées depuis plus de 90 jours**, avec leurs occurrences. Les erreurs nouvelles, en cours et ignorées ne sont jamais supprimées.

La commande supprime aussi les vieux [envois refusés](antispam.md#configuration) par l'anti-spam.

| Option | Effet |
|--------|-------|
| `--dry-run` | Compte sans supprimer |
| `--days=30` | Autre durée |
| `--status=archived` | Un seul statut |

```yaml
austral_log:
    purge:
        after_days: 90    # 0 : pas de purge
        statuses: [resolved, archived]
```

Exemple de tâche cron, chaque nuit :

```
15 3 * * * cd /var/www/site && php bin/console austral:log:purge
```

## Le rapport par e-mail

Un seul e-mail regroupe les nouvelles erreurs et les régressions. Rien n'est envoyé quand il n'y a rien de nouveau.

```bash
composer require symfony/mailer twig/twig
```

```yaml
austral_log:
    report:
        enabled: true
        frequency: daily         # hourly, daily ou weekly
        recipients: [dev@exemple.fr]
        from: site@exemple.fr
        subject: Erreurs du site
```

```
0 * * * * cd /var/www/site && php bin/console austral:log:report
```

**Lancez la commande toutes les heures, quelle que soit la fréquence** : elle vérifie elle-même s'il est temps d'envoyer.

| Option | Effet |
|--------|-------|
| `--dry-run` | Affiche le rapport sans l'envoyer |
| `--force` | Envoie sans attendre |

- Une erreur n'est annoncée **qu'une fois**, même si elle continue. Elle l'est à nouveau si elle revient après avoir été résolue ou archivée.
- Si l'envoi échoue, les erreurs sont reprises au passage suivant.
- Si vos e-mails passent par Messenger, l'envoi est réussi dès qu'il est mis en file d'attente.

Pour changer l'e-mail, copiez ces templates dans `templates/bundles/AustralLogBundle/email/` : `report.html.twig` et `report.txt.twig`. Ils reçoivent `report` et `subject`.
