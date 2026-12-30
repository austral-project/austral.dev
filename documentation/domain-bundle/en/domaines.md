# Domains

[Contents](README.md)

## Choose the kind of domain

| Need | Kind | Settings |
|--------|-------|----------|
| A site, with its own pages | **Site** | `isMaster` |
| Another address of the same site: staging, local computer | **Virtual domain** | `isVirtual`, `master`, `domainEnv` |
| The same site in another language | **Language domain** | `isTranslate`, `master`, `language` |
| An old address to redirect | **Redirection** | `redirectUrl`, `redirectWithUri` |

`master` names the site to which the domain is attached.

Only the **enabled** domains (`isEnabled`) exist for the application. A new domain is disabled by default.

Example:

| Domain | Kind | Attached to |
|---------|-------|------------|
| `www.recettes.fr` | Site | |
| `preprod.recettes.fr` | Virtual, `preprod` environment | `www.recettes.fr` |
| `www.french-recipes.com` | Language `en` | `www.recettes.fr` |
| `www.cucina.it` | Site | |
| `ancien-site.fr` | Redirection to `https://www.recettes.fr` | |

## The main site

With several sites, the first one by **position** is the main site. It counts more than the others:

- the entities without a domain belong to it;
- an entity created without a domain is attached to it;
- an unknown address is redirected to it, when your site applies the [redirections](domaine-courant.md#redirect-the-domains).

A new domain takes the last position: the main site does not change. To change it, move the rows of the list in the back office.

In PHP, you can choose another place when you create it: `$domain->setPosition(0)` for the first one.

Without any site in the database, the bundle creates a main site in memory, with the identifier `master` and the visited address. An entity attached to `master` will belong to the real main site when it exists.

## The environments

A virtual domain gives the same content as its site. The current domain is then the site, not the virtual domain.

`domainEnv` says which environment it corresponds to. The choices of the record come from http-bundle:

```yaml
# config/packages/austral_http.yaml
austral_http:
    env:
        current: '%env(AUSTRAL_HTTP_ENV)%'
        list: [prod, preprod, local]
```

With [`AUSTRAL_HTTP_ENV=preprod`](../../http-bundle/en/README.md#the-environment-of-the-site), the addresses of [seo-bundle](seo.md#the-host-of-an-address) use `preprod.recettes.fr`. To read the domain of an environment yourself:

```php
$site->getDomainByEnv('preprod'); // preprod.recettes.fr, or the site if the environment does not exist
```

## The languages

There are two ways to have a site in several languages:

| Way | Domains |
|-------|----------|
| One address, several languages: `www.recettes.fr/en/…` | One site, without a `language` |
| One address per language | One site, and one language domain for each other language |

If the site has a single language, fill in its `language`.

```php
$site->getDomainTranslateByLanguage('en'); // www.french-recipes.com
$site->getDomainsTranslate();              // All of them, by language
```

The page takes [the language of the domain](domaine-courant.md#the-language-of-the-domain): `www.french-recipes.com` is shown in English.

## The fields

| Field | Role |
|-------|------|
| `name` | Name shown |
| `keyname` | Key, turned into lowercase with hyphens. Used in the code and in the addresses of the back office |
| `domain` | Host alone, in lowercase: `www.recettes.fr`, without `https://`, nor a port, nor a path |
| `scheme` | `https` by default, or `http` |
| `position` | Order |
| `onePage` | The site has a single page: with website-bundle, an address without a page shows the homepage |
| `logo`, `logoSecond`, `logoEmail`, `favicon`, `faviconSecond` | Images, to show like any [file field](../../entity-file-bundle/en/images.md). `logoEmail` is used by the [emails](administration.md#the-logo-of-the-emails) |
| `contactName`, `contactEmail`, `contactPhone`, `contactAddress`, `emailFrom` | [The contact details](#the-contact-details) |
| `configKeys` | Your free settings |

> The format of `domain` and the duplicates are [checked in the back office](administration.md#what-the-record-checks), not in PHP. With a mistake, the domain is never recognized. With two enabled domains on the same host, only one is used.

### The contact details

They are filled in in the record of a site. A language domain takes those of its master domain. They are used:

- in the [structured data](../../seo-bundle/en/donnees-structurees.md#the-variables-of-the-site): `%site.email%`, `%site.telephone%`, `%site.address%`;
- in all the emails, with [email-bundle](../../email-bundle/en/modeles.md#the-variables): `%domain.name%`, `%domain.email_from%`, `%domain.contact_name%`, `%domain.contact_email%`, `%domain.contact_phone%`, `%domain.contact_address%`.

A template whose sender is `%domain.email_from%` is therefore sent with the address of the site concerned. In a command, it is the main site.

### Your settings by domain

```php
$domain->setConfigKey('newsletter', true);
$domain->getConfigKey('newsletter', false); // false if the key does not exist
```

The keys `isIndex`, `isFollow`, `seoTitleSuffix` and `seoTitleSuffixHomepage` are reserved for [SEO](seo.md#the-seo-settings), and `maintenance` for [maintenance](../../http-bundle/en/maintenance.md).

## Create and change in PHP

Inject `Austral\DomainBundle\EntityManager\DomainEntityManager`. It is used like any [Austral entity manager](../../entity-bundle/en/entity-manager.md):

```php
$italian = $this->domains->create();
$italian->setName('Cucina')
  ->setKeyname('italy')
  ->setDomain('www.cucina.it')
  ->setLanguage('it')
  ->setIsMaster(true)
  ->setIsEnabled(true);
$this->domains->update($italian);
```

The database refuses a domain without a `keyname`. The back office fills it in with the name.

`setMaster(null)` detaches a domain from its site.

## Disable or delete

- **Disable**: the domain is no longer recognized, its entities stay in place.
- **Deleting a site** also deletes its virtual domains and its language domains. Its entities stay in the database with a domain that no longer exists: see [Unattached elements](elements-a-rattacher.md).
