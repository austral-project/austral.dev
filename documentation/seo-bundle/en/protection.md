# Protected pages

[Contents](README.md)

An address is **public** or **protected**. The protection is set per address: a page can be protected in French and public in English.

## Who opens a protected page

| Setting | Opened by |
|---------|-------------|
| Protected, with a password list | The visitors who have a password of the list, and the users who have the role |
| Protected, without a list | Only the users who have the role |

The role is `ROLE_SEO_PROTECTED_ACCESS`, or the one of `protection.role`. The command `austral:admin:roles` creates it, and you give it in the form of a group. `ROLE_ROOT` opens everything.

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    protection:
        role: ROLE_SEO_PROTECTED_ACCESS
        session_ttl: 3600       # duration of a password in seconds, 0: the whole session
```

**The pages below are protected too**, with the same lists. A page that has its own protection keeps its own lists. Protecting the homepage only protects the homepage.

A protected page is `noindex`, without JSON-LD, absent from the sitemap and from the search. Its response is never kept by a shared cache.

## Protect a page

In the back office:

1. **Seo > Password lists**: create a list and its passwords.
2. In the form of the page, **Protection** part: choose "Protected", then the list.

In PHP:

```php
use App\Entity\Austral\SeoBundle\Password;
use App\Entity\Austral\SeoBundle\PasswordList;
use Austral\SeoBundle\Enum\UrlAccess;

$list = (new PasswordList())->setName('Presse');
$list->addPassword((new Password())->setLabel('Printemps')->setPlainPassword($plainPassword));
$entityManager->persist($list);

$urlParameter->setAccess(UrlAccess::Protected)->addPasswordList($list);
$entityManager->flush();
```

- Only the fingerprint of the password is saved: it cannot be read again.
- Each password can be disabled, or expires with `setExpiresAt()`. The visitors who were using it lose the access at the next request.
- A password opens all the pages that use its list.

## What the application needs

| Need | Without it |
|--------|----------|
| The address given to the request [before the controller](pages-et-liens.md#the-page-of-an-address) | The page opens to everyone |
| `framework.session` | No password is accepted |
| `framework.csrf_protection` | The form answers 400 |
| A firewall that covers the pages of the site | The role is not recognized |

The form is shown at the address of the page, with the 403 code. A page without a list throws an `AccessDeniedException`: the firewall sends to the login, or answers 401 or 403.

### On a site in several languages

There is nothing to set. The route `/austral-seo/unlock` is used for all the languages: after the password, the visitor comes back to their page, in their language.

A route of the same name with the language, `/{_locale}/austral-seo/unlock`, works too.

> The password is checked on the host of the page. A page of another domain answers 404.

## Change the form

Copy the template to `templates/bundles/AustralSeoBundle/protection/unlock.html.twig` to give it the style of the site:

```twig
{% extends 'base.html.twig' %}
{% trans_default_domain 'austral' %}

{% block body %}
  <h1>{{ 'protection.title'|trans }}</h1>
  {% for error in errors %}
    <p role="alert">{{ error|trans }}</p>
  {% endfor %}
  <form method="post" action="{{ action }}">
    <input type="hidden" name="_token" value="{{ csrf_token }}">
    <input type="hidden" name="url_parameter" value="{{ url_parameter.id }}">
    <label for="password">{{ 'protection.fields.password'|trans }}</label>
    <input type="password" id="password" name="password" required>
    <button type="submit">{{ 'protection.actions.unlock'|trans }}</button>
  </form>
{% endblock %}
```

Keep the names of the three fields. Do not show the title of the page: it is protected.

## The attempts

| Limit | Default | Counts |
|--------|------------|--------|
| `austral_seo_unlock` | 5 per minute | All the attempts of an IP address |
| `austral_seo_unlock_url` | 20 per minute | The refused passwords of a page |

```yaml
# config/packages/rate_limiter.yaml
framework:
    rate_limiter:
        austral_seo_unlock: { policy: sliding_window, limit: 10, interval: '5 minutes' }
```

> Behind a proxy, fill in `framework.trusted_proxies`. Otherwise all the visitors have the same IP address, and block each other.

## The private files

A field made [private](../../entity-file-bundle/en/fichiers-prives.md) follows the protection of the page:

| Private file | Open to |
|---------------|----------|
| Of an entity whose page is protected | Those who open the page |
| Of an entity whose page is public | Nobody else: the role of entity-file-bundle is still needed |
| Of a content block, on a public page | Everyone |
| Of a content block, on a protected page | Those who open the page |

- An unpublished page opens no file.
- A file shown by several objects opens as soon as one of them opens it.
- To say which object shows a file, listen to [`FileOwnerEvent`](../../entity-file-bundle/en/fichiers-prives.md#file-shown-by-another-object).

> A **public** field remains accessible through its address, even if the page is protected.
