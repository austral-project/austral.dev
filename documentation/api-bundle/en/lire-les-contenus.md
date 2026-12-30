# Read the content

[Contents](README.md)

## The addresses

| Address, after `/api/v1` | Gives |
|--------------------------|-------|
| `/pages?url=/recipes` | The page of this address |
| `/pages` | The list of the pages: identifier, name, address |
| `/pages/{id}` | A page by its identifier |
| `/tree` | The tree of the pages, for a menu |
| `/config` | The [variables of the site](../../website-bundle/en/reglages-du-site.md) |
| `/redirections` | The active redirections |
| `/domains`, `/domains/{id}` | The sites and their languages, with their main address, even on a test environment |
| `/openapi.json` | The description of the API |

The result is always in `data`. Each call needs a [token](README.md#first-call).

### The variables of the site

`/config` only gives the variables ticked **"Visible in the API"** in their record. The box is unticked at first: an internal key or email does not get out by mistake.

## A page

| Key | Content |
|-----|---------|
| `id`, `keyname`, `name` | Its identity |
| `title`, `summary` | The H1 and the summary |
| `template`, `isHomepage`, `parent` | Its template and its place |
| `language`, `status` | Its language, `published` or `draft` |
| `path`, `url` | Its address. `path` is without the language: `/recipes` for `/en/recipes` |
| `blocks` | Its blocks, by area |
| `seo` | Title, description, robots, social networks, languages, structured data |
| `images` | Its images, by field |

An image has its address, its size, its alternative text and its crops:

```json
{"url": "https://…/pie.jpg", "width": 1600, "height": 900, "alt": "Apple pie", "crops": {"mobile": {"url": "https://…", "width": 800, "height": 800}}}
```

`blocks` and `images` are absent when they are empty. A page protected by a password answers 404.

### An address that has changed

The API gives the redirection, and your front end applies it:

```json
{"data": {"redirect": {"source": "/old-recipes", "url": "/recipes", "status": 301}}}
```

`url` is `null` when the page no longer exists (410).

## The blocks

The API has its own [channel](../../content-block-bundle/en/templates.md#the-channels), `api`. A component is only given if it is open to this channel:

1. In the back office, open the record of the component.
2. In its templates, turn on the "API" switch.
3. Do the same for the containers. A closed container hides everything it contains.

Each block gives its component (`keyname`), its values (`values`), its styles and its child blocks. The format is described in [content-block-bundle](../../content-block-bundle/en/templates.md#in-json).

In the front end, link a component to each `keyname`:

```js
const components = { section: Section, text: Text, quote: Quote };

export function Blocks({ blocks }) {
  return blocks.map((block) => {
    const Component = components[block.keyname];

    return Component ? <Component key={block.id} {...block} /> : null;
  });
}
```

## Example with Next.js

For a site in a single language, whose addresses do not have `/en`:

```js
// app/[[...slug]]/page.jsx
import { notFound, permanentRedirect } from 'next/navigation';

export default async function Page({ params }) {
  const { slug = [] } = await params;
  const path = '/' + slug.join('/');
  const response = await fetch(`${process.env.AUSTRAL_API_URL}/pages?url=${encodeURIComponent(path)}`, {
    headers: { Authorization: `Bearer ${process.env.AUSTRAL_API_TOKEN}` },
  });
  if (response.status === 404) {
    notFound();
  }
  const { data } = await response.json();
  if (data.redirect) {
    data.redirect.url ? permanentRedirect(data.redirect.url) : notFound();
  }

  return <main><h1>{data.title}</h1><Blocks blocks={data.blocks?.master ?? []} /></main>;
}
```

## The language and the site

| Parameter | Effect | Without it |
|-----------|-------|----------|
| `?language=en` | The content in this language | The language of the request |
| `?domain=blog` | Another site, by its key or its identifier | The site of the domain name called |

An unknown or disabled site answers 404. When your addresses start with the language, remove it from `url` and give it separately: `/pages?url=/recipes&language=en`.

## Call from a browser

A front end that calls the API from its server has nothing to set, and it is the right choice in almost every case.

From a browser, a token could be read by everyone. Then open the published content, and give the exact address of the front end:

```yaml
# config/packages/austral_api.yaml
austral_api:
    access: public
    cors:
        origins:
            - 'https://www.example.com'
            - 'http://localhost:3000'
```

> With `access: public`, anyone can read all the published content, without a token.

## The cache

With a token, no CDN or proxy keeps the response: it is your front end that keeps it, and the [webhook](previsualisation-et-webhook.md#be-told-about-a-change) tells it about changes.

Each response has an `ETag`: if nothing has changed, the API answers 304, without content.

With `access: public`, a response without a token is also kept for five minutes by a CDN or a proxy:

```yaml
austral_api:
    cache:
        max_age: 60           # navigateur, en secondes
        shared_max_age: 3600  # CDN or proxy
```

The webhook tells your front end, not the CDN: with a long duration, a changed content can stay old there.

## The errors

They are in JSON, without technical details:

| Status | `error` | Reason |
|--------|---------|--------|
| 401 | `unauthorized` | Token missing, unknown, expired or revoked |
| 404 | `not_found` | Page missing, draft or protected, unknown site |
| 500 | `internal_error` | The details are in the logs of the site |
| 503 | `maintenance` | Site in [maintenance](../../http-bundle/en/maintenance.md). `retryAfter` gives the waiting time, in seconds |
