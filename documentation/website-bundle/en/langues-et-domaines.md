# Languages and domains

[Contents](README.md)

| Your site | To do |
|------------|---------|
| One language, one domain | Nothing |
| Several languages, one domain: `/fr/…`, `/en/…` | [Put the language in the address](#several-languages-on-one-domain) |
| One domain per language | [Create a language domain](#one-domain-per-language) |
| Several sites | [Create one domain per site](#several-sites) |

## Several languages on one domain

1. Give the languages of the site and those of the content in the back office:

   ```yaml
   # config/packages/austral_seo.yaml
   austral_seo:
       languages: [fr, en]
   ```

   ```yaml
   # config/packages/austral_admin.yaml
   austral_admin:
       languages:
           content: [fr, en]
   ```

2. Add the language to the routes:

   ```yaml
   # config/routes.yaml
   app_root:
       path: /
       controller: Symfony\Bundle\FrameworkBundle\Controller\RedirectController::redirectAction
       defaults: { route: austral_website_homepage, _locale: fr }

   austral_website:
       resource: '@AustralWebsiteBundle/config/routes.yaml'
       prefix: /{_locale}
       trailing_slash_on_root: false
       requirements: { _locale: 'fr|en' }
   ```

The homepage is at `/fr` and `/en`. `/` redirects to `/fr`. The links, the sitemap and the `hreflang` tags follow.

Your own routes, such as `/search`, need the same prefix. A language missing from the list answers 404.

## Translate a page

In the back office, open the page and choose the language. "Create the translation" copies the texts, they remain to be translated.

The blocks of the reference language are copied to the new language, with their files: then translate them.

In PHP:

```php
$page->setCurrentLanguage('en');
$page->createNewTranslateByLanguage()->setName('Recipes');
$this->pages->update($page);
```

- The address in the new language is created when saving: `/en/recipes`.
- Also translate the parent pages: they give the start of the address.
- A page without a translation has no address in this language: it answers 404.

> Call `createNewTranslateByLanguage()` only once per language. Then, `setCurrentLanguage('en')` and `setName()` are enough. See [entity-translate-bundle](../../entity-translate-bundle/en/modifier.md).

### A link to the other language

```twig
{% for language in currentPage.languages|default([]) %}
  <a href="{{ path('austral_website_homepage', {_locale: language}) }}" hreflang="{{ language }}">{{ language|upper }}</a>
{% endfor %}
```

This example leads to the homepage of each language.

## One domain per language

Create a [language domain](../../domain-bundle/en/domaines.md#the-languages) attached to the site: `www.french-recipes.com`, language `en`. No route has to be changed.

| Content | On the language domain |
|---------|--------------------------|
| Pages | Those of the site, in the language of the domain |
| Social networks | Those of the site that have an address in this language |
| Variables | Their translation. [Be careful with the values by domain](#the-variables-by-domain) |
| Menus and libraries | Those of the domain, otherwise [those of the site](../../content-block-bundle/en/bibliotheques-et-navigations.md#with-several-domains) |

## Several sites

Create [one domain per site](../../domain-bundle/en/domaines.md), then create the addresses again:

```bash
php bin/console austral:domain:migrate
php bin/console austral:seo:generate
```

The **Pages** module then has one list per site. Each site has its homepage, its tree and its error pages.

- The pages already created go to the main site.
- The pages of "All the domains" appear on each site. The homepage cannot be one of them.
- Two sites can use the same page keyname.

In PHP, give the site before saving: `$page->setDomainId($site->getId())`.

> In your handler, your own queries are not filtered: [filter them by domain](../../domain-bundle/en/entites.md#filter-your-queries).

### The redirections between domains

The bundle applies the rules of [domain-bundle](../../domain-bundle/en/domaine-courant.md#redirect-the-domains) to the pages of the site: an old address or an unknown host leads to the right domain. There is no listener to write.

> As soon as a site exists in the database, an unknown host is redirected to it. On your computer, add a [virtual domain](../../domain-bundle/en/domaines.md#the-environments) for `localhost`, otherwise you are sent to the online site.

### A site with a single page

With "Has a single page?" in the record of the domain, an unknown address shows the homepage instead of a 404 error. The existing pages and the redirections come first.

## The variables by domain

Tick "Value for domains" in a [variable](reglages-du-site.md#the-variables): the form then has one part per domain, and the common value is no longer used.

| Empty field on | Result |
|----------------|----------|
| A language domain | The value of its site |
| Another site | An empty value. The common value does not replace it |

An unticked box is a value: it is not replaced.

These values **also** depend on the language. "Create the translation" copies them, with their images and their files: they remain to be translated.

> The value of the site is read in the language shown. For `www.french-recipes.com`, it is the one typed in the English version of the variable.

Create your domains before you type these values. Those typed without a domain do not follow the first domain created.

## Move pages after the deletion of a domain

The pages of a deleted domain are in [Unattached elements](../../domain-bundle/en/elements-a-rattacher.md). website-bundle adds its rules to it:

- only the pages at the top of each branch are listed, and their subpages follow them;
- a page whose parent is on another site is refused;
- a homepage is refused if the chosen site already has one, or to "All the domains";
- a keyname already taken receives a number, and a message says so.
