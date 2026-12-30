# The domain of the request

[Contents](README.md)

The service `Austral\DomainBundle\Services\DomainsManagement` knows the enabled domains. Inject it:

```php
public function __construct(private readonly DomainsManagement $domainsManagement)
{
}
```

## Read a domain

| Call | Result |
|-------|----------|
| `getCurrentDomain()` | Domain of the request. For a virtual domain, its site |
| `getCurrentDomain(false)` | The visited domain, even a virtual one |
| `getDomainMaster()` | Main site |
| `getDomainById('italy')` | By identifier or by key, `null` if unknown |
| `getDomainByIdOrMaster('italy')` | The same, with the main site if unknown |
| `isMultiDomain()` | True if there are several sites |

`getCurrentDomain()` gives `null` for an unknown address. Without a site in the database, it gives a main site created in memory.

The domain is known from the very start of the request, before the router: your controllers and most of the listeners can read it.

### The site of a language domain

On `www.french-recipes.com`, the current domain is the language domain, not its site. To get the site:

```php
$domain = $this->domainsManagement->getCurrentDomain();
$site = $domain?->getIsTranslate() ? $domain->getMaster() : $domain;
```

## In Twig

The bundle does not add a variable. Declare the service once:

```yaml
# config/packages/twig.yaml
twig:
    globals:
        domains: '@austral.domain.management'
```

```twig
{% set domain = domains.currentDomain %}
{% if domain and domain.logo %}
  <img src="{{ image(domain, 'logo') }}" alt="{{ domain.name }}">
{% endif %}
```

## The language of the domain

A domain that has a `language` gives it to the page, without anything to write. On `www.french-recipes.com`, everything is in English:

| Where | Value |
|----|--------|
| `app.request.locale`, `$request->getLocale()` | `en` |
| Translations of Symfony | In English |
| `HttpRequest::getLanguage()` of http-bundle | `en` |

- A route that contains `{_locale}` keeps its own language.
- The back office keeps the language of the user.
- A domain without a `language` changes nothing: the page is in the default language.

A site has the same rule as a language domain. So only fill in its `language` if it has a single language.

`$this->domainsManagement->getCurrentLanguage()` gives the language of the domain, or failing that the one of the request.

To choose another language, give `_locale` to the request in a `kernel.request` listener, with a priority higher than 30: the bundle keeps it.

## Redirect the domains

`DomainRedirectResolver` says whether a request must be redirected because of its host:

| Host | Answer |
|------|---------|
| Enabled domain | Nothing: the page is shown |
| Domain with `redirectUrl` | 301 to this address. The path is added with `redirectWithUri` |
| Unknown host | 301 to the main site, with the path |
| Unknown host, several domains but no site | 404 |
| Unknown host, one domain at most and no site | Nothing |

The parameters after `?` are not kept. A `redirectUrl` that is not a complete `http` or `https` address is ignored.

website-bundle applies these rules to the pages of the site. **Without it, nothing is redirected**: write the listener.

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\DomainBundle\Services\DomainRedirectResolver;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[AsEventListener(priority: 35)]
final class DomainRedirectListener
{
  public function __construct(private readonly DomainRedirectResolver $domainRedirectResolver)
  {
  }

  public function __invoke(RequestEvent $event): void
  {
    $redirect = $event->isMainRequest() ? $this->domainRedirectResolver->resolve($event->getRequest()) : null;
    if (null === $redirect)
    {
      return;
    }
    if ($redirect->isNotFound())
    {
      throw new NotFoundHttpException('Unknown domain.');
    }
    $event->setResponse(new RedirectResponse($redirect->url, $redirect->statusCode));
  }
}
```

> This listener acts on all the routes, back office included. Save the address you use before you enable it, otherwise you will be redirected to the main site.

## Create an address to another domain

```php
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

$context = $this->router->getContext();
$italian = $this->domainsManagement->getRequestContextByDomainId('italy');
if (null !== $italian)
{
  $this->router->setContext($italian);
  $url = $this->router->generate('app_recipe_list', [], UrlGeneratorInterface::ABSOLUTE_URL); // https://www.cucina.it/recipes
  $this->router->setContext($context);
}
```

`$this->router` is a `Symfony\Component\Routing\RouterInterface`. The method gives `null` for an unknown domain or a redirection. For the objects that have an address in seo-bundle, rather use its generator.

## In a command

There is no request, therefore no current domain. Choose it:

```php
$this->domainsManagement->setCurrentDomain($site);
```

## The cache

The enabled domains are kept in the [query cache](../../cache-bundle/en/requetes.md) of cache-bundle. It is cleared when a domain is saved with Doctrine.

After a change made directly in SQL:

```bash
php bin/console austral:cache:rebuild --result
```

The cached [HTML renders](../../cache-bundle/en/rendus.md) are separated by domain, without anything to do.
