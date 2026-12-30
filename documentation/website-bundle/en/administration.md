# The back office

[Contents](README.md)

With admin-bundle, everything appears by itself. The addresses assume that the back office is under `/austral-admin`.

## The modules

| Module | Address | Content |
|--------|---------|---------|
| Pages | `/pages-manage` | The tree of the pages |
| Config > Config | `/config/config` | The [variables](reglages-du-site.md#the-variables) |
| Config > Social networks | `/config/social-network` | The [accounts of the site](reglages-du-site.md#the-social-networks) |

The pages and the social networks have [one list per domain](../../domain-bundle/en/administration.md#one-list-per-domain). With a single domain, it opens directly.

The dashboard receives a "Create a page" button.

## The list of the pages

The homepage is at the top, then the pages as a tree, on four levels. The search is done on the name and the keyname.

Drag a page to change its order, or to place it under another one. A confirmation reminds you that the addresses of the page and of its subpages will change. The old ones are redirected.

You need the right to edit the pages. A homepage cannot be moved, and a page does not go under a page of another site.

## The form of a page

| Part | Content |
|--------|---------|
| Right column | Status, parent, template |
| General information | Name of the page, and H1 title if there is no hero banner |
| Presentation in the lists | Summary, image |
| Hero banner | H1 title, then [the hero banner](blocs-et-menus.md#the-hero-banner) |
| Your areas | One editor per [area](blocs-et-menus.md#the-areas-of-a-page) |
| Content | The blocks of the page |
| SEO | Added by [seo-bundle](../../seo-bundle/en/administration.md#in-the-form-of-an-entity) |

For `ROLE_ROOT` only:

| Field | Role |
|-------|------|
| Is home page | Makes the page the homepage of the site. Refused if the site already has one |
| Keyname | Left empty, it is created with the name and the identifier. A long name is shortened |
| Picto Austral | Icon of the page in the tree, such as `austral-picto-book` |
| Entity Extends | [Classes](etendre.md#a-recipe-under-a-page) placed under the page |

## From the site

With `<twig:Austral:QuickEdit/>` in the template of the site, a person who can edit a page changes its name, its H1 title and the [SEO of its address](../../seo-bundle/en/administration.md#from-the-site) without leaving the page. The path of the address does not follow the name. The installation is in [Edit from the site](../../admin-bundle/en/modifier-depuis-le-site.md).

## The rights

| Role | Allows |
|------|--------|
| `ROLE_PAGES_MANAGE` | See the pages. Required for the following ones |
| `ROLE_PAGES_MANAGE_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE`, `_CHANGE` | Create, edit and sort, duplicate, delete, change a value from the list |
| `ROLE_CONFIG_CONFIG`… | Manage the variables. In addition, `_DOWNLOAD` for the CSV export |
| `ROLE_CONFIG_SOCIAL_NETWORK`… | Manage the social networks |

The rows with "…" have the same endings as the pages. Create these roles in the database:

```bash
php bin/console austral:admin:roles
```

To choose an internal link or see a preview, an editor also needs the [roles of the editor](../../content-block-bundle/en/administration.md#the-modules).

> The rights are about the module, not about a page nor a domain.

## Change the modules

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        page:
            navigation: { position: 1 }
        config:
            children:
                config: { disabledActions: [delete] }
                social_network: { enabled: false }
```

The keys are `page`, `config/config` and `config/social_network`. All the options are in [admin-bundle](../../admin-bundle/en/modules.md#change-a-module-of-a-bundle).

Here, the "Delete" button of the variables is removed: nobody deletes a setting used by a page.

`truncate: true` adds the "Delete all" action to the pages. It deletes each page with its subpages.

To add a field to the form of a page, listen to `austral.admin.form.configure`: see [Extend](etendre.md#add-a-field-to-the-pages).
