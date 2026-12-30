# Reference

[Contents](README.md)

## Configuration

All the keys, with their default values:

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    languages: []                           # framework.default_locale if empty
    defaults:
        index: true
        follow: true
        title_suffix: ~
        title_suffix_homepage: ~
    routes:
        page: austral_website_page          # must have the slug parameter
        homepage: austral_website_homepage
    redirection:
        auto: true
        allowed_domains: []
    protection:
        role: ROLE_SEO_PROTECTED_ACCESS
        session_ttl: 0                      # seconds, 0: the whole session
    robots:
        rules: []                           # user_agent, allow, disallow
        ai_profile: open                    # open, cited or closed
    json_ld:
        types: {}                           # key of a type: false to disable it
    nb_characters:
        ref_title: 70
        ref_description: 150
```

The bundle also adds `framework.rate_limiter.austral_seo_unlock` and `austral_seo_unlock_url`: see [The attempts](protection.md#the-attempts).

### Your own entity classes

The entities are looked for in `App\Entity\Austral\SeoBundle`. For other classes, change these container parameters:

| Parameter | Table of the provided model |
|-----------|------------------------|
| `austral.entity.url_parameter.class` | `austral_seo_url_parameter` |
| `austral.entity.redirection.class` | `austral_seo_redirection` |
| `austral.entity.password_list.class` | `austral_seo_password_list` |
| `austral.entity.password.class` | `austral_seo_password` |
| `austral.entity.json_ld_mapping.class` | `austral_seo_json_ld_mapping` |
| `austral.entity.json_ld_mapping_translate.class` | `austral_seo_json_ld_mapping_translate` |
| `austral.entity.json_ld_mapping_object.class` | `austral_seo_json_ld_mapping_object` |

## Command

```bash
php bin/console austral:seo:generate
php bin/console austral:seo:generate --context=default_fr
```

Creates the missing addresses and recalculates the others, as when saving. It never deletes any.

`--context` (`-c`) limits it to one context: `default_<language>` on a simple site, `domain-<identifier>_<language>` with domain-bundle.

## Routes

| Route | Address | Method |
|-------|---------|---------|
| `austral_seo_sitemap` | `/sitemap.xml` | GET |
| `austral_seo_sitemap_context` | `/sitemap-{context}-{page}.xml` | GET |
| `austral_seo_robots` | `/robots.txt` | GET |
| `austral_seo_protection_unlock` | `/austral-seo/unlock` | POST |

## Twig

| Function or component | Role |
|-----------------------|------|
| `austral_path(target, parameters = {}, context = null)` | Link. Complete if the page is on another domain |
| `austral_url(target, parameters = {}, context = null)` | Complete link |
| `<twig:Austral:SeoHead />` | Tags of the `<head>`. Optional property: `urlParameter` |

## Services

The classes are in `Austral\SeoBundle` and are injected in a constructor.

| Class | Public alias | Role |
|--------|--------------|------|
| `Routing\UrlResolver` | `austral.seo.url_resolver` | Page of a path |
| `Routing\UrlGenerator` | `austral.seo.url_generator` | Links |
| `Seo\SeoMetadata` | `austral.seo.metadata` | Tags of the page |
| `JsonLd\Mapping\JsonLdItemList` | `austral.seo.json_ld_item_list` | List of a page |
| `Configuration\SeoConfiguration` | `austral.seo.config` | Configuration |
| `EntityManager\UrlParameterEntityManager` | `austral.entity_manager.url_parameter` | Addresses |
| `EntityManager\RedirectionEntityManager` | `austral.entity_manager.redirection` | Redirections |
| `EntityManager\PasswordListEntityManager` | `austral.entity_manager.password_list` | Password lists |
| `EntityManager\JsonLdMappingEntityManager` | `austral.entity_manager.json_ld_mapping` | Structured data |
| `Index\UrlIndex` | | Fast reading of the addresses of a context |
| `Generator\UrlParameterGenerator` | | Addresses before saving: `prepare()` |
| `Seo\SocialProfiles` | | Social networks of the site |
| `Context\UrlContextProviderInterface` | | Contexts of the site |

`Austral\Contracts\Link\LinkResolverInterface` gives the link of a class and an identifier.

## UrlParameter

| Field | Type | Default |
|-------|------|------------|
| `name`, `path`, `pathLast` | Text | Calculated |
| `language`, `domainId` | Text | Context of the address |
| `objectClass`, `objectId` | Text | Entity of the address |
| `status` | `PublicationStatus` | `Published` |
| `seoTitle`, `seoDescription`, `seoCanonical` | Text | `null` |
| `isIndex`, `isFollow`, `inSitemap` | Boolean | `true` |
| `socialTitle`, `socialDescription`, `socialImage` | Text | `null` |
| `access` | `UrlAccess`: `Public`, `Protected` | `Public` |
| `passwordLists` | Collection | Empty |

Each field has its accessor: `getSeoTitle()`, `setSeoTitle()`.

## Events

| Name | Class (`Austral\SeoBundle\Event\…`) | When |
|-----|--------------------------------------|--------|
| `austral.seo.tree_page_parent` | `TreePageParentEvent` | A `TreePageInterface` entity has no parent |
| `austral.seo.json_ld_variables` | `JsonLdVariablesEvent` | [Variables](json-ld-en-php.md#add-a-variable) of a class |

`TreePageParentEvent` lets you place an entity under a page it does not know:

```php
#[AsEventListener(event: TreePageParentEvent::NAME)]
public function onTreePageParent(TreePageParentEvent $event): void
{
  if ($event->getObject() instanceof Recipe)
  {
    $event->setParent($this->recipesPage());
  }
}
```

`getContext()` gives the language and the domain. A parent refused by the domains throws an `InvalidTreePageParentException`.

The entity can use `Entity\Traits\TreePageParentTrait`, which keeps the parent received, by domain.

## Service tags

| Tag | Interface (`Austral\SeoBundle\JsonLd\…`) | Automatic |
|-----|------------------------------------------|-------------|
| `austral_seo.json_ld_provider` | `JsonLdProviderInterface` | Yes |
| `austral_seo.json_ld_type` | `Catalog\JsonLdTypeInterface` | No |
| `austral_seo.site_variable_provider` | `Variable\SiteVariableProviderInterface` | No |
| `austral_seo.json_ld_item_list_resolver` | `Mapping\ItemListResolverInterface` | No |

They all accept a `priority`. Examples: [JSON-LD in PHP](json-ld-en-php.md).

## Templates

To copy to `templates/bundles/AustralSeoBundle/`:

| Template | Content |
|----------|---------|
| `components/seo-head/seo-head.html.twig` | Tags of the `<head>` |
| `protection/unlock.html.twig` | Password form |
| `sitemap/sitemap.xml.twig`, `sitemap/sitemap-index.xml.twig` | Sitemap |

## Texts to translate

The bundle provides its texts in French and in English. The only ones that a visitor sees are those of the password, in the `austral` domain:

| Key | Text |
|-----|-------|
| `protection.title` | Protected page |
| `protection.description` | This page is protected by a password. |
| `protection.fields.password` | Password |
| `protection.actions.unlock` | Open the page |
| `protection.errors.password` | The password is not valid. |
| `protection.errors.tooManyAttempts` | Too many attempts, please try again in a few minutes. |

## Common errors

| Problem | Cause |
|----------|-------|
| `Unable to generate a URL for the named route "austral_website_page"` | `austral_seo.routes` is not filled in |
| `austral_path()` is empty | The entity has no address in this language: run `austral:seo:generate` |
| No `<title>` | The address is not given to the request, or the page has no entity |
| `robots.txt` forbids everything | `AUSTRAL_HTTP_ENV` is not `prod` |
| `/robots.txt` or `/sitemap.xml` does not change | A file of the same name exists in `public/` |
| The right password gives a 404 error | The page is on [another host](protection.md#on-a-site-in-several-languages) |
| A new recipe is visible right away | [Starting status](adresses.md#the-status) |

## Migrate from 3.1

Read [UPGRADE-4.0](https://github.com/austral-project/seo-bundle/blob/4.x/UPGRADE-4.0.md) before you create the migration: the structure of the tables changes.
