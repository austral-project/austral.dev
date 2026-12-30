# Send in the background

[Contents](README.md)

An email server can take several seconds to answer. With Messenger, the page does not wait: the email is queued, a worker sends it.

## Set it up

### 1. Install Messenger

```bash
composer require symfony/messenger symfony/doctrine-messenger
```

`symfony/doctrine-messenger` stores the queue in the database. Any other transport of Symfony is suitable.

### 2. Send the emails to the queue

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
        routing:
            'Austral\EmailBundle\Message\EmailSenderMessage': async
```

Without this `routing` line, the message is processed right away, in the page.

### 3. Start the worker

```bash
php bin/console messenger:consume async
```

In production, keep this command running with Supervisor, systemd or a dedicated container.

> **Are the site and the worker in two containers?** The site does not see the worker as long as they do not share a cache, and all the sendings remain immediate. The setting is in [The Messenger worker](../../tools-bundle/en/worker-messenger.md#the-worker-and-the-site-in-two-containers) of tools-bundle.

## When an email goes through the queue

All four conditions are needed:

| Condition | Otherwise |
|-----------|-------|
| The sending is asynchronous: `async` argument, or `austral_email.async` (`true` by default) | Immediate sending |
| Messenger is installed | Immediate sending |
| A `messenger:consume` worker is running | Immediate sending |
| The email has no [secret value](envoyer.md#a-password-a-token-a-secret-link) | Immediate sending |

If queuing fails, the email is also sent right away, with a `warning` line in the logs. No email therefore waits for a stopped worker, except those queued just before it stopped.

## What the worker does

The queue contains the keyname of the template, the language, the values, the class and the identifier of the entity, and the path of the attachments. The worker reads the template and the entity again **at the time of the sending**:

- a template changed in the meantime is sent in its new version;
- a template disabled or deleted in the meantime is not sent, and the history says so;
- a deleted entity no longer gives variables.

> The values of `vars()` and `htmlVars()` are written in clear in the queue until the sending, even when the history is anonymized.

## When the sending fails

The error is written in the history and in the logs. What follows depends on the error:

| Error | What follows |
|--------|-------|
| Email server down, connection cut, temporary refusal (4xx code) | Messenger tries the sending again |
| Missing or disabled template, incorrect address, missing attachment, refusal of the server (5xx code) | Final error, no new attempt |

Set the attempts according to the duration of an outage, and keep the failures:

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        failure_transport: failed
        transports:
            async:
                dsn: '%env(MESSENGER_TRANSPORT_DSN)%'
                retry_strategy: { max_retries: 5, delay: 60000, multiplier: 3 }
            failed: 'doctrine://default?queue_name=failed'
```

Here, the five attempts are spread over about two hours. The email then goes to the `failed` queue: `php bin/console messenger:failed:retry` tries it again.

Each attempt adds a line to the log of the email. After a successful attempt, its status is "Sent".

A message received twice, for example after the worker stopped abruptly, is not sent twice: the history says that the email was sent. Without a history (`enabled: false`), this protection does not exist.

> If the connection is cut just after the sending, before the server answers, nobody can know whether the email was sent. It is tried again, and can arrive twice.

## And the queue of Symfony Mailer?

Symfony can also queue the emails itself, with this line:

```yaml
routing:
    Symfony\Component\Mailer\Messenger\SendEmailMessage: async
```

With email-bundle, remove it, unless other emails of the project need it:

- the history says "Sent" while the email is still waiting;
- a failure of the server does not reach the history;
- the final content is written in the queue, except for the emails with `secretVars()`, which are sent right away.

## Check

- `php bin/console debug:messenger` lists `Austral\EmailBundle\Message\EmailSenderMessage`.
- In the back office, the configuration page says whether the asynchronous sending is active and whether the worker is seen.
- In the history, a queued email has the status "Created", then "Sent".
