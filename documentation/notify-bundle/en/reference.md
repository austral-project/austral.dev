# Reference

[Contents](README.md)

## Complete configuration

```yaml
# config/packages/austral_notify.yaml
austral_notify:
    async: true                 # queue if a worker is active
    mercure:
        enabled: true
        domain: ~               # domain of the topics; ~: the one of the request
        contexts: [ admin ]     # admin, website
        subscriptions: false    # true if the hub has the "subscriptions" option
    deployment:
        cache_pool: cache.app
        max_duration: 3600      # seconds, 1 at least
        contexts: [ admin ]     # pages that receive the banner
```

- Each context of `deployment.contexts` must also be in `mercure.contexts`. Otherwise the configuration is refused.
- `website` adds Mercure to the [pages of the public site](temps-reel.md#on-the-public-site).
- With `mercure.enabled: false`, no hub is needed.
- Without `domain`, limit the accepted domains with `framework.trusted_hosts`.

Each value is also a container parameter, such as `austral_notify.mercure.domain`, except `deployment.cache_pool`.

| Environment variable | Role |
|--------------------------|------|
| `AUSTRAL_NOTIFY_DEPLOYMENT_KEY` | Key of the deployment routes, 32 characters at least |

## Services

| Public alias | Class (`Austral\NotifyBundle\…`) |
|--------------|-----------------------------------|
| `austral.notify.push` | `Notification\Push` |
| `austral.notify.mercure` | `Mercure\Mercure` |

The classes can also be injected in a constructor.

### Push

| Method | Role |
|---------|------|
| `add($notification, ...$recipients)` | Adds a notification |
| `push($async = null)` | Sends everything; `null` follows `austral_notify.async` |
| `count()` | Notifications waiting |
| `isMessengerEnabled()`, `isWorkerRunning()` | State of the sending in the background |

### Mercure

| Method | Role |
|---------|------|
| `publish($topics, $data, $private = true, $type = null)` | [Publishes](temps-reel.md#publish) |
| `topic($topic)` | Complete address of a topic. Throws a `LogicException` without a domain or a request |
| `userTopic($context, $userId)`, `tabTopic($context, $userId, $tabId)` | Topics of a user, of a tab |
| `subscribe(...$topics)`, `getTopics()` | Topics of the current page |
| `watchSubscriptions($topic)` | Also follows the arrivals and departures on a topic |
| `subscriptions($topic)` | People present on a topic, empty list in case of error |
| `getContext()`, `getTabId()` | Context and tab of the request, or `null` |
| `isEnabled()`, `isContextEnabled($context)`, `isSubscriptionsEnabled()`, `getContexts()` | Read the configuration |
| `getHub()` | Hub of Symfony. Throws a `LogicException` if the application has none |

Contexts: `Mercure::CONTEXT_ADMIN`, `Mercure::CONTEXT_WEBSITE`. The bundle always uses the default hub.

### Tag

| Tag | Role |
|-----|------|
| `austral.notify.channel` | [A sending channel](notifications.md#add-a-channel), `Channel\PushChannelInterface` |

## Routes

| Route | Address |
|-------|---------|
| `austral_notify_deployment_start` | `POST /_austral/notify/deployment/start` |
| `austral_notify_deployment_stop` | `POST /_austral/notify/deployment/stop` |

Header: `X-Austral-Deployment-Key`. See [the deployments](administration.md#announce-a-deployment).

## In the page

In the back office, `body[data-mercure]` contains, in JSON:

| Key | Content |
|-----|---------|
| `url` | Address of the connection to the hub, with the topics |
| `tabId` | Identifier of the tab |
| `user` | Identifier of the user |
| `deployment` | `true` during a deployment |
| `messages` | Texts of the banners |
| `presence`, `presenceTemplate` | People present, with `subscriptions: true` |

On the public site, the Twig variable `mercure` only contains `url`, `tabId` and `user`.

The identifier of the tab travels in the `austral-tab-uuid` header, in the request and in the response.

### JavaScript

| Name | Type | When |
|-----|------|--------|
| `mercure.initialise` | Hook, receives `{ module }` | Before the connection to the hub |
| `mercure.event` | Hook, receives `{ module, data }` | Message of type `hook` |
| `mercure::initialise` | DOM event to dispatch | Opens the connection again |

### Events of the public site

To subscribe a page of the site to a topic, `MercureHttpSubscriber` has the constant `EVENT_WEBSITE_REQUEST` (`austral.event.http.website.request`).

## Messenger

| Message | Handler |
|---------|---------|
| `Message\PushMessage` | `Message\PushMessageHandler` |

The handler never fails: an error is written in the logs and the rest is sent. An email goes through the queue of email-bundle (`EmailSenderMessage`), which [tries it again](notifications.md#if-the-sending-fails).

## Texts to translate

Domain `austral`, provided in French and in English:

| Key | Use |
|-----|-------|
| `notify.deployment.start`, `notify.deployment.stop` | Deployment banner |
| `notify.remove.message`, `notify.remove.back` | Deleted record |
| `notify.banner.close` | Close button |
| `notify.multi_user.title`, `.open`, `.close`, `.count`, `.unknown` | People present |
| `notify.configuration.*`, `configuration.categories.notify`, `configuration.descriptions.notify` | Configuration page |

The bundle has neither a command, nor a PHP event, nor a Twig function.
