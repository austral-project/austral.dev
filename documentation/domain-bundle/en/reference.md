# Reference

[Contents](README.md)

## Configuration

```yaml
# config/packages/austral_domain.yaml
austral_domain:
    cache: true     # keeps the enabled domains in the query cache of cache-bundle
```

The cache also needs `austral_cache.enabled`, active by default.

| Container parameter | Default |
|------------------------|------------|
| `austral.entity.domain.class` | `App\Entity\Austral\DomainBundle\Domain` |

## Services

| Public alias | Class (`Austral\DomainBundle\…`) | Role |
|--------------|-----------------------------------|------|
| `austral.domain.management` | `Services\DomainsManagement` | Read the domains |
| `austral.domain.redirect_resolver` | `Services\DomainRedirectResolver` | Know whether to redirect |
| `austral.entity_manager.domain` | `EntityManager\DomainEntityManager` | Create and change the domains |

The classes are injected in a constructor. Two others are injected without having an alias: `Services\DomainAttachment` and `Services\DomainReassignment`.

## `DomainsManagement`

| Method | Result |
|---------|----------|
| `getCurrentDomain($withoutVirtual = true)` | Domain of the request, or `null` |
| `setCurrentDomain($domain)` | Choose it, in a command |
| `getCurrentLanguage()` | Language of the domain, otherwise the one of the request |
| `getDomainMaster()` | Main site |
| `getDomainById($id)`, `getDomainByIdOrMaster($id)` | By identifier or key. Without an argument: the current domain |
| `getDomainByKeyname($keyname)`, `getDomainIdByKeyname($keyname)` | By key |
| `resolveDomainId($id)` | Identifier from a key, from `master` or from `current` |
| `getDomains()` | Enabled domains, by host |
| `getDomainsWithoutVirtual()` | Sites and languages, without the virtual ones nor the redirections, by identifier |
| `getDomainForAll()` | `for-all-domains` domain, created in memory |
| `isMultiDomain()` | Several sites |
| `getFilterDomainId()`, `getFilterDomain()`, `setFilterDomainId($id)` | [Filter domain](entites.md#the-automatic-attachment) |
| `withFilterDomainId($id, $callback)` | Change it during a function |
| `getRequestContextByDomainId($id)` | To [create an address](domaine-courant.md#create-an-address-to-another-domain) |
| `refresh()` | Read the domains again |

`resolveDomainId('current')` gives the main site when there is no current domain.

## `#[DomainFilter]`

| Option | Default | Role |
|--------|------------|------|
| `autoDomainId` | `false` | A single domain, in `domainId` |
| `forAllDomainEnabled` | `false` | Can belong to all the domains |
| `autoAttachement` | `true` | Automatic attachment, with `autoDomainId` |

## Command

| Command | Role |
|----------|------|
| `austral:domain:migrate` | Gives the main site to the entities without a domain |
| `austral:domain:migrate --force` | Gives it to **all** the entities, after a confirmation |
| `austral:domain:migrate --force --no-interaction` | The same, without a confirmation, for a script |

## Events

| Name | Object received |
|-----|------------|
| `austral.domain.unattached` | `Event\DomainUnattachedEvent` |
| `austral.domain.reassign` | `Event\DomainReassignEvent` |
| `austral.domain.reassign.apply` | `Event\DomainReassignEvent` |

See [The events](elements-a-rattacher.md#the-events).

## Order of execution

| Symfony event | Priority | Action |
|-------------------|----------|--------|
| `kernel.request` | 40 | Domain of the request |
| `kernel.request` | 20 | [Language of the domain](domaine-courant.md#the-language-of-the-domain), given to the request |

## Routes of the back office

| Address | Page |
|---------|------|
| `/austral-admin/domain` | Domains |
| `/austral-admin/domain/unattached` | Unattached elements |

The bundle adds no route to the site, nor any Twig function.

## Templates and texts

| Template | Content |
|----------|---------|
| `@AustralDomain/admin/unattached/unattached.html.twig` | Page of the unattached elements |
| `@AustralDomain/admin/unattached-dashboard/unattached-dashboard.html.twig` | Alert of the dashboard |

To change one, copy it to `templates/bundles/AustralDomainBundle/`, with the same folders.

The texts are provided in French and in English, in the translation domain `austral`. The error messages of the record of a domain are in the `validators` domain.

## Common errors

| Symptom | Cause |
|----------|-------|
| `getCurrentDomain()` gives `null` | Disabled domain, or `domain` written with `https://`, a port or capital letters |
| The main site is not the right one | [Order of the domains](domaines.md#the-main-site) |
| The site shows the entities of all the domains | The query [is not filtered](entites.md#filter-your-queries) |
| An entity created on one site appears on another | [Automatic attachment](entites.md#the-automatic-attachment) to the main site |
| The English domain is shown in French | Empty `language`, or [route with `{_locale}`](domaine-courant.md#the-language-of-the-domain) |
| An old address is not redirected | [Redirection listener](domaine-courant.md#redirect-the-domains) missing, without website-bundle |
| A change in SQL is not seen | [Cache](domaine-courant.md#the-cache) to rebuild |
| The record of a domain is refused | [Host incorrect or already taken](administration.md#what-the-record-checks), or master domain missing |
| A domain cannot be enabled in the list | It has no host: it is a [copy](administration.md#duplicate-a-domain) |

## Migrate from 3.1

The domains were in http-bundle. The table `austral_http_domain` does not change. To remember:

- the service `austral.http.domains.management` is now named `austral.domain.management`;
- `getReelDomainId()` becomes `resolveDomainId()`, and `getEnabledDomainWithoutVirtual()` becomes `isMultiDomain()`;
- the lists by domain of the back office use the key of the domain, no longer its host;
- the `language` of a domain applies to the page: remove your listener if you had one.

The complete list is in the `UPGRADE-4.0.md` file of the repository.
