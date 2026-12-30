# The back office

[Contents](README.md)

With admin-bundle, the bundle adds without any configuration:

- the "Domains" module, at the address `/austral-admin/domain`;
- one list per domain for the entities that have a single domain;
- the page [Unattached elements](elements-a-rattacher.md);
- on the dashboard, the number of domains when there are several sites.

## The record of a domain

| Field shown | Role |
|---------------|------|
| Enabled | Without it, the domain does not exist for the site |
| Name, Scheme, Domain, Env | [The fields](domaines.md#the-fields) of identification |
| Is master? | Makes the domain a **site** |
| Has a single page? | Site of one page |
| Is virtual? | Another address of a site, to choose in "Master domain" |
| Translated domain | Domain of a language of the site chosen in "Master domain" |
| Language | Code such as `fr` or `en` |
| Logos | Logo, second logo, favicon, second favicon, logo of the emails |
| Contact | Name, email, phone, address, and sender of the emails. See [The contact details](domaines.md#the-contact-details) |
| Site under maintenance | Visitors see a [waiting page](../../http-bundle/en/maintenance.md), not the users signed in to the back office |
| API (headless front-end) | The address to call when a content changes, and its key, with [api-bundle](../../api-bundle/en/previsualisation-et-webhook.md#be-told-about-a-change) |
| Search engines, suffixes | [SEO settings](seo.md#the-seo-settings) |
| Redirections | Destination address, and whether the path is kept |

The key (`keyname`) is only visible to `ROLE_ROOT`. Left empty, it is created from the name.

A new domain is placed at the end of the list. The first site is the [main site](domaines.md#the-main-site): move the rows to change it.

### The logo of the emails

With design-bundle, the name of the site and its "Logo of the emails" appear in the [email layouts](../../design-bundle/en/emails.md): those of the back office, and those of email-bundle. Use a PNG or a JPEG, because many mail applications do not show SVG.

- A language domain uses the name and the logo of its site.
- A command has no domain: the main site is used.
- Without a logo here, the one of `austral_design.email.brand` is used.

### What the record checks

| Field | Rule |
|-------|-------|
| Domain | The host alone, without `https://`, nor a port, nor a path. It is saved in lowercase |
| Domain | No other domain has the same host, even a disabled one |
| Emails of the contact and of the sender | Valid addresses |
| Master domain | Required for a virtual domain or a language, and different from the domain itself |

For a domain that is neither virtual nor a language, an empty master domain removes the old one.

### Duplicate a domain

The copy is disabled, without a host or a key, and placed at the end. Give it its host in its record, then enable it. The virtual domains and the languages remain attached to the original.

In the list, a domain without a host cannot be enabled, and a domain without a master domain cannot become virtual.

## One list per domain

A module whose entity has `#[DomainFilter(autoDomainId: true)]` changes shape, without anything to write:

| Address | Content |
|---------|---------|
| `/austral-admin/recipes` | One tile per domain |
| `/austral-admin/recipes/france` | The recipes of this domain |
| `/austral-admin/recipes/france/new` | A new recipe, attached to this domain |
| `/austral-admin/recipes/for-all-domains` | The recipes of all the domains |

- There is one tile per site and per language domain. The virtual domains and the redirections have none.
- "All the domains" needs `forAllDomainEnabled: true` and at least two domains.
- With a single domain, the list opens directly.
- The address contains the key of the domain, or its identifier if the key is not suitable or is already taken.
- The list of the main site also shows the entities without a domain.

Changing the key of a domain therefore changes these addresses.

The navigations and the libraries of content-block-bundle also have [one list per domain](../../content-block-bundle/en/bibliotheques-et-navigations.md#choose-the-domain-in-the-back-office), without an attribute to write.

## The roles

| Role | Allows |
|------|--------|
| `ROLE_DOMAIN` | See the list. Required for the following ones |
| `ROLE_DOMAIN_CREATE`, `ROLE_DOMAIN_EDIT`, `ROLE_DOMAIN_DUPLICATE`, `ROLE_DOMAIN_DELETE` | Add, edit and sort, duplicate, delete |
| `ROLE_DOMAIN_CHANGE` | Change a switch from the list |
| `ROLE_DOMAIN_UNATTACHED` | See the unattached elements |
| `ROLE_DOMAIN_UNATTACHED_REASSIGN` | Attach them |

`php bin/console austral:admin:roles` creates these roles in the database.

Without `ROLE_ROOT`, a person only sees and edits the **sites**. The virtual domains, the languages and the redirections are hidden from them.

> The roles are about the module, not about a domain. Without the limit below, a person who edits the recipes edits them on all the domains.

## One team per site

With security-bundle and several sites, the record of a group has a "Domains" field. Its members only work on these sites and their languages:

- the lists, the forms, the trash, the activity log and the connected AI only show their content; the others answer 404;
- the fields that choose an entity and the internal links only offer their content, and that of all the domains;
- they do not edit the content shared by all the domains;
- with a single site, they have nothing to choose: what they create belongs to it.

An account without a limited group has all the sites, like a root account. The rules between several groups are in [security-bundle](../../security-bundle/en/administration.md#a-team-by-site-or-by-language).

For your own queries, outside the modules:

```php
use Austral\DomainBundle\Scope\DomainScopeFilter;

$this->domainScopeFilter->restrict($queryBuilder, 'recipe', Recipe::class);
```

Nothing changes for an account that is not limited.

## Change or disable the module

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        domain: { enabled: false }
```

The contact details are not in the record. To add them, extend the class of the bundle:

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\DomainBundle\Bridge\Admin\DomainAdmin as BaseDomainAdmin;
use Austral\FormBundle\Field\TextField;

final class DomainAdmin extends BaseDomainAdmin
{
  public function configureFormMapper(FormAdminEvent $event): void
  {
    parent::configureFormMapper($event);
    $event->getMapper()->addFieldset('contact', 'fieldset.contact')
      ->add(TextField::create('contactEmail'))
      ->add(TextField::create('contactPhone'))
      ->add(TextField::create('contactAddress'));
  }
}
```

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        domain: { class: App\Admin\DomainAdmin }
```

And the texts, in the translation domain `austral`:

```yaml
# translations/austral.en.yaml
fieldset:
  contact: Contact details
fields:
  contactEmail:
    entitled: Email
  contactPhone:
    entitled: Phone
  contactAddress:
    entitled: Adresse
```
