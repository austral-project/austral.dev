# Sitemap, robots.txt and search

[Contents](README.md)

## The sitemap

`/sitemap.xml` is ready as soon as the routes of the bundle are imported. An address is in it if it is:

- published;
- "Index" and "Sitemap" in its SEO settings;
- public, and under no protected page;
- in a language and a domain open to search engines.

> With `defaults.index: false`, or the indexing disabled in [the domain](../../domain-bundle/en/seo.md#the-seo-settings), the sitemap contains no page. The index does not mention this domain either.

Each line gives the date of change of the address and its versions in the other languages.

| Case | `/sitemap.xml` contains |
|-----|-------------------------|
| One language | The addresses |
| Several languages on the same host | An index to `/sitemap-default_fr-1.xml`, `/sitemap-default_en-1.xml`… |
| More than 50,000 addresses | An index to several pages |

Only the pages that have a seo-bundle address are listed. Your other routes are not in it.

With [cache-bundle](../../cache-bundle/en/README.md) enabled, the sitemap is cached, then made again when an address changes.

> Fill in `framework.trusted_hosts`: the links and the cache use the host of the request, which the visitor can invent.

To change the XML, copy the templates to `templates/bundles/AustralSeoBundle/sitemap/`.

## robots.txt

> **Outside production, everything is forbidden**: the file only contains `Disallow: /`. It is `AUSTRAL_HTTP_ENV`, and not `APP_ENV`, that counts. See [The environment of the site](../../http-bundle/en/README.md#the-environment-of-the-site).

In production, without any setting:

```
User-agent: *
Allow: /

Sitemap: https://www.example.com/sitemap.xml
```

### Add rules

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    robots:
        rules:
            - { user_agent: '*', allow: ['/'], disallow: ['/recherche'] }
            - { user_agent: [Googlebot, Bingbot], disallow: ['/essais'] }
```

Your rules replace the default one.

> `robots.txt` is public and protects nothing. To close a page, [protect it](protection.md).

### The robots of the AIs

```yaml
austral_seo:
    robots:
        ai_profile: cited
```

| Value | Training of the models | Search and citation |
|--------|--------------------------|-----------------------|
| `open` (by default) | Allowed | Allowed |
| `cited` | Refused | Allowed |
| `closed` | Refused | Refused |

| Group | Robots |
|--------|--------|
| Training | `GPTBot`, `ClaudeBot`, `anthropic-ai`, `Google-Extended`, `Applebot-Extended`, `CCBot`, `Bytespider`, `meta-externalagent`, `cohere-training-data-crawler` |
| Search and citation | `OAI-SearchBot`, `ChatGPT-User`, `Claude-SearchBot`, `Claude-User`, `PerplexityBot`, `Perplexity-User`, `DuckAssistBot`, `MistralAI-User` |

## Elasticsearch

With [elastic-search-bundle](../../elastic-search-bundle/en/README.md), a searchable entity that has addresses gives one document **per address**, and not one per entity. There is nothing to configure.

The document also receives:

| Field | Value |
|-------|--------|
| `ref_title`, `ref_description` | SEO title and description, empty if they are not typed in |
| `ref_url` | Link of the page |
| `status`, `language`, `domain_id` | Status, language, domain |

- Only the published and public addresses are indexed.
- Unpublishing, protecting or deleting an address removes its document right away, even if the entity does not change. The pages below follow.
- "Index" and "Sitemap" have no effect here: they only concern the external engines.

> `ref_title` does not take the name of the page. Also give a `title` field to your entity, as in [Index](../../elastic-search-bundle/en/indexer.md#choose-the-fields).
