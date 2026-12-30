# Addresses and SEO

[Contents](README.md)

With seo-bundle, each object has one address per site and per language. domain-bundle gives it the list of the sites and of the languages, without any configuration.

> After you create the **first** domain, create the addresses again: `php bin/console austral:seo:generate`. The old ones are not linked to any domain.

## Which addresses

Each pair of a site and a language is called a **context**.

| Domain | Contexts |
|---------|-----------|
| Site with a `language` | One, in this language |
| Site without a `language` | One per language of `austral_seo.languages` |
| Language domain | One more for its site, in its language |
| Virtual domain | Those of its site |
| Redirection, or domain of no kind | None |

Example, with `austral_seo.languages: [fr, es]`:

| Context | Address |
|----------|---------|
| France (FR) | `https://www.recettes.fr` |
| France (ES) | `https://www.recettes.fr` |
| France (EN) | `https://www.french-recipes.com` |
| Cucina | `https://www.cucina.it` |

These names appear in the back office of seo-bundle. With a single site, only the language is shown.

> An enabled domain that is neither a site, nor virtual, nor a language has no context: the objects attached to it have no address.

## The addresses of an object

| Object | Addresses |
|-------|----------|
| Without `#[DomainFilter]`, or of all the domains | On all the sites, in all the languages |
| Of a site | In all the languages of this site |
| Of a language domain | In this language only |
| Of several domains | Those of each one |
| Without a domain | Those of the main site |

The **parent** of an object must have an address everywhere the object has one:

- a page of Cucina cannot be under a page of France;
- a page of a site can be under a page of all the domains;
- the opposite is refused, with an error in the form.

## The host of an address

The host follows the [environment](domaines.md#the-environments):

1. the domain itself, if it belongs to the current environment;
2. otherwise, its virtual domain of this environment;
3. otherwise, the domain itself.

With `AUSTRAL_HTTP_ENV=preprod`, the pages of France are therefore on `preprod.recettes.fr`. Those of Cucina stay on `www.cucina.it` as long as this site has no staging domain.

A language domain needs its **own** virtual domain, attached to it and not to the site.

## The SEO settings

| Setting of the record | Key | Default in seo-bundle |
|---------------------|-----|----------------------------|
| Indexed | `isIndex` | `austral_seo.defaults.index` |
| Followed | `isFollow` | `austral_seo.defaults.follow` |
| Suffix of the title of the pages | `seoTitleSuffix` | `austral_seo.defaults.title_suffix` |
| Suffix of the title of the homepage | `seoTitleSuffixHomepage` | `austral_seo.defaults.title_suffix_homepage` |

A language domain uses its value, then the one of its site, then the one of seo-bundle. For "Indexed" and "Followed", its record offers "Same as the master domain".

A language domain cannot clear the suffix of its site: an empty field takes the one of the site.

## The structured data

The site fills in variables that can be used in the JSON-LD of seo-bundle:

| Variable | Field of the site |
|----------|---------------|
| `%site.name%` | `name` |
| `%site.logo%` | `logo`, as a complete address |
| `%site.email%` | `contactEmail` |
| `%site.telephone%` | `contactPhone` |
| `%site.address%` | `contactAddress` |

- A language domain gives the values of its site.
- An empty field leaves room for the values of website-bundle or of seo-bundle.
- The contact details are not in the record of a domain: [add them](administration.md#change-or-disable-the-module), or fill them in in PHP.

## Provide your own contexts

> Section for the authors of bundles and themes.

`DomainUrlContextProvider` replaces the service of seo-bundle behind `Austral\SeoBundle\Context\UrlContextProviderInterface`. For your own, make the interface point to your class:

```yaml
# config/services.yaml
services:
    Austral\SeoBundle\Context\UrlContextProviderInterface:
        alias: App\Seo\RecipeUrlContextProvider
```

A direct alias to `SingleSiteUrlContextProvider` is replaced with the one of domain-bundle. To keep a single domain, point to a class of your own that extends it.
