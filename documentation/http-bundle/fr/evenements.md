# Les événements HTTP

[Sommaire](README.md)

> Cette page s'adresse à ceux qui veulent préparer toute une famille de pages, comme le font admin-bundle et website-bundle. Pour une page ordinaire, un contrôleur Symfony suffit.

## L'idée

Une route annonce à quelle famille elle appartient, avec l'attribut `_austral_http_event`. Le bundle émet alors des événements à chaque étape de la requête, et vous y répondez dans un **subscriber**.

```
requête → subscriber → handler (prépare les données) → contrôleur (affiche) → réponse
```

| Classe | Rôle |
|--------|------|
| `HttpEvent` | L'étiquette de la famille |
| `HttpEventSubscriber` | Réagit aux étapes |
| `HttpHandler` | Contient le code métier |
| `HttpTemplateParametersParameters` | Transporte le template et ses données |
| `HttpController` | Affiche le résultat |

## Exemple : les pages d'une boutique

### 1. L'événement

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

### 2. Le handler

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

### 3. Les données du template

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

### 4. Le subscriber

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

### 5. Le contrôleur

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

### 6. La configuration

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

> Le tag `kernel.reset` est important avec FrankenPHP ou un worker : sans lui, les données d'un visiteur restent dans le handler pour le suivant.

`_handler_method` est une convention, lue ici par le subscriber. Le bundle ne la lit pas lui-même.

Le contexte `shop` choisi dans le subscriber peut avoir ses propres règles de [sécurité](securite.md#des-règles-différentes-pour-ladmin-et-pour-le-site) :

```yaml
austral_http:
    content_security_policy:
        shop:
            directives:
                img-src: ["'self'", 'https://cdn.exemple.fr']
    compression_gzip:
        shop: false
```

## Les étapes

Constantes de `Austral\HttpBundle\Event\Interfaces\HttpEventInterface` :

| Constante | Moment |
|-----------|--------|
| `EVENT_AUSTRAL_HTTP_REQUEST_INITIALISE` | Dès que la route est connue. Le moment pour choisir la langue ou le contexte de sécurité |
| `EVENT_AUSTRAL_HTTP_REQUEST` | Ensuite, avant le choix du contrôleur |
| `EVENT_AUSTRAL_HTTP_CONTROLLER` | Avant l'appel du contrôleur, s'il étend `HttpController` |
| `EVENT_AUSTRAL_HTTP_RESPONSE` | La réponse est prête, avant sa compression |
| `EVENT_AUSTRAL_HTTP_EXCEPTION` | Une erreur est survenue |
| `EVENT_AUSTRAL_HTTP_REQUEST_FINISH` | La requête est terminée |

L'événement donne accès à :

| Méthode | Résultat |
|---------|----------|
| `getKernelEvent()` | L'événement Symfony du moment : requête, réponse, exception |
| `getHttpRequest()` | L'état de la requête Austral : langue, compression, contexte |
| `setHandler()` | Confie le handler au contrôleur |

- Tous les subscribers reçoivent les événements de **toutes** les familles. Vérifiez toujours la classe : `if ($httpEvent instanceof ShopHttpEvent)`.
- Les sous-requêtes (`render(controller(…))`) n'émettent rien.
- La classe donnée doit implémenter `HttpEventInterface`, sinon elle est ignorée sans message.

## Le handler

| Méthode | Rôle |
|---------|------|
| `getRequest()`, `getSession()` | Lues à chaque appel, jamais gardées |
| `getTemplateParameters()` | Données du template |
| `generateUrl()`, `addFlash()`, `getTranslate()` | Raccourcis Symfony |
| `createNotFoundException()`, `pageNotFound()` | Erreur 404 : la première la crée, la seconde la lance |
| `setRedirectUrl()`, `setRedirectStatus()` | Mémorisent une redirection (301 par défaut). C'est à votre subscriber de la faire |
| `isDevEnv()` | `true` en développement |

Un handler est partagé entre les requêtes. Si vous lui ajoutez des propriétés, videz-les :

```php
public function reset(): void
{
  parent::reset();
  $this->product = null;
}
```

## Les données du template

| Méthode | Rôle |
|---------|------|
| `setPath('shop/product.html.twig')` | Template à afficher |
| `addParameters('nom', $valeur)` | Ajoute une donnée. Avec `true` en 3e argument, complète un tableau existant |
| `getParameter()`, `hasParameter()`, `removeParameters()` | Lire, tester, retirer |
| `getParameters()` | Toutes les données, plus `template.path` et `template.name` |
