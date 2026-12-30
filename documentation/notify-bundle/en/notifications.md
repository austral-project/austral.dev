# Send notifications

[Contents](README.md)

`Push` receives objects and finds the right channel by itself:

| Object | Channel | Sent by |
|-------|-------|------------|
| `TemplateEmail` | `email` | email-bundle |
| `SmsMessage` | `sms` | `texter_transports` |
| `ChatMessage` | `chat` | `chatter_transports` |
| `Notification` | `notification` | The notifier of Symfony, on one or several channels |
| `Update` | `mercure` | The Mercure hub |

`TemplateEmail` comes from email-bundle, `Update` from `Symfony\Component\Mercure`, the others from `Symfony\Component\Notifier`.

## The examples

```php
use Austral\EmailBundle\Model\TemplateEmail;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\Recipient;

$this->push
  ->add(TemplateEmail::create('recipe-published')->object($recipe))
  ->add(new SmsMessage('+33600000000', 'Your recipe is online.'))
  ->add((new ChatMessage('New recipe'))->transport('slack'))
  ->add(new Notification('New recipe', ['email', 'sms']), new Recipient('chef@example.com', '+33600000000'))
  ->add(new Update('admin/recipes/list', json_encode(['type' => 'hook', 'recipe' => 12], \JSON_THROW_ON_ERROR)))
  ->push();
```

- Only a `Notification` has recipients, given after it. For the other objects, they are ignored.
- An `Update` is **always private**: see [who receives a message](temps-reel.md#who-receives).
- Emails have their own page: [Send an email](../../email-bundle/en/envoyer.md).

## The errors

| When | What happens |
|--------|-----------------|
| `add()` without a possible channel (no transport, Mercure off, email-bundle missing) | `InvalidArgumentException` |
| `push()` does not manage to send | Throws nothing, returns `false`, writes in the logs. The other notifications are sent |
| Nothing to send | `push()` returns `true` |

The logs contain the channel and the class of the error. They do not contain its message, which can reveal an address or a number.

`push()` forgets the notifications, even in case of failure. Those added without `push()` are lost at the end of the request.

## Send in the background

An SMS can take several seconds. With Messenger, the page does not wait.

### 1. Route the message

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
        routing:
            'Austral\NotifyBundle\Message\PushMessage': async
            'Austral\EmailBundle\Message\EmailSenderMessage': async   # with email-bundle
```

Without the first line of `routing`, the sending is done in the page. The second one allows the [new attempts of an email](#if-the-sending-fails).

### 2. Start the worker

```bash
php bin/console messenger:consume async
```

### When is the sending immediate?

| Condition | Sending |
|-----------|-------|
| `push(async: false)` | Immediate |
| `austral_notify.async: false` and `push()` without an argument | Immediate |
| No active worker | Immediate |
| Queuing fails | Immediate, with a `warning` in the logs |
| Otherwise | Queued, in a single message |

> **Are the site and the worker in two containers?** The site does not see the worker as long as they do not share a cache: everything is sent immediately, without an error. See [the setting](../../tools-bundle/en/worker-messenger.md#the-worker-and-the-site-in-two-containers).

Some objects are always sent immediately, because they cannot be queued:

- an email with `secretVars()`;
- an SMS or a chat message with options, or created from a `Notification`;
- a `Notification` with an exception, or with recipients of another class than `Recipient`;
- an object of a class that extends `SmsMessage`, `ChatMessage` or `Notification`.

### If the sending fails

For a queued sending, `push()` returns `true` as soon as it is queued. Then:

| Object | Failure in the worker |
|-------|----------------------|
| `TemplateEmail` | Messenger tries this email again alone, according to your `retry_strategy`. It is sent only once |
| The others | Written in the logs, **without a new attempt**: the message is not kept |

An email is only tried again if the sending server is down, and if `EmailSenderMessage` is routed to a queue. A wrong address or a template in error are not tried again.

## Add a channel

> Section for the authors of bundles and the projects that use another sending service.

The object to send:

```php
<?php

declare(strict_types=1);

namespace App\Notify;

final readonly class WebhookCall
{
  public function __construct(public string $url, public string $body)
  {
  }
}
```

Its channel:

```php
<?php

declare(strict_types=1);

namespace App\Notify;

use Austral\NotifyBundle\Channel\PushChannelInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AutoconfigureTag('austral.notify.channel')]
final class WebhookChannel implements PushChannelInterface
{
  public function __construct(private readonly HttpClientInterface $httpClient)
  {
  }

  public function getName(): string
  {
    return 'webhook';
  }

  public function supports(object $notification): bool
  {
    return $notification instanceof WebhookCall;
  }

  public function send(object $notification, array $recipients): bool
  {
    if (!$notification instanceof WebhookCall)
    {
      return false;
    }
    $response = $this->httpClient->request('POST', $notification->url, ['body' => $notification->body]);

    return 300 > $response->getStatusCode();
  }

  public function normalize(object $notification, array $recipients): ?array
  {
    return $notification instanceof WebhookCall ? ['url' => $notification->url, 'body' => $notification->body] : null;
  }

  public function denormalize(array $payload): array
  {
    if (!\is_string($payload['url'] ?? null) || !\is_string($payload['body'] ?? null))
    {
      throw new \InvalidArgumentException('A webhook needs "url" and "body".');
    }

    return [new WebhookCall($payload['url'], $payload['body']), []];
  }
}
```

| Method | Role |
|---------|------|
| `getName()` | Unique name, written in the queue |
| `supports()` | The first channel that answers `true` is chosen |
| `send()` | Sends. Can throw an exception, `Push` writes it in the logs |
| `normalize()` | Data for the queue: only texts, numbers and arrays. `null`: immediate sending |
| `denormalize()` | Creates the object and its recipients again in the worker |

Never write an entity in `normalize()`: keep its identifier.
