# Reference

[Contents](README.md)

## Configuration

All the keys, with their default values:

```yaml
# config/packages/austral_website.yaml
austral_website:
    handler: Austral\WebsiteBundle\Handler\WebsiteHandler   # App\Handler\WebsiteHandler with Flex
    draft_role: ROLE_ADMIN_ACCESS                           # null: nobody sees the drafts
    templates:
        default:
            path: '@AustralWebsite/page/page.html.twig'     # empty: give yours
            isChoice: true
    page_areas: []                                          # name: { label, containers, max, auto }
```

An area of `page_areas` has a name made of letters, digits, `_` and `-`, different from `master`. Its options are in [The areas of a page](blocs-et-menus.md#the-areas-of-a-page).

### Files

| Upload rule | Limit | Types |
|---------------|--------|-------|
| `page_image` | 10 MB | JPEG, PNG, GIF, SVG |
| `social_network_picto` | 2 MB | JPEG, PNG, GIF, SVG |

`social_network_picto` is also a square crop. Change these rules in [entity-file-bundle](../../entity-file-bundle/en/reference.md), under `austral_entity_file.uploads` and `austral_entity_file.cropper`.

### Your own entity classes

The entities are looked for in `App\Entity\Austral\WebsiteBundle`. For other classes, change these container parameters:

| Parameter | Class |
|-----------|--------|
| `austral.entity.page.class` | `Page` |
| `austral.entity.page_translate.class` | `PageTranslate` |
| `austral.entity.config.class` | `Config` |
| `austral.entity.config_translate.class` | `ConfigTranslate` |
| `austral.entity.config_value_by_domain.class` | `ConfigValueByDomain` |
| `austral.entity.social_network.class` | `SocialNetwork` |
| `austral.entity.social_network_translate.class` | `SocialNetworkTranslate` |

## Command

```bash
php bin/console austral:website:hero-banner
```

Creates the component of the hero banner if it does not exist. It only exists if an area accepts `hero-banner`. Also run `austral:seo:generate` to [create the addresses again](../../seo-bundle/en/reference.md#command).

## Routes

| Route | Address |
|-------|---------|
| `austral_website_homepage` | `/` |
| `austral_website_page` | `/{slug}`, except the paths that start with `_` |

Attributes to give to [your routes](affichage.md#one-more-page-print-step-result):

| Attribute | Role |
|----------|------|
| `_austral_http_event` | `Austral\WebsiteBundle\Event\WebsiteHttpEvent`: the route is part of the site |
| `_austral_page` | `true`: look for the page of `slug` |
| `_handler` | Alias or class of the handler |
| `_handler_method` | Method of the handler. `page` by default for a page |

## Twig

| Function | Role |
|----------|------|
| `austral_social_networks(context = null)` | [Social networks](reglages-du-site.md#the-social-networks) of the site. The context is a `UrlContext` of seo-bundle |

`austral_path()` and `<twig:Austral:SeoHead />` come from seo-bundle, `austral_content_block()` and `austral_navigation()` from content-block-bundle.

## Services

The classes are in `Austral\WebsiteBundle` and are injected in a constructor.

| Class | Public alias | Role |
|--------|--------------|------|
| `EntityManager\PageEntityManager` | `austral.entity_manager.page` | Pages |
| `EntityManager\ConfigEntityManager` | `austral.entity_manager.config` | Variables |
| `EntityManager\SocialNetworkEntityManager` | `austral.entity_manager.social_network` | Social networks |
| `Config\ConfigVariable` | `austral.website.config_variable` | Values of the variables |
| `Config\ConfigVariableReplacer` | | Replace the variables of a text |
| `SocialNetwork\SocialNetworks` | `austral.website.social_networks` | Social networks of a site: `links()` |
| `Configuration\WebsiteConfiguration` | `austral.website.config` | Configuration |
| `Template\TemplateParameters` | `austral.website.template` | Data of the template of the request |
| `Page\PageDomainIds` | | Domains whose pages belong to a site |
| `Page\PageKeynames` | | Free page keyname in a site |
| `Config\ConfigKeynames` | | Free variable key |
| `Bridge\Admin\HeroBannerFields` | | ["Hero banner" part](etendre.md#the-hero-banner-of-a-recipe) of a form |
| The default handler | `austral.website.handler` | |

### Repository of the pages

| Method of `PageRepository` | Result |
|-----------------------------|----------|
| `retrieveByKeyname($keyname)` | A page. Error if several sites have this keyname |
| `retrieveHomepage($domainIds)` | The homepage. `null`: whatever the domain |
| `selectByKeynames($keynames, $domainIds)` | The pages of these keynames |
| `selectByEntityExtends()` | The pages with an "Entity Extends" value |

## Events

| Name | When |
|-----|--------|
| `austral.event.http.website.request` | The page is prepared (priority 1024) |
| `austral.event.http.website.controller` | Before the controller |
| `austral.event.http.website.response` | The response is ready. The variables are replaced at priority 0 |
| `austral.event.http.website.exception` | Error. The error page is shown at priority 0 |
| `austral.event.config.variable.function.<name>` | [Calculated value](reglages-du-site.md#a-calculated-value) of a variable |

The first four are `WebsiteHttpEvent` events, the last one a `ConfigVariableFunctionEvent`.

## Service tag

| Tag | Interface | Automatic |
|-----|-----------|-------------|
| `austral_website.handler` | `Handler\WebsiteHandlerInterface` | Yes. Optional attribute: `alias` |

## Templates

To copy to `templates/bundles/AustralWebsiteBundle/`:

| Template | Content |
|----------|---------|
| `content-block/hero-banner/hero-banner.html.twig` | Hero banner |
| `error/error.html.twig` | Simple error page. Variables: `status_code`, `status_text`, `language` |
| `admin/page-picto/`, `admin/page-title/`, `admin/page-children/` | Columns of the list of the pages |

## Texts to translate

The bundle provides its texts in French and in English, in the `austral` domain. The only ones that a visitor sees:

| Key | Text |
|-----|-------|
| `error.fallback.title` | An error occurred |
| `error.fallback.message` | The page cannot be displayed (%code% %text%). Please try again later. |

It is up to you to write `choices.templates.<name>` for each of [your templates](pages.md#the-display-templates).

The `messages` domain also contains the months and the days: `month.full.jan`, `month.min.jan`, `day.full.monday`.

## Log

The errors shown by an error page are written in the `austral_website` channel: level `error` for a 4xx code, `critical` for the others.

## Common errors

| Problem | Cause |
|----------|-------|
| The page is blank | `templates.default` is not filled in: the template provided is empty |
| One of your routes answers 404, or shows a page | It is declared [after the import](README.md#2-the-routes) of the routes of the bundle |
| "The request has no template" | The route uses `WebsiteController` without `_austral_http_event` |
| The hero banner shows HTML code | [`{% set %}`](blocs-et-menus.md#the-hero-banner) written with `=` |
| No hero banner is offered in the `hero` area | The command `austral:website:hero-banner` was not run |
| A page exists and answers 404 | Draft, [without a translation](langues-et-domaines.md#translate-a-page), or address to create again with `austral:seo:generate` |
| A draft answers 404 despite the right role | The site does not [share the login](pages.md#drafts) of the back office |
| A redirection does not work | Its address starts with [a `_`](affichage.md#the-addresses-that-start-with-_) |
| `%telephone%` stays written | Unknown key, or route without `_austral_http_event` |
| `%telephone%` is empty | [Value by domain](langues-et-domaines.md#the-variables-by-domain) not filled in |
| A page cannot be deleted | It has [subpages](pages.md#delete-a-page) |

## Migrate from 3.1

Read `UPGRADE-4.0.md`, at the root of the bundle, before you create the migration. To remember:

- the controller of the project is no longer called: its code goes to the handler;
- `social-network-bundle` is replaced by this bundle, with the same tables;
- the tracking (`Tracking`), the style guide page and `/translation.js` are removed.
