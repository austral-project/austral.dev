# HTTP events

[Contents](README.md)

> This page is for those who want to prepare a whole family of pages, as admin-bundle and website-bundle do. For an ordinary page, a Symfony controller is enough.

## The idea

A route says which family it belongs to, with the `_austral_http_event` attribute. The bundle then dispatches events at each step of the request, and you answer them in a **subscriber**.

```
request → subscriber → handler (prepares the data) → controller (shows) → response
```

| Class | Role |
|--------|------|
| `HttpEvent` | The label of the family |
| `HttpEventSubscriber` | Reacts to the steps |
| `HttpHandler` | Contains the business code |
| `HttpTemplateParametersParameters` | Carries the template and its data |
| `HttpController` | Shows the result |

## Example: the pages of a shop

### 1. The event

```php
<?php

declare(strict_types=1);

namespace App;

use Austral\HttpBundle\Event\HttpEvent;

/**
 * @extends HttpEvent<object>
 */
final class ShopHttpEvent extends HttpEvent
{
}
```

### 2. The handler

```php
<?php

declare(strict_types=1);

namespace App;

use Austral\HttpBundle\Handler\HttpHandler;

/**
 * @extends HttpHandler<object>
 */
final class ShopHandler extends HttpHandler
{
  public function product(): void
  {
    $this->getTemplateParameters()
      ?->setPath('shop/product.html.twig')
      ->addParameters('reference', $this->getRequest()?->attributes->get('reference'));
  }
}
```

### 3. The data of the template

```php
<?php

declare(strict_types=1);

namespace App;

use Austral\HttpBundle\Template\HttpTemplateParametersParameters;

/**
 * @extends HttpTemplateParametersParameters<object>
 */
final class ShopTemplateParameters extends HttpTemplateParametersParameters
{
}
```

### 4. The subscriber

```php
<?php

declare(strict_types=1);

namespace App;

use Austral\HttpBundle\Configuration\HttpConfiguration;
use Austral\HttpBundle\Event\Interfaces\HttpEventInterface;
use Austral\HttpBundle\EventSubscriber\HttpEventSubscriber;
use Austral\ToolsBundle\Services\Debug;

/**
 * @extends HttpEventSubscriber<object>
 */
final class ShopHttpEventSubscriber extends HttpEventSubscriber
{
  public function __construct(HttpConfiguration $configuration, Debug $debug, private readonly ShopHandler $handler)
  {
    parent::__construct($configuration, $debug);
  }

  public static function getSubscribedEvents(): array
  {
    return [
      HttpEventInterface::EVENT_AUSTRAL_HTTP_REQUEST_INITIALISE => 'onRequestInitialise',
      HttpEventInterface::EVENT_AUSTRAL_HTTP_CONTROLLER => 'onController',
    ];
  }

  public function onRequestInitialise(HttpEventInterface $httpEvent): void
  {
    if ($httpEvent instanceof ShopHttpEvent)
    {
      $httpEvent->getHttpRequest()?->setSecurityContext('shop');
    }
  }

  public function onController(HttpEventInterface $httpEvent): void
  {
    if (!$httpEvent instanceof ShopHttpEvent)
    {
      return;
    }
    $this->handler->setTemplateParameters(new ShopTemplateParameters());
    $this->handler->handlerMethod = $this->handler->getRequest()?->attributes->get('_handler_method');
    $this->handler->executeHandlerMethod();
    $httpEvent->setHandler($this->handler);
  }

  public function onRequest(HttpEventInterface $httpEvent): void
  {
  }

  public function onResponse(HttpEventInterface $httpEvent): void
  {
  }

  public function onException(HttpEventInterface $httpEvent): void
  {
  }
}
```

### 5. The controller

```php
<?php

declare(strict_types=1);

namespace App;

use Austral\HttpBundle\Controller\HttpController;
use Symfony\Component\HttpFoundation\Response;

/**
 * @extends HttpController<object>
 */
final class ShopController extends HttpController
{
  public function show(): Response
  {
    return $this->render((string) $this->templateParameters?->getPath(), $this->templateParameters?->getParameters() ?? []);
  }
}
```

### 6. The configuration

```yaml
# config/services.yaml
services:
    _defaults:
        autowire: true
        autoconfigure: true
        bind:
            $environment: '%kernel.environment%'

    App\ShopHandler:
        tags:
            - { name: kernel.reset, method: reset }
```

```yaml
# config/routes.yaml
shop_product:
    path: /shop/{reference}
    controller: App\ShopController::show
    defaults:
        _austral_http_event: App\ShopHttpEvent
        _handler_method: product
```

> The `kernel.reset` tag is important with FrankenPHP or a worker: without it, the data of a visitor stay in the handler for the next one.

`_handler_method` is a convention, read here by the subscriber. The bundle does not read it itself.

The `shop` context chosen in the subscriber can have its own [security](securite.md#different-rules-for-the-back-office-and-for-the-site) rules:

```yaml
austral_http:
    content_security_policy:
        shop:
            directives:
                img-src: ["'self'", 'https://cdn.example.com']
    compression_gzip:
        shop: false
```

## The steps

Constants of `Austral\HttpBundle\Event\Interfaces\HttpEventInterface`:

| Constant | When |
|-----------|--------|
| `EVENT_AUSTRAL_HTTP_REQUEST_INITIALISE` | As soon as the route is known. The time to choose the language or the security context |
| `EVENT_AUSTRAL_HTTP_REQUEST` | Next, before the controller is chosen |
| `EVENT_AUSTRAL_HTTP_CONTROLLER` | Before the controller is called, if it extends `HttpController` |
| `EVENT_AUSTRAL_HTTP_RESPONSE` | The response is ready, before its compression |
| `EVENT_AUSTRAL_HTTP_EXCEPTION` | An error occurred |
| `EVENT_AUSTRAL_HTTP_REQUEST_FINISH` | The request is finished |

The event gives access to:

| Method | Result |
|---------|----------|
| `getKernelEvent()` | The Symfony event of the moment: request, response, exception |
| `getHttpRequest()` | The state of the Austral request: language, compression, context |
| `setHandler()` | Hands the handler to the controller |

- All the subscribers receive the events of **every** family. Always check the class: `if ($httpEvent instanceof ShopHttpEvent)`.
- Sub-requests (`render(controller(…))`) dispatch nothing.
- The class given must implement `HttpEventInterface`, otherwise it is ignored without a message.

## The handler

| Method | Role |
|---------|------|
| `getRequest()`, `getSession()` | Read at each call, never kept |
| `getTemplateParameters()` | Data of the template |
| `generateUrl()`, `addFlash()`, `getTranslate()` | Symfony shortcuts |
| `createNotFoundException()`, `pageNotFound()` | 404 error: the first one creates it, the second one throws it |
| `setRedirectUrl()`, `setRedirectStatus()` | Remember a redirection (301 by default). Your subscriber has to do it |
| `isDevEnv()` | `true` in development |

A handler is shared between the requests. If you add properties to it, empty them:

```php
public function reset(): void
{
  parent::reset();
  $this->product = null;
}
```

## The data of the template

| Method | Role |
|---------|------|
| `setPath('shop/product.html.twig')` | Template to show |
| `addParameters('name', $value)` | Adds data. With `true` as 3rd argument, completes an existing array |
| `getParameter()`, `hasParameter()`, `removeParameters()` | Read, test, remove |
| `getParameters()` | All the data, plus `template.path` and `template.name` |
