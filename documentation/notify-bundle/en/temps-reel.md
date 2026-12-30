# Real time

[Contents](README.md)

The back office opens a connection to the hub on each page. You publish a message on a **topic**, and all the subscribed pages receive it.

## Publish

```php
use Austral\NotifyBundle\Mercure\Mercure;

public function __construct(private readonly Mercure $mercure)
{
}

$this->mercure->publish('admin', ['type' => 'hook', 'message' => 'The site will be paused at 6 p.m.']);
```

| Argument | Default | Role |
|----------|------------|------|
| `$topics` | | A topic, or a list |
| `$data` | | The data, sent in JSON |
| `$private` | `true` | Only for the authorized subscribers |
| `$type` | `null` | Type of the event. The back office only listens to the messages without a type |

`publish()` sends right away and never throws an error. It returns `false` if the message was not sent, with the cause in the logs. To go through the worker, use [`Push`](notifications.md) with an `Update`.

## The topics

| Topic | Subscribed pages |
|-------|----------------|
| `admin` | The whole back office |
| `admin/user/<id>` | All the pages of an administrator |
| `admin/user/<id>/tab/<tab>` | A single tab |
| `admin/<module>/<id>` | The form of an entity, for example `admin/cooking/recipes/12` |

The bundle adds the domain: `admin` becomes `https://www.example.com/admin`. A complete address is kept as it is.

To write to a person:

```php
$this->mercure->publish(
  $this->mercure->userTopic(Mercure::CONTEXT_ADMIN, $user->getId()),
  ['type' => 'hook', 'message' => 'Your export is ready.'],
);
```

### Subscribe a page to your topic

Nobody listens to a topic that you invent. First subscribe the pages:

```php
<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Austral\HttpBundle\Event\Interfaces\HttpEventInterface;
use Austral\NotifyBundle\EventSubscriber\MercureHttpSubscriber;
use Austral\NotifyBundle\Mercure\Mercure;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class RecipeTopicSubscriber implements EventSubscriberInterface
{
  public function __construct(private readonly Mercure $mercure)
  {
  }

  public static function getSubscribedEvents(): array
  {
    return [
      HttpEventInterface::EVENT_AUSTRAL_HTTP_REQUEST => ['onRequest', MercureHttpSubscriber::PRIORITY_REQUEST - 1],
    ];
  }

  public function onRequest(HttpEventInterface $httpEvent): void
  {
    $route = $httpEvent->getKernelEvent()?->getRequest()->attributes->get('_route');
    if (Mercure::CONTEXT_ADMIN === $this->mercure->getContext() && 'austral_admin.module.recipes.list' === $route)
    {
      $this->mercure->subscribe('admin/recipes/list');
    }
  }
}
```

The priority matters: the subscription is done after Mercure starts, and before the controller. In a controller, it is too late.

For a page of the public site, listen to `MercureHttpSubscriber::EVENT_WEBSITE_REQUEST`.

When a recipe is created, the list is updated for everyone:

```php
$this->mercure->publish('admin/recipes/list', [
  'type' => 'refresh',
  'url' => 'current',
]);
```

## What the back office can do

