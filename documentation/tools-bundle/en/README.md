# tools-bundle

`austral/tools-bundle` gathers the tools shared by every Austral bundle. It is installed automatically with them.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, configuration |
| [The Messenger worker](worker-messenger.md) | Production | Know whether the worker is running, several containers |
| [Write a command](commandes.md) | Developers | Base class of the commands, messages, progress bar |
| [Twig](twig.md) | Front-end developers | Filters and functions |
| [AustralTools](australtools.md) | Developers | Texts, files, arrays |
| [Tools for a bundle](outils-pour-un-bundle.md) | Bundle authors | Configuration read by key, time measurements |
| [Reference](reference.md) | Everyone | Services, events, configuration |

**To create a site**, mostly read the page about the worker: it avoids emails sent at the wrong time in production.

## Requirements

- PHP 8.4 or later, with the `fileinfo` extension
- Symfony 7.4

## Installation

```bash
composer require austral/tools-bundle
```

Without Symfony Flex, declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
];
```

## Configuration

Everything is optional. Here are the default values:

```yaml
# config/packages/austral_tools.yaml
austral_tools:
    status:
        cache_pool: cache.app   # where the worker signals that it is active
        ttl: 30                 # seconds without a signal before it is considered stopped (10 at least)
```

These settings are explained in [The Messenger worker](worker-messenger.md).

## Automatic sorting and dates

When DoctrineBundle is installed, the bundle enables two Gedmo extensions:

- **Timestampable**: creation and update dates, used by `EntityTimestampableTrait` of entity-bundle;
- **Sortable**: position of an item in a sortable list (`#[Gedmo\SortablePosition]`, `#[Gedmo\SortableGroup]`).

> If you also use `stof/doctrine-extensions-bundle`, do not enable `sortable` nor `timestampable` in it: they would run twice. The other Gedmo extensions are not enabled by Austral.
