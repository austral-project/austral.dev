# api-bundle

`austral/api-bundle` gives the content of the site in JSON: the pages, their blocks, their SEO and their images. You write the back office with Austral, and the site with Next.js, Nuxt or another tool.

The API is read-only, and **closed by default**: your front end reads it with a token. In the back office, a page shows its entries and lets you [try them](explorer.md).

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first call |
| [Read the content](lire-les-contenus.md) | Front-end developers | Pages, blocks, menus, redirections, languages, cache, errors |
| [Explore the API](explorer.md) | Everyone | See the entries and try them from the back office |
| [Preview and webhook](previsualisation-et-webhook.md) | Front-end developers | Read the drafts, be told about a change |
| [Extend](etendre.md) | PHP developers | Add your content to the API |
| [Reference](reference.md) | Everyone | Configuration, routes, commands, services, common errors |

## Installation

```bash
composer require austral/api-bundle
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

The Flex recipe writes the configuration, the routes and the `ApiToken` entity. The migration creates its table, `austral_api_token`, which keeps the tokens.

You have no firewall to add.

## First call

Create a token in the back office, module **API > API tokens**, or on the command line:

```bash
php bin/console austral:api:token:create "Site" --days=365
```

It is shown **only once**. Send it in a header:

```bash
curl -H "Authorization: Bearer austral_api_0123…" https://www.example.com/api/v1/pages?url=/recipes
```

```json
{
  "data": {
    "id": "0193…",
    "name": "Recipes",
    "title": "Our recipes",
    "status": "published",
    "path": "/recipes",
    "url": "https://www.example.com/recipes",
    "seo": {"title": "Recipes - My site"}
  }
}
```

Without a token, the API answers 401.

> **Keep the token on the server of your front end**, in an environment variable, never in the browser.

The complete description is at `/api/v1/openapi.json`, in the OpenAPI 3.1 format, with the same token. It can be used to generate a TypeScript client.

> The blocks are not there at first. This is normal: [choose the components](lire-les-contenus.md#the-blocks) that the API gives.

## What each bundle adds

The bundle works on its own, with [your own content](etendre.md). The others complete it if they are installed:

| Bundle | What is added |
|--------|-----------------|
| [website-bundle](../../website-bundle/en/README.md) | The pages, their tree, the variables of the site "Visible in the API" |
| [content-block-bundle](../../content-block-bundle/en/README.md) | The blocks of a page |
| [seo-bundle](../../seo-bundle/en/README.md) | The SEO of a page, the redirections |
| [entity-file-bundle](../../entity-file-bundle/en/README.md) | The images and their crops |
| [domain-bundle](../../domain-bundle/en/README.md) | The sites, and one webhook per site |
| [http-bundle](../../http-bundle/en/README.md) | A JSON response during the [maintenance](../../http-bundle/en/maintenance.md) |
| [admin-bundle](../../admin-bundle/en/README.md) | The modules "Explore the API" and "API tokens" |
