# History

[Contents](README.md)

Each email is recorded in the table `austral_email_history` before it is sent, then at each step. It can be read in the [back office](administration.md#the-history) or in PHP.

## The statuses

| Status | Shown | Meaning |
|--------|---------|------|
| `create` | Created | Recorded, not sent yet: queued, or process stopped |
| `send` | Sent | Handed to Symfony Mailer |
| `error` | Error | The sending failed, the log gives the message |
| `disabled` | Not sent (template disabled) | The template is disabled |

The [system emails](emails-systeme.md#the-history) are there too, without their content.

"Sent" does not mean "received": an address that does not exist is often refused later, by the server of the recipient.

## What is kept

By default, the history is **anonymized**:

| | `anonymize: true` | `anonymize: false` |
|---|-------------------|--------------------|
| Keyname of the template, date, status, log | Yes | Yes |
| Class and identifier of the entity | Yes | Yes |
| Addresses and subject | As written in the template: `%email%` | Same, replaced when shown |
| Values of the variables | No | Yes |
| Language | No | Yes |
| `wysiwyg` content | The text of the template, with its `%variables%` | Same, replaced when shown |
| Twig content | No | The rendered HTML |
| Secret values | No | No, only their name |
| Attachments | No | No |
| Can be sent again | No | Yes |

With the anonymization, the addresses written directly in the template are saved, but shown masked: `c******@example.com`. Those of the error messages are masked too, in the history and in the logs.

```yaml
# config/packages/austral_email.yaml
austral_email:
    history:
        enabled: true
        anonymize: false
```

The setting applies to the new emails. The old ones keep their state.

> Without the anonymization, the history contains personal data: addresses, names, messages. Limit the access to it and plan a [purge](#purge).

`enabled: false` stops the history. The failures are then only seen in the logs.

## Send an email again

An email can be sent again if it is not anonymized and has no secret value. From the back office, or in PHP:

```php
if ($this->emailSender->canResend($history))
{
  $this->emailSender->resend($history);
}
```

It is not a copy of the original email:

- the template is used **as it is now**, even disabled;
- the values are those of the time, except those of the entity, read again in the database;
- the attachments are not sent again.

The email is sent in its original language. For another language, give it: `resend($history, 'en')`. An old email, recorded without its language, is sent in the one of the request.

The result is added to the log of the same email.

## Read the history in PHP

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

`retrieveByEmailTemplateAndObject()` gives the last email of this template for this entity. You must have given the entity with `object()`.

`getLogs()` gives the steps, from the oldest to the most recent: `date`, `status`, `message`.

## Be told about a failure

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
      $this->logger->critical('Email not sent: {key}', ['key' => $history->getEmailTemplateKeyname()]);
    }
  }
}
```

`EmailHistoryEvent::CREATED` is dispatched before the sending, `UPDATED` after each step. With a worker, each failed [attempt](arriere-plan.md#when-the-sending-fails) is a step: the alert is sent each time. Neither of them is dispatched if the history is stopped.

> Do not send the alert with the same email server: it would fail too.

## Purge

The bundle has no automatic purge: the table grows with each email. The back office lets you delete an email or the whole history. To keep only six months, run this query in a scheduled command:

```php
use App\Entity\Austral\EmailBundle\EmailHistory;

$deleted = $this->entityManager->createQueryBuilder()
  ->delete(EmailHistory::class, 'history')
  ->where('history.created < :limit')
  ->setParameter('limit', new \DateTimeImmutable('-6 months'))
  ->getQuery()
  ->execute();
```
