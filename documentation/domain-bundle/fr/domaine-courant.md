# Le domaine de la requête

[Sommaire](README.md)

Le service `Austral\DomainBundle\Services\DomainsManagement` connaît les domaines activés. Injectez-le :

```php
public function __construct(private readonly DomainsManagement $domainsManagement)
{
}
```

## Lire un domaine

| Appel | Résultat |
|-------|----------|
| `getCurrentDomain()` | Domaine de la requête. Pour un domaine virtuel, son site |
| `getCurrentDomain(false)` | Le domaine visité, même virtuel |
| `getDomainMaster()` | Site principal |
| `getDomainById('italie')` | Par identifiant ou par clé, `null` si inconnu |
| `getDomainByIdOrMaster('italie')` | Pareil, avec le site principal si inconnu |
| `isMultiDomain()` | Vrai s'il y a plusieurs sites |

`getCurrentDomain()` donne `null` pour une adresse inconnue. Sans site en base, il donne un site principal créé en mémoire.

Le domaine est connu dès le début de la requête, avant le routeur : vos contrôleurs et la plupart des listeners peuvent le lire.

### Le site d'un domaine de langue

Sur `www.french-recipes.com`, le domaine courant est le domaine de langue, pas son site. Pour avoir le site :

```php
$domain = $this->domainsManagement->getCurrentDomain();
$site = $domain?->getIsTranslate() ? $domain->getMaster() : $domain;
```

## Dans Twig

Le bundle n'ajoute pas de variable. Déclarez le service une fois :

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

## La langue du domaine

Un domaine qui a une `language` la donne à la page, sans rien écrire. Sur `www.french-recipes.com`, tout est en anglais :

| Où | Valeur |
|----|--------|
| `app.request.locale`, `$request->getLocale()` | `en` |
| Traductions de Symfony | En anglais |
| `HttpRequest::getLanguage()` de http-bundle | `en` |

- Une route qui contient `{_locale}` garde sa propre langue.
- L'administration garde la langue de l'utilisateur.
- Un domaine sans `language` ne change rien : la page est dans la langue par défaut.

Un site a la même règle qu'un domaine de langue. Ne renseignez donc sa `language` que s'il n'a qu'une langue.

`$this->domainsManagement->getCurrentLanguage()` donne la langue du domaine, ou à défaut celle de la requête.

Pour choisir une autre langue, donnez `_locale` à la requête dans un listener de `kernel.request`, avec une priorité supérieure à 30 : le bundle la garde.

## Rediriger les domaines

`DomainRedirectResolver` dit si une requête doit être redirigée à cause de son hôte :

| Hôte | Réponse |
|------|---------|
| Domaine activé | Rien : la page s'affiche |
| Domaine avec `redirectUrl` | 301 vers cette adresse. Le chemin est ajouté avec `redirectWithUri` |
| Hôte inconnu | 301 vers le site principal, avec le chemin |
| Hôte inconnu, plusieurs domaines mais aucun site | 404 |
| Hôte inconnu, un domaine au plus et aucun site | Rien |

Les paramètres après `?` ne sont pas gardés. Une `redirectUrl` qui n'est pas une adresse `http` ou `https` complète est ignorée.

website-bundle applique ces règles aux pages du site. **Sans lui, rien n'est redirigé** : écrivez le listener.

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

> Ce listener agit sur toutes les routes, administration comprise. Enregistrez l'adresse que vous utilisez avant de l'activer, sinon vous serez redirigé vers le site principal.

## Créer une adresse vers un autre domaine

```php
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

$context = $this->router->getContext();
$italian = $this->domainsManagement->getRequestContextByDomainId('italie');
if (null !== $italian)
{
  $this->router->setContext($italian);
  $url = $this->router->generate('app_recipe_list', [], UrlGeneratorInterface::ABSOLUTE_URL); // https://www.cucina.it/recettes
  $this->router->setContext($context);
}
```

`$this->router` est un `Symfony\Component\Routing\RouterInterface`. La méthode donne `null` pour un domaine inconnu ou une redirection. Pour les objets qui ont une adresse dans seo-bundle, utilisez plutôt son générateur.

## Dans une commande

Il n'y a pas de requête, donc pas de domaine courant. Choisissez-le :

```php
$this->domainsManagement->setCurrentDomain($site);
```

## Le cache

Les domaines activés sont gardés dans le [cache des requêtes](../../cache-bundle/fr/requetes.md) de cache-bundle. Il est vidé quand un domaine est enregistré avec Doctrine.

Après une modification faite directement en SQL :

```bash
php bin/console austral:cache:rebuild --result
```

Les [rendus HTML](../../cache-bundle/fr/rendus.md) en cache sont séparés par domaine, sans rien faire.
