# contracts

`austral/contracts` contains what several Austral bundles share: interfaces, an enum and the actions of the lists and the forms. It lets two bundles work together **without depending on each other**.

Example: content-block-bundle shows links to pages, and seo-bundle knows the URL of the pages. Content-block-bundle simply asks for a `LinkResolverInterface`. If seo-bundle is installed, it provides it; otherwise, the internal links are not resolved, and nothing breaks.

## Contents

| Page | Content |
|------|---------|
| This page | Role, installation, rules |
| [Interfaces](interfaces.md) | What each interface brings, who provides it |
| [Actions](actions.md) | `Action` and `ActionGroup`: buttons and links of the lists and the forms |

## Do I have to deal with it?

- **You create a site with Austral**: almost never. The package is installed with the bundles. You will mostly use the [actions](actions.md), in the lists and the forms of the back office.
- **You write a bundle or a reusable service**: yes. Type your arguments with these interfaces rather than with the classes of a bundle.

## Installation

The package is installed with any Austral bundle. To use it alone:

```bash
composer require austral/contracts
```

It needs PHP 8.4. It is **not a Symfony bundle**: there is nothing to declare in `config/bundles.php`, no service and no configuration.

## Content

| Namespace | Classes | Provided by |
|-----------|---------|------------|
| `Austral\Contracts\Entity` | `EntityInterface` | entity-bundle |
| `Austral\Contracts\Translate` | `TranslateMasterInterface`, `TranslateChildInterface` | entity-translate-bundle |
| `Austral\Contracts\File` | `FileInterface`, `CropperInterface` | entity-file-bundle |
| `Austral\Contracts\Domain` | `FilterByDomainInterface` | domain-bundle |
| `Austral\Contracts\Link` | `LinkResolverInterface`, `ResolvedLink` | seo-bundle |
| `Austral\Contracts\Enum` | `PublicationStatus` | Used by seo-bundle and website-bundle |
| `Austral\Contracts\Action` | `Action`, `ActionGroup` | Used by list-bundle, form-bundle and admin-bundle |

## Rules of the package

For anyone who wants to contribute:

- it holds interfaces, enums, value objects and events shared by **several** bundles;
- no service, no configuration;
- no reference to an Austral bundle nor to the `App\` namespace: a test checks it;
- its only dependencies are `doctrine/collections`, `symfony/http-foundation` and `symfony/options-resolver`.

An interface used by a single bundle stays in this bundle.
