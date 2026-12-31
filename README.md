# austral.dev

[![Image](https://github.com/austral-project/austral.dev/actions/workflows/image.yml/badge.svg?branch=4.x)](https://github.com/austral-project/austral.dev/actions/workflows/image.yml)
[![Docker](https://img.shields.io/docker/v/australproject/website-php?label=docker&sort=semver)](https://hub.docker.com/r/australproject/website-php)
[![PHP](https://img.shields.io/badge/php-%E2%89%A5%208.4-777bb4)](https://www.php.net/releases/8.4/)
[![Symfony](https://img.shields.io/badge/symfony-7.4-black)](https://symfony.com/releases/7.4)
[![License](https://img.shields.io/github/license/austral-project/austral.dev)](LICENSE)

The websites of Austral, on one Symfony application with Austral 4: [austral.dev](https://austral.dev), the presentation of
the project, and [doc.austral.dev](https://doc.austral.dev), its documentation.

> This project is part of [Austral](https://github.com/austral-project), a modular back office and CMS for Symfony.
> To start your own project, use the [skeleton](https://github.com/austral-project/skeleton).

## What it contains

- Two sites of `domain-bundle`, `austral` and `documentation`, each one with its pages (`website-bundle`), made of content
  blocks (`content-block-bundle`). Both have their languages in the path: `/fr`, `/en`.
- Every Austral bundle: activity log, trash (pages, variables and social networks), notifications (Mercure), emails, MCP server
  of the back office (`/mcp`), Elasticsearch (installed, disabled in `config/packages/austral_elastic_search.yaml`)...
- `docker/crontab`: the daily purges, run by Supercronic.
- The command `app:install`, which creates the two sites and their homepage.
- The documentation: the bundles and their pages are entities (`Bundle`, `DocumentationPage`) made of content blocks, with
  their modules in the back office, synchronised with the Markdown files of `documentation/`.
- The homepage of austral.dev: sections made of content blocks, created by `app:website:install`.
- The templates of the pages: `templates/website/` for austral.dev, `templates/documentation/` for doc.austral.dev.

## Requirements

- PHP 8.4 or higher, or Docker only ([australproject/php](https://github.com/austral-project/docker-php) has Composer)
- Node.js 22.18 / 24.11 or higher
- MariaDB / MySQL

## Install

```bash
git clone https://github.com/austral-project/austral.dev.git
cd austral.dev
composer install
npm install && npm run build
```

Write the local settings in `.env.local` (`DATABASE_URL`, and `AUSTRAL_HTTP_ENV=local`: the search engines can index the
site with `prod`, the default), then:

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:install --site-host=austral.localhost --doc-host=doc.austral.localhost
php bin/console austral:website:hero-banner
php bin/console app:documentation:install
php bin/console app:documentation:sync
php bin/console app:website:install
php bin/console app:sites:install
php bin/console app:json-ld:install
php bin/console austral:security:user --email=you@example.com --root --create
php bin/console austral:admin:roles
```

`--site-host` and `--doc-host` are the hosts of the two sites on this environment, without port. An unknown host is redirected
to https://austral.dev. The back office is on `/austral-admin`, on both hosts. On the production, run `app:install` without
option.

`SYMFONY_TRUSTED_HOSTS` is the regular expression of the hosts of the sites, e.g. `^(doc\.)?austral\.dev$`. Any other host is
then refused; without it, the connection of an AI with OAuth to the MCP server is only available on localhost.

The emails and the notifications are sent by a worker, `php bin/console messenger:consume async`, and at once when it does
not run.

## Design system

The two sites use the design system of `design-bundle`, as the back office:

- `assets/design/design.scss` imports its variables and the components used, no other: add there the one a page needs.
- `assets/design/scale/` gives other values to its scale of texts, larger for a site. The colors are always its variables.
- `assets/design/design.js` starts its components. The links to the pages of the site are loaded in AJAX by its module
  ReloadTrigger: each layout gives the elements replaced (`data-reload-trigger-enabled`), and the scripts of the content start
  again on each page. `assets/design/navigation/` completes it: links of the content, anchors, page not found, going back.
- The theme is the class `dark` of the body, `auto` when it is the one of the system. It needs JavaScript: without it, the
  sites are light.

What the design system does not have is in the project: extracts of code, screenshots, slider, conversation, scenes.

## Website

austral.dev has one page, and the page of its FAQ. Each section is a content block, with its anchor in the menu: hero, steps, feature, conversation,
comparison, tiles, terminal, bundles, roadmap, faq, start.

- `app:website:install` creates the components (`config/website/components.yaml`), the content of the homepage
  (`config/website/homepage.fr.yaml`), the page of the FAQ (`faq.fr.yaml`), its first questions (`questions.fr.yaml`) and the first items to come (`roadmap.fr.yaml`). Run it after `app:documentation:sync`: its links go to pages of the documentation. A
  component or a page which already has blocks is left as it is: from then on, the content is changed in the back office.
- `app:website:install --add-missing` adds to a page already installed the sections of the project that it does not have, found
  by their anchor, and the new scenes of the tiles. The sections already there keep their content and their order; a section
  deleted in the back office comes back.
- `app:website:install --reset` creates the homepage again from its file, after a confirmation: its order and its texts are those of
  the project, what was changed in the back office is lost.
- `config/website/homepage.<language>.yaml` adds the content of another language, as `faq`, `questions`, `roadmap`, `sitemap` and
  the navigations. See [Languages](#languages).
- `templates/content-block/website/` has the template of each section, `assets/website/` its styles and scripts, with a folder
  by component. The screenshots are in `assets/website/captures/`: a capture can have another one for the dark theme
  (field `image_dark`).
- `data-reveal` on an element shows it with a movement when it comes on the screen (`assets/website/motion/reveal.js`, with
  GSAP): `title`, `code`, `panel`, `capture`, `rows`, `files` or `up`. Everything is shown at once with `prefers-reduced-motion` or
  without JavaScript.
- The scenes of the tiles are in `templates/website/scene/` and `assets/website/scene/`: a new one is also a choice of the
  field `scene` of the component.
- The questions of the FAQ and their categories are in the module FAQ of the back office (`App\Entity\FaqQuestion`,
  `App\Entity\FaqCategory`). The section `faq` shows those marked "On the homepage", or all of them by category. A question
  is only shown in the languages it is translated in. The questions linked to a bundle are also at
  the end of the first page of its documentation. Under the answer, links go to the pages of the documentation chosen in the
  question, or to its bundles.
- What is to come is in the module Roadmap of the back office (`App\Entity\RoadmapItem`): in progress, planned or under
  consideration. The section `roadmap` and the homepage of doc.austral.dev show every item, the first page of a bundle its own.
- A link to another site (the documentation, the design system, GitHub...) opens a new tab, also when it is written in the back
  office: `App\Design\ExternalLinks` changes the links of the whole page, in `templates/base.html.twig`.
- A person connected to the back office has a button to edit the page from the site (`<twig:Austral:QuickEdit/>`).

## Shared by the two sites

`app:sites:install` creates, from `config/website/sites.yaml`, what is then changed in the back office. Run it again at any time:
what exists, or has a value, is not changed. `app:sites:install --seo` replaces the titles and the descriptions for the search
engines by those of the file.

| On the sites | In the back office |
|--------------|--------------------|
| Links to the other sites, in the headers | Navigation `sites` of each site (`navigation-<site>.<language>.yaml`) |
| Links of the footer of austral.dev: FAQ, sitemap, other sites | Navigation `footer` (`navigation-austral-footer.<language>.yaml`) |
| Page of the sitemap: the pages of `sitemap.xml` and the sections of the homepage, always up to date | Page `austral-sitemap` |
| Link to GitHub, also in the JSON-LD (`sameAs`) | Social networks |
| Text of the footer | Variable `footer` |
| Logo of the JSON-LD | Logo of the domain |
| Title and introduction of the documentation | Title (H1) and summary of its pages |
| Guides of austral.dev: a page on one subject each | Pages `guide-*` |
| Legal notice and privacy of the four sites | Pages `legal-notice` and `privacy` |
| Accessibility of austral.dev and of its documentation | Page `accessibility` |
| Links at the end of the pages of doc.austral.dev | Navigation `footer` (`navigation-documentation-footer.<language>.yaml`) |
| Error page 404 | Page `error-404` of each site |

### Guides

Four pages of austral.dev are each on one subject: the admin panel, the comparison with other tools, the CMS, the MCP server. Their key
starts with `guide-` (`App\Website\Guides`), their name, summary and SEO texts are in `sites.yaml`, their sections in
`config/website/guide-<subject>.<language>.yaml`. The footer, the section "Guides" and the sitemap show them as soon as they are
published.

`app:sites:install --reset` creates the sections of the pages and the links of the navigations of `sites.yaml` again from their files, after a confirmation: what was
changed in the back office is lost. `app:website:install --add-missing` adds the section "Guides" to a homepage that does not have it.

The comparisons have the date of their last check: check the other projects again before changing them.

### Legal notice and privacy

Both pages are for the four sites: austral.dev, its documentation, the design system and the demo, which have a link to them. Change
`privacy.<language>.yaml`, with its date, when a site starts to keep something else: a form, a service, another duration.

### Accessibility page

The footer of each site has a link to `accessibility` with its rate of compliance with the RGAA. After an evaluation, change together
the rates and the defects in `accessibility.<language>.yaml`, its date, and the rate in the links of `navigation-austral-footer` and
`navigation-documentation-footer`, in both languages, then run `app:sites:install --reset`. A rate only comes from an evaluation: fixing
a defect does not change it.

### Descriptions

The description of a page comes from its URL in the back office. Without it, a page of the documentation has the one of
`config/documentation/seo.<language>.yaml`, or its summary followed by the start of its text (`App\Documentation\DocumentExcerpt`),
and another page has its summary.

A link to a page of the other site has the host of the environment (`App\Documentation\DocumentationLinkResolver`).

## Audience

The visits are counted by [Plausible](https://plausible.io), without cookie, only with `PLAUSIBLE_KEY`: the key of its script, `pa-...`
in `https://plausible.io/js/pa-....js`. It is empty in the repository, and the pages then have no script. Set it on the production
only, in `.env.local` or `.env.docker.local`.

`templates/design/audience.html.twig` is in every page of the two sites. The pages loaded in AJAX by the design system are counted
too, as those of the back button; an anchor is not another page. The script has the nonce of the Content Security Policy, and
`connect-src` allows `https://plausible.io` (`config/packages/austral_http.yaml`).

## Languages

The two sites are in French and in English. The contents are written in French first: `app.documentation.languages`
(`config/services.yaml`). The visitors get English by default, the first language of `app.site.languages`:

- the address without language (`/`) goes to `/fr` when the browser prefers French, to `/en` otherwise
  (`App\Controller\RootController`);
- the search engines give the English page to a visitor of another language (`hreflang` `x-default`).

The header and the footer have a link to the same page in the other language (`App\Design\SiteLanguages`), when it exists.

- The content of each language has its files in `config/website/`. The files of the questions and of the items to come have the
  same rows in the same order: a question is one record, with a translation by language. The texts of `sites.yaml` are given
  by language.
- The commands add a language to a site already installed, without changing the others. When questions or items were added or
  deleted in the back office, their other language is written there too.
- The screenshots of the English pages are in `assets/website/captures/en/`: the same screens, the same size and the same data,
  with the back office in English. A capture that changes is made again in both languages.
- The address of a page of the documentation is the name of its file in French, and its title in English.

To add the languages to a site already online:

```bash
php bin/console app:install
php bin/console app:documentation:install
php bin/console app:documentation:sync
php bin/console app:website:install
php bin/console app:sites:install
php bin/console austral:cache:rebuild
```

## Titles of the pages

The title of a page ends with the name of its site, `- Austral` or `- Austral Docs`: the suffix of the titles in the SEO
settings of the domain. `app:install` gives it to a site that has none, and keeps the one of the back office. The titles of the
pages of the sites are in `config/website/sites.yaml`.

On doc.austral.dev, the title and the description of a page are in `config/documentation/seo.<language>.yaml`
(`App\Documentation\DocumentSeo`), by file: `admin-bundle/droits`, `demarrer/installer`. `*/reference` is for the reference page of
every bundle. A new page without its lines has its name and the one of its bundle or of its guide. What is given to its URL in
the back office comes first. Keep a title under 52 characters, a description between 80 and 160, and each one different.

## Accessibility

- A message for the screen readers (number of results...) goes through `assets/design/status/status.js`, in a hidden element
  `aria-live="polite"`: a new `role="status"` each time, Orca does not read a text changed in the same one.
- `content`, `menu`, `search` and `document-title` are ids of the pages of the documentation: a title of the same name gets `-1`
  (`App\Documentation\Anchors`). On austral.dev, do not give the anchor `content` to a section.
- The tables and the extracts of code of the documentation are named by the title above them, or by the one of
  the page (`document-title`, `App\Documentation\DocumentationContent`).

## Sharing on social networks

A page that has no social image in the back office has the one of its site, by language:
`public/images/social/<keyname of the site>-<language>.png`, 1200 x 630 pixels (`App\Website\SocialImage`). The title and the
description are those of the search engines, unless others are given to its URL.

## Status of the bundles

`app:bundles:refresh` reads the last build of the branch `app.bundles.branch` on GitHub (`ci.yml`), and the version, the
requirements, the license and the installations on Packagist. It needs no account, and runs every hour (`docker/crontab`). The
result is in the table `app_bundle_status`: the visitors never call these sites. Without answer, the last status known stays
and the exit code is 1.

## Structured data

The JSON-LD of the pages comes from the module "Structured data" of `seo-bundle`, where every row can be seen and changed:

| Rows | Where they come from | Types |
|------|----------------------|-------|
| By default, on every page of a class | `#[JsonLd]` on `Page`, `Bundle` and `DocumentationPage` | `BreadcrumbList`, `ItemList` (pages under this one), `TechArticle`, `SoftwareSourceCode` |
| Of a site, or of one page | `config/website/json_ld.yaml`, created by `app:json-ld:install` | `Organization`, `WebSite`, `SoftwareApplication` (homepage), `FAQPage` (page of the FAQ) |

`app:json-ld:install` only creates the rows that do not exist: what is changed in the back office stays.

`src/JsonLd/` only adds to the module what the project needs: the types `TechArticle` and `SoftwareSourceCode`, the pages of a
list of the documentation, and the variable `%site.questions%`, the questions of the FAQ.

## Documentation

`app:documentation:sync` synchronises the Markdown files of `DOCUMENTATION_DIR` (`documentation/` by default) and the pages
of doc.austral.dev, in both directions:

| What changed since the last run | Result |
|---------------------------------|--------|
| The file | The page takes its content |
| The page, in the back office | The file is written again |
| Both | A conflict: nothing is written, run it again with `--prefer=file` or `--prefer=page` |
| A new file, a new page | The other one is created |
| A file or a page is deleted | It is only reported: delete the other one |

`--dry-run` shows what would change. On a site online, `--output=/tmp/documentation` writes the files changed in the back
office in another folder, to commit them. The exit code is 1 when something waits for a decision.

A bundle has a folder with a folder by language (`admin-bundle/fr/README.md`), a guide has its files in the default language
directly in its folder (`demarrer/README.md`) and the others in a folder by language (`demarrer/en/README.md`). A file has the same name in
every language. The pages of a guide are in the order of the table of its `README.md`. A file starts with its title (`#`), then a link to `README.md`. Titles, texts,
lists, code, tables, quotes and `<details>` have a block; an image or another HTML tag is refused.

The picto of a bundle is chosen in the back office, from any library of `graphic-items-bundle`. A new bundle has the one of
`app.documentation.pictos` (`config/services.yaml`), and `app:documentation:install` gives it to the bundles without picto. The summary shown
under its name on the homepage works in the same way, from `config/documentation/summaries.<language>.yaml`.

### The site

- `templates/documentation/` and `assets/documentation/` have a folder by component: header, menu, summary, search, code...
  The search is a modal of the design system.
- The search needs no server: `SearchIndex` reads the text of the content blocks and keeps it in the cache of
  `cache-bundle`, until a page changes. The menu is kept in the same way.
- `highlight.js` colors the code in the browser. Without JavaScript, everything can be read and searched.
- `app.documentation.version` (`config/services.yaml`): version of the header.

After a deployment, run `php bin/console austral:cache:rebuild`: the cache does not know that a template has changed.

## Quality

```bash
composer check     # PHP-CS-Fixer, PHPStan, PHPUnit (SQLite in memory)
```

## Contributing

Contributions are welcome: see the [contributing guide](https://github.com/austral-project/.github/blob/master/CONTRIBUTING.md). To report a security issue, follow the [security policy](https://github.com/austral-project/.github/blob/master/SECURITY.md).

## License

MIT, see [LICENSE](LICENSE).

## Credits

Created by [Matthieu Beurel](https://www.mbeurel.com). Sponsored by [Yipikai Studio](https://yipikai.studio).
