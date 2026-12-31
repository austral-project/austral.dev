# Référence

[Sommaire](README.md)

## Configuration

Valeurs par défaut :

```yaml
# config/packages/austral_log.yaml
austral_log:
    enabled: true
    level: error
    capture_client_errors: []
    connection: default
    occurrences_limit: 50
    purge:
        after_days: 90
        statuses: [resolved, archived]
    antispam:
        enabled: true
        retention_days: 30
        layers: []
        excluded_forms: []
    report:
        enabled: false
        frequency: daily
        recipients: []
        from: ~
        subject: Errors of the site
        limit: 50
    entities:
        error: App\Entity\Austral\LogBundle\ErrorLog
        occurrence: App\Entity\Austral\LogBundle\ErrorOccurrence
        antispam_rejection: App\Entity\Austral\LogBundle\AntispamRejection
```

| Clé | Rôle |
|-----|------|
| `enabled` | `false` : rien n'est enregistré. La recette le met à `false` pour les tests |
| `level` | Niveau minimum : `error`, `critical`, `alert` ou `emergency` |
| `capture_client_errors` | Codes 4xx à enregistrer aussi |
| `connection` | Connexion Doctrine des tables |
| `occurrences_limit` | Occurrences gardées par erreur, de 1 à 1000 |
| `purge.*` | [La purge](suivre.md#la-purge) |
| `antispam.*` | [Les envois refusés](antispam.md#configuration) |
| `report.*` | [Le rapport](suivre.md#le-rapport-par-e-mail). `limit` : erreurs listées, les autres sont comptées |
| `entities` | Vos classes, si elles sont ailleurs |

`recipients` et `from` sont obligatoires quand le rapport est activé.

## Commandes

| Commande | Options |
|----------|---------|
| `austral:log:purge` | `--days`, `--status`, `--dry-run` |
| `austral:log:report` | `--force`, `--dry-run`. N'existe que si le rapport est activé |

## Services

| Alias public | Classe (`Austral\LogBundle\…`) | Rôle |
|--------------|--------------------------------|------|
| `austral.log.status_manager` | `Status\StatusManager` | Changer un statut |
| `austral.log.purger` | `Purge\ErrorPurger` | `count()` et `purge()` |
| `austral.log.reporter` | `Report\ErrorReporter` | Préparer et envoyer le rapport |
| `austral.log.recorder` | `Record\ErrorRecorder` | Écrire en base. `getLastFailure()` dit pourquoi une écriture a échoué |
| `austral.entity_manager.error_log` | `EntityManager\ErrorLogEntityManager` | Lire et supprimer les erreurs |

Les classes s'injectent aussi dans un constructeur.

## Événements

| Constante | Nom | Moment |
|-----------|-----|--------|
| `LogEvents::STATUS_CHANGED` | `austral.log.status_changed` | Après un changement de statut |
| `LogEvents::PURGED` | `austral.log.purged` | Après une purge : `errors`, `occurrences`, `before`, `statuses` |

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\LogBundle\Enum\ErrorStatus;
use Austral\LogBundle\Event\ErrorStatusChangedEvent;
use Austral\LogBundle\Event\LogEvents;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: LogEvents::STATUS_CHANGED)]
final class ErrorResolvedListener
{
  public function __construct(private readonly LoggerInterface $logger)
  {
  }

  public function __invoke(ErrorStatusChangedEvent $event): void
  {
    if (ErrorStatus::Resolved === $event->getStatus())
    {
      $this->logger->info('Error resolved: {message}', ['message' => $event->error->getMessage()]);
    }
  }
}
```

`previousStatus` donne l'ancien statut.

> Une régression n'envoie **aucun événement** : l'erreur est écrite directement en SQL. Pour la connaître, servez-vous du rapport ou de `getRegressedAt()`.

## Tables

| Entité | Table | Contenu |
|--------|-------|---------|
| `ErrorLog` | `austral_log_error` | Une ligne par erreur : message, fichier, statut, compteur, dates |
| `ErrorOccurrence` | `austral_log_error_occurrence` | Une ligne par occurrence gardée |
| `AntispamRejection` | `austral_log_antispam_rejection` | [Les envois refusés](antispam.md), facultative |

Vous pouvez ajouter des champs, à condition qu'ils acceptent une valeur vide ou aient une valeur par défaut **dans la base**. Ne renommez pas les colonnes existantes : le bundle les écrit par leur nom.

## Aucune erreur n'apparaît ?

1. `austral_log.enabled` vaut-il `true` dans cet environnement ?
2. Les tables existent-elles ? Lancez les migrations.
3. Est-ce une erreur 4xx, ou un `warning` ? Ils ne sont pas enregistrés.
4. Sinon, `getLastFailure()` du service `austral.log.recorder` donne la raison.
