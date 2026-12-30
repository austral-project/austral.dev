# L'historique

[Sommaire](README.md)

Chaque email est noté dans la table `austral_email_history` avant son envoi, puis à chaque étape. Il se lit dans l'[administration](administration.md#lhistorique) ou en PHP.

## Les statuts

| Statut | Affiché | Sens |
|--------|---------|------|
| `create` | Créé | Noté, pas encore envoyé : en file d'attente, ou processus arrêté |
| `send` | Envoyé | Remis à Symfony Mailer |
| `error` | Erreur | L'envoi a échoué, le journal donne le message |
| `disabled` | Non envoyé (modèle désactivé) | Le modèle est désactivé |

Les [emails système](emails-systeme.md#lhistorique) y sont aussi, sans leur contenu.

« Envoyé » ne veut pas dire « reçu » : une adresse qui n'existe pas est souvent refusée plus tard, par le serveur du destinataire.

## Ce qui est gardé

Par défaut, l'historique est **anonymisé** :

| | `anonymize: true` | `anonymize: false` |
|---|-------------------|--------------------|
| Clé du modèle, date, statut, journal | Oui | Oui |
| Classe et identifiant de l'entité | Oui | Oui |
| Adresses et objet | Tels qu'écrits dans le modèle : `%email%` | Idem, remplacés à l'affichage |
| Valeurs des variables | Non | Oui |
| Langue | Non | Oui |
| Contenu `wysiwyg` | Le texte du modèle, avec ses `%variables%` | Idem, remplacées à l'affichage |
| Contenu Twig | Non | Le HTML rendu |
| Valeurs secrètes | Non | Non, seulement leur nom |
| Pièces jointes | Non | Non |
| Renvoi possible | Non | Oui |

Avec l'anonymisation, les adresses écrites en dur dans le modèle sont enregistrées, mais affichées masquées : `c******@example.com`. Celles des messages d'erreur sont masquées aussi, dans l'historique et dans les logs.

```yaml
# config/packages/austral_email.yaml
austral_email:
    history:
        enabled: true
        anonymize: false
```

Le réglage s'applique aux nouveaux emails. Les anciens gardent leur état.

> Sans anonymisation, l'historique contient des données personnelles : adresses, noms, messages. Limitez-en l'accès et prévoyez une [purge](#purger).

`enabled: false` arrête l'historique. Les échecs ne se voient alors que dans les logs.

## Renvoyer un email

Le renvoi est possible si l'email n'est pas anonymisé et n'a pas de valeur secrète. Depuis l'administration, ou en PHP :

```php
if ($this->emailSender->canResend($history))
{
  $this->emailSender->resend($history);
}
```

Ce n'est pas une copie de l'email d'origine :

- le modèle est utilisé **tel qu'il est maintenant**, même désactivé ;
- les valeurs sont celles de l'époque, sauf celles de l'entité, relues en base ;
- les pièces jointes ne sont pas renvoyées.

L'email repart dans sa langue d'origine. Pour une autre langue, donnez-la : `resend($history, 'en')`. Un ancien email, noté sans sa langue, part dans celle de la requête.

Le résultat s'ajoute au journal du même email.

## Lire l'historique en PHP

```php
use Austral\EmailBundle\EntityManager\EmailHistoryEntityManager;
use Austral\EmailBundle\EntityManager\EmailTemplateEntityManager;

public function __construct(
  private readonly EmailTemplateEntityManager $templates,
  private readonly EmailHistoryEntityManager $histories,
) {
}

public function lastStatus(Recipe $recipe): ?string
{
  $template = $this->templates->retrieveByKeyname('recipe-published');

  return null !== $template ? $this->histories->retrieveByEmailTemplateAndObject($template, $recipe)?->getStatus() : null;
}
```

`retrieveByEmailTemplateAndObject()` donne le dernier email de ce modèle pour cette entité. Il faut avoir donné l'entité avec `object()`.

`getLogs()` donne les étapes, de la plus ancienne à la plus récente : `date`, `status`, `message`.

## Être prévenu d'un échec

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\EmailBundle\Entity\Interfaces\EmailHistoryInterface;
use Austral\EmailBundle\Event\EmailHistoryEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class EmailFailureListener
{
  public function __construct(private readonly LoggerInterface $logger)
  {
  }

  #[AsEventListener(EmailHistoryEvent::UPDATED)]
  public function __invoke(EmailHistoryEvent $event): void
  {
    $history = $event->getHistory();
    if (EmailHistoryInterface::STATUS_ERROR === $history->getStatus())
    {
      $this->logger->critical('Email non envoyé : {key}', ['key' => $history->getEmailTemplateKeyname()]);
    }
  }
}
```

`EmailHistoryEvent::CREATED` passe avant l'envoi, `UPDATED` après chaque étape. Avec un worker, chaque [relance](arriere-plan.md#quand-lenvoi-échoue) ratée est une étape : l'alerte part à chaque fois. Aucun des deux ne passe si l'historique est arrêté.

> N'envoyez pas l'alerte avec le même serveur d'emails : elle échouerait aussi.

## Purger

Le bundle n'a pas de purge automatique : la table grandit avec chaque email. L'administration permet de supprimer un email ou tout l'historique. Pour ne garder que six mois, exécutez cette requête dans une commande planifiée :

```php
use App\Entity\Austral\EmailBundle\EmailHistory;

$deleted = $this->entityManager->createQueryBuilder()
  ->delete(EmailHistory::class, 'history')
  ->where('history.created < :limit')
  ->setParameter('limit', new \DateTimeImmutable('-6 months'))
  ->getQuery()
  ->execute();
```