| Data | Effect |
|---------|-------|
| `{"type": "refresh", "url": "current"}` | Reads the page again and replaces its content |
| `{"type": "refresh", "url": "current", "reloadElements": ["#zone"]}` | Only replaces the elements given |
| `{"type": "reload", …}` | The same, and updates the title and the classes of the page |
| `{"type": "hook", …}` | Calls [your JavaScript](#react-in-javascript) |
| `{"event": {"name": "recipe::published", "query": "#recipes"}}` | Dispatches a DOM event to the elements found |
| `{"events": [{"name": "…", "query": "…", "vars": {}}]}` | The same, for several |
| `{"type": "deployment", "status": "start"}` or `"stop"` | [Deployment banner](administration.md#announce-a-deployment) |
| `{"type": "remove", "tabId": "…", "url": "…"}` | "Deleted element" banner |

`url` is `current` for the page shown, or an address of the same site. Another address is ignored.

Without `reloadElements`, what is being typed is protected: if the person has typed something in the page, nothing is reloaded.

> With `reloadElements`, the zone is always replaced, and what is typed in it is lost. Do not target a form.

### React in JavaScript

In [your script of the back office](../../admin-bundle/en/personnaliser.md#add-your-css-and-your-javascript):

```js
import { Hook } from "@austral/design";
import { notify } from "@austral/design/utils/notification";

Hook.register("mercure.event", ({ data }) => {
  if (data.message)
  {
    notify({ text: data.message, status: "success" });
  }
});
```

`mercure.initialise` is called before each connection to the hub. To turn off the whole module, write `Config.disableModule("Mercure")` in this same script: it is loaded before the one of the back office.

## Who receives

| Message | Received by |
|---------|----------|
| Private (by default) | The pages whose cookie authorizes the topic |
| Public, `private: false` | Anyone connected to the hub and subscribed to the topic, even anonymous |

In the back office, the bundle sets this cookie on each page, for a signed-in user who has `ROLE_ADMIN_ACCESS`. It deletes it on the login page. MercureBundle deletes it at the logout.

> A topic such as `admin` is read by **all** the administrators, whatever their rights. Do not put restricted data in it: send an identifier, and let the page ask for the rest.

### Duration of the connection

The cookie lasts `mercure.default_cookie_lifetime` seconds, otherwise as long as the session of the browser. In this second case, the authorization expires after one hour.

A browser has a single cookie for all its tabs, with the topics of the last page opened. If the connection of an old tab is cut, it can lose its topics until it is reloaded.

## On the public site

Two solutions:

| Need | Solution |
|--------|----------|
| Pages of website-bundle, with private messages or a signed-in visitor | [The `website` context](#with-the-website-context) |
| Another page, or a public message | [Mercure without a context](#without-a-context) |

### With the `website` context

```yaml
# config/packages/austral_notify.yaml
austral_notify:
    mercure:
        contexts: [admin, website]
```

Each page of website-bundle is then subscribed to the topic `website`, and receives the cookie that authorizes it. A signed-in visitor also has `website/user/<id>`.

The bundle does not provide JavaScript for the site. It gives the variable `mercure` to your templates:

```twig
{% if mercure is defined %}
  <div id="live" data-url="{{ mercure.url }}" hidden></div>
{% endif %}
```

```js
const live = document.querySelector("#live");
if (live)
{
  const source = new EventSource(live.dataset.url, { withCredentials: true });
  source.onmessage = (event) => {
    live.textContent = JSON.parse(event.data).message;
    live.hidden = false;
  };
}
```

```php
$this->mercure->publish(Mercure::CONTEXT_WEBSITE, ['message' => 'New recipe online!']);
```

> The cookie is specific to each visitor. Never put these pages in a shared cache (CDN, `s-maxage`).

> The site and the back office have the same cookie on the same hub. An administrator who visits the site can lose the messages of the back office, if their connection is cut, until the page is reloaded.

### Without a context

Use Mercure directly, with public messages. The hub must accept anonymous subscribers.

```php
$this->mercure->publish('https://www.example.com/recipes/12', ['views' => 420], private: false);
```

```twig
<p data-stream="{{ mercure('https://www.example.com/recipes/12') }}"><span data-views></span> views</p>
```

```js
document.querySelectorAll("[data-stream]").forEach((element) => {
  const source = new EventSource(element.dataset.stream);
  source.onmessage = (event) => {
    element.querySelector("[data-views]").textContent = JSON.parse(event.data).views;
  };
});
```

`mercure()` is a Twig function of MercureBundle.

## If there is a problem

| Symptom | Cause |
|----------|-------|
| No `data-mercure` on `<body>` | Mercure off, missing context, or user without `ROLE_ADMIN_ACCESS` |
| `data-mercure` without `url` | Cookie refused: hub on another domain, or protocol 1.0 without HTTPS. See the logs |
| `publish()` returns `false` in a command | `austral_notify.mercure.domain` is empty |
| `publish()` returns `true`, nothing arrives | No page is subscribed to this topic, or the domains are different |
| Nothing changes after an update | The back office was not built again (`npm run build`) |
