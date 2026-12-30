# Reference

[Contents](README.md)

## Configuration

| Key | Default | Role |
|-----|------------|------|
| `austral_tools.status.cache_pool` | `cache.app` | Cache of the signals of the commands, to share between the worker and the site |
| `austral_tools.status.ttl` | `30` | How long a signal is valid, in seconds. Minimum: 10 |

## Public services

| Alias | Class (`Austral\ToolsBundle\…`) | Role |
|-------|----------------------------------|------|
| `austral.tools.debug` | `Services\Debug` | [Time measurements](outils-pour-un-bundle.md#measure-an-execution-time) |
| `austral.tools.status-checker` | `Services\ServicesStatusChecker` | [Status of the worker](worker-messenger.md) |

Autowiring by class works for both. With `$container->get()`, use the alias.

## Events

| Name | When |
|-----|--------|
| `austral.event.console.execute.before` | Before the code of an Austral command |
| `austral.event.console.execute.after` | After it, if it succeeded |

The object received, `ConsoleEvent`, contains no data. See [the conditions](commandes.md#events).

## Doctrine listeners

| Service | Role |
|---------|------|
| `Gedmo\Timestampable\TimestampableListener` | Automatic dates |
| `Gedmo\Sortable\SortableListener` | Automatic positions |

## `ServicesStatusChecker`

| Method | Role |
|---------|------|
| `getServiceIsRunByCommand(string $command): bool` | Is the command active? |
| `beat(string $command): void` | Signals that the command is active |
| `stop(string $command): void` | Signals that it stops |
| `getTtl(): int` | How long a signal is valid |

## Migrate from 3.1

The incompatible changes are in the `UPGRADE-4.0.md` file of the repository. To remember:

- the command `austral:tools:status-checker` no longer exists: remove it from Docker or from supervisor;
- the commands no longer receive the service container;
- `AustralTools::encrypte()` and `decrypte()` are removed.
