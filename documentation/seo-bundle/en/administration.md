# In the back office

[Contents](README.md)

With admin-bundle, everything appears by itself. The addresses of this page assume that the back office is under `/austral-admin`.

## The Seo menu

| Module | Address | Content |
|--------|---------|---------|
| Urls | `/seo/url` | All the addresses, as a tree, one part per language or domain |
| Seo optimization | `/seo/seo` | Titles, descriptions and paths of many pages in a single form |
| Redirections | `/seo/redirection` | Automatic and manual [redirections](pages-et-liens.md#the-redirections) |
| Password lists | `/seo/password-list` | Passwords of the [protected pages](protection.md) |
| Structured data | `/seo/json-ld` | [JSON-LD](donnees-structurees.md) of the site |

An address is neither created nor deleted here: it follows its entity.

## In the form of an entity

An entity that has `#[UrlParameterObject]` receives:

- its **status**;
- an SEO part per language: preview of the Google result, path, title and description with a character counter, search engines, social networks, protection;
- a button to open each published page;
- the number of structured data of the page.

With several languages, the general status changes all the addresses at once. Each one also has its own.

> A person who edits the recipes also edits their status and their SEO: no role of the Seo menu is needed. Only the protection needs a separate role.

The counter is set in this way. It is advice, not a limit:

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    nb_characters:
        ref_title: 70
        ref_description: 150
```

## From the site

With the component `<twig:Austral:QuickEdit/>` of admin-bundle, a signed-in person [edits the page from the site](../../admin-bundle/en/modifier-depuis-le-site.md). For the address shown, and for it alone: status, title and description with the Google preview, search engines, protection.

They need the right to edit the entity. Without `ROLE_SEO_PROTECTION`, the protection is visible but cannot be changed.

## In the list of an entity

- A status column per language, which can be changed from the list.
- An "Url access" column, with a padlock for the protected pages.
- A filter by status.

These columns are added after yours.

## The SEO optimization

The page shows 100 addresses at a time, for one language and one type of page. Three tabs: titles and descriptions, paths, Google results. A single button saves all three.

A path changed here also creates its redirection.

> If a message mentions `max_input_vars`, nothing was saved: the PHP server limits the number of fields. Increase this value in `php.ini`, to 3000 for example.

## The rights

| Role | Allows |
|------|--------|
| `ROLE_SEO` | Open the Seo menu |
| `ROLE_SEO_URL` | See the addresses and the SEO optimization |
| `ROLE_SEO_URL_EDIT` | Edit them |
| `ROLE_SEO_URL_CHANGE` | Change a status from a list |
| `ROLE_SEO_REDIRECTION`… | Manage the redirections |
| `ROLE_SEO_PASSWORD_LIST`… | Manage the password lists |
| `ROLE_SEO_JSON_LD`… | Manage the structured data |
| `ROLE_SEO_PROTECTION` | Change the protection of a page |
| `ROLE_SEO_PROTECTED_ACCESS` | Open the protected pages, on the site |

An account [limited to some sites or languages](../../security-bundle/en/administration.md#a-team-by-site-or-by-language) only sees their addresses and their redirections.

The rows with "…" also have `_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE` and `_CHANGE`. The redirections also have `_TRUNCATE`.

```bash
php bin/console austral:admin:roles
```

> The command also creates the last two roles. The last one follows [`protection.role`](protection.md#who-opens-a-protected-page): after a change, run it again and give the new role to the groups. `ROLE_ROOT` has all the rights.

## Change the modules

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        seo:
            children:
                passwordList: { enabled: false }
```

The keys are `url`, `optimization`, `redirection`, `passwordList` and `jsonLd`.

> Without the `url` module, the statuses can no longer be changed from the lists, and the SEO optimization becomes read-only.

## The dashboard

It counts the published addresses and the others, and reminds you whether the site is open to search engines.
