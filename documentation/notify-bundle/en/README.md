# notify-bundle

`austral/notify-bundle` tells people about things: by email, SMS or chat message, and live in the pages of the back office that are already open.

It brings two tools together:

| Tool | Role | Service |
|-------|------|---------|
| **Push** | Send notifications, right away or in the background | `Notification\Push` |
| **Mercure** | Send a message to the open pages, without reloading them | `Mercure\Mercure` |

[Mercure](https://mercure.rocks) is a small server, the **hub**. The browser connects to it and receives the messages that your application publishes.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first notification |
| [Send notifications](notifications.md) | Everyone | Email, SMS, chat, background, new channel |
| [Real time](temps-reel.md) | Developers | Publish in the open pages, topics, JavaScript |
| [Back office and deployments](administration.md) | Projects with admin-bundle | Several people on a record, deletion, deployment banner |
| [Reference](reference.md) | Everyone | Configuration, services, routes, texts |

## Requirements

- PHP 8.4 or later
- Symfony 7.4
- A Mercure hub, except with `mercure.enabled: false`
- Depending on your needs:

| Package | For |
|--------|------|
| A symfony/notifier transport | SMS and chat messages |
| [email-bundle](../../email-bundle/en/README.md) | The emails of Austral |
| symfony/messenger | Sending in the background |
| [admin-bundle](../../admin-bundle/en/README.md) | Real time in the back office |
| symfony/http-client | The hub, and the list of the people present |

## Installation

```bash
composer require austral/notify-bundle
```

The Symfony Flex recipe of Austral registers the bundle, copies its configuration and its routes, and adds `AUSTRAL_NOTIFY_DEPLOYMENT_KEY` to `.env`.

Without Symfony Flex, declare the bundles in `config/bundles.php`:

```php
return [
    // ...
    Symfony\Bundle\MercureBundle\MercureBundle::class => ['all' => true],
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
    Austral\HttpBundle\AustralHttpBundle::class => ['all' => true],
    Austral\NotifyBundle\AustralNotifyBundle::class => ['all' => true],
];
```

and import the routes:

```yaml
# config/routes/austral_notify.yaml
austral_notify:
    resource: '@AustralNotifyBundle/config/routes.yaml'
```

### Declare the hub

```yaml
# config/packages/mercure.yaml
mercure:
    hubs:
        default:
            url: '%env(MERCURE_URL)%'                 # address seen by PHP
            public_url: '%env(MERCURE_PUBLIC_URL)%'   # address seen by the browser
            protocol_version: '0.x'
            jwt:
                secret: '%env(MERCURE_JWT_SECRET)%'
                publish: ['*']
```

`protocol_version` must match your hub. The default value is `1.0`. It needs a public address in HTTPS, and three more values:

```yaml
            protocol_version: '1.0'
            jwt:
                secret: '%env(MERCURE_JWT_SECRET)%'
                publish: ['*']
                claims:
                    iss: https://www.example.com   # the site that signs
                    sub: my-site                   # the application
                    client_id: my-site
```

> The public address of the hub must be on the domain of the site, or on one of its subdomains. Otherwise the browser refuses the access cookie, and the page has no real time.

### Set the domain

```yaml
# config/packages/austral_notify.yaml
austral_notify:
    mercure:
        domain: www.example.com
```

This name, without `https://`, is used to build the [topics](temps-reel.md#the-topics). Without it, the bundle uses the domain of the request: a command or a worker can then publish nothing.

### With admin-bundle

Build the back office again, the bundle adds its scripts to it:

```bash
npm run build
```

There is nothing to change in `webpack.config.mjs`.

## First notification

Tell the team and the author when a recipe is published.

### 1. Choose the transports

```yaml
# config/packages/notifier.yaml
framework:
    notifier:
        chatter_transports:
            slack: '%env(SLACK_DSN)%'
        texter_transports:
            sms: '%env(SMS_DSN)%'
```

Each service (Slack, Teams, OVH…) has its package, to install: see the documentation of Symfony Notifier.

### 2. Send

```php
<?php

declare(strict_types=1);

namespace App\Recipe;

use App\Entity\Recipe;
use Austral\NotifyBundle\Notification\Push;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Message\SmsMessage;

final class RecipePublisher
{
  public function __construct(private readonly Push $push)
  {
  }

  public function notify(Recipe $recipe, string $phone): bool
  {
    return $this->push
      ->add(new ChatMessage("New recipe: {$recipe->getTitle()}"))
      ->add(new SmsMessage($phone, 'Your recipe is online.'))
      ->push();
  }
}
```

`add()` prepares, `push()` sends everything.

## Place in Austral

```
http-bundle, tools-bundle  ←  notify-bundle  →  email-bundle, admin-bundle (facultatifs)
```
