# Getting started

This guide goes from an empty folder to a site in production: a back office, a first type of content, a public page.

It is written for a Symfony developer who does not know Austral.

## What Austral is

Austral is a set of Symfony bundles. They provide a back office and, if you want one, a public site that is edited from this back office.

- **Your project remains a Symfony project.** Your entities, your controllers, your `security.yaml` and your migrations are yours.
- **You mostly write PHP.** One class describes the list, the filters and the form of a type of content. Austral makes the pages.
- **You take what you need.** Each bundle has its role, and most of them work without the back office.

## What you get

The starter project, `austral/skeleton`, installs Symfony 7.4 with:

| In the back office | Provided by |
|-----------------------|------------|
| Login, menu, dashboard, lists and forms | admin-bundle, design-bundle |
| Administrators, users, groups, rights | security-bundle |
| Email templates and history of what was sent | email-bundle |
| Errors of the site, grouped and followed | log-bundle |
| Domains of the site | domain-bundle |
| Configuration status | admin-bundle |

It also contains a `Dockerfile` and a `compose.yaml` ready to build the production images.

The public site is not installed at first: one command [adds it](site-public.md).

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Choose your bundles |
| [Install](installer.md) | Everyone | With PHP or with Docker, first administrator, common problems |
| [Your first module](premier-module.md) | Everyone | A recipe: entity, list, filters, form, texts, rights |
| [The public site](site-public.md) | Everyone | Pages, templates, list of recipes |
| [Organize the project](organiser-le-projet.md) | Everyone | Where to put what, environments, files to commit, tests |
| [Go live](mise-en-production.md) | Production | Variables, build, worker, tasks, Docker, checklist |

Read the pages in order: each one continues the project of the previous one.

## Choose your bundles

| Your project | What to install |
|--------------|-------------|
| A back office alone, an internal tool | The starter project, without adding anything |
| A member area | The starter project, then a second firewall: [first member area](../../security-bundle/en/README.md#first-example-a-member-area) |
| A complete site | The starter project, then [website-bundle](site-public.md) |
| A site built with Next.js or Nuxt | The same thing, then [api-bundle](../../api-bundle/en/README.md) |

Then, as needed:

| Need | Bundle |
|--------|--------|
| Content in several languages | [entity-translate-bundle](../../entity-translate-bundle/en/README.md), already installed |
| Images and documents | [entity-file-bundle](../../entity-file-bundle/en/README.md), already installed |
| Generate the starting code of a type of content | [maker-bundle](../../maker-bundle/en/README.md) |
| Choose icons, add your own | [graphic-items-bundle](../../graphic-items-bundle/en/README.md) |
| Notifications, real time | [notify-bundle](../../notify-bundle/en/README.md) |
| Restore a deleted item | [trash-bundle](../../trash-bundle/en/README.md) |
| Know who changed what | [activity-bundle](../../activity-bundle/en/README.md) |
| Elasticsearch search engine | [elastic-search-bundle](../../elastic-search-bundle/en/README.md) |
| Give the content to a Next.js or Nuxt site | [api-bundle](../../api-bundle/en/README.md) |
| Let an AI read and edit content | [mcp-bundle](../../mcp-bundle/en/README.md) |

Each one is added later with `composer require austral/<name>`. Its Flex recipe writes the configuration, then shows what remains to be done.

## The bundles and their layers

A bundle only depends on those of the rows above, or of its own row. Composer installs them for you.

| Layer | Bundles | Role |
|--------|---------|------|
| Base | [contracts](../../contracts/en/README.md), [tools](../../tools-bundle/en/README.md) | Shared interfaces and tools |
| Data | [entity](../../entity-bundle/en/README.md), [entity-translate](../../entity-translate-bundle/en/README.md), [entity-file](../../entity-file-bundle/en/README.md) | Entities, translations, files |
| Interface | [form](../../form-bundle/en/README.md), [list](../../list-bundle/en/README.md), [filter](../../filter-bundle/en/README.md), [design](../../design-bundle/en/README.md) | Forms, lists, filters, look |
| Services | [http](../../http-bundle/en/README.md), [cache](../../cache-bundle/en/README.md), [security](../../security-bundle/en/README.md), [email](../../email-bundle/en/README.md), [log](../../log-bundle/en/README.md), [trash](../../trash-bundle/en/README.md), [activity](../../activity-bundle/en/README.md), [domain](../../domain-bundle/en/README.md), [seo](../../seo-bundle/en/README.md), [notify](../../notify-bundle/en/README.md), [elastic-search](../../elastic-search-bundle/en/README.md) | One need each |
| Back office | [admin](../../admin-bundle/en/README.md), [graphic-items](../../graphic-items-bundle/en/README.md), [content-block](../../content-block-bundle/en/README.md), [mcp](../../mcp-bundle/en/README.md) | The back office and what extends it |
| Publishing | [website](../../website-bundle/en/README.md), [api](../../api-bundle/en/README.md) | The public pages, or their content as JSON |

A bundle of the "Services" row adds its modules to the back office when it is installed. It also works without it.

## Words to know

| Word | Meaning |
|-----|------|
| **Module** | An entry of the back office: an address, a menu, rights |
| **Admin class** | The class that describes the list, the filters and the form of a module |
| **Entity manager** | The service that reads and saves an entity. It is not the one of Doctrine, it relies on it |
| **Handler** | The class that prepares the data of a page of the public site |
| **Root** | The administrator who has every right |
