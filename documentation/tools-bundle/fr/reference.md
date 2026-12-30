# Référence

[Sommaire](README.md)

## Configuration

| Clé | Par défaut | Rôle |
|-----|------------|------|
| `austral_tools.status.cache_pool` | `cache.app` | Cache des signaux des commandes, à partager entre le worker et le site |
| `austral_tools.status.ttl` | `30` | Durée de validité d'un signal, en secondes. Minimum : 10 |

## Services publics

| Alias | Classe (`Austral\ToolsBundle\…`) | Rôle |
|-------|----------------------------------|------|
| `austral.tools.debug` | `Services\Debug` | [Mesures de temps](outils-pour-un-bundle.md#mesurer-un-temps-dexécution) |
| `austral.tools.status-checker` | `Services\ServicesStatusChecker` | [État du worker](worker-messenger.md) |

L'autowiring par classe fonctionne pour les deux. Avec `$container->get()`, utilisez l'alias.

## Événements

| Nom | Moment |
|-----|--------|
| `austral.event.console.execute.before` | Avant le code d'une commande Austral |
| `austral.event.console.execute.after` | Après, si elle a réussi |

L'objet reçu, `ConsoleEvent`, ne contient aucune donnée. Voir [les conditions](commandes.md#événements).

## Listeners Doctrine

| Service | Rôle |
|---------|------|
| `Gedmo\Timestampable\TimestampableListener` | Dates automatiques |
| `Gedmo\Sortable\SortableListener` | Positions automatiques |

## `ServicesStatusChecker`

| Méthode | Rôle |
|---------|------|
| `getServiceIsRunByCommand(string $command): bool` | La commande est-elle active ? |
| `beat(string $command): void` | Signale que la commande est active |
| `stop(string $command): void` | Signale son arrêt |
| `getTtl(): int` | Durée de validité d'un signal |

## Migrer depuis la 3.1

Les changements incompatibles sont dans le fichier `UPGRADE-4.0.md` du dépôt. À retenir :

- la commande `austral:tools:status-checker` n'existe plus : retirez-la de Docker ou de supervisor ;
- les commandes ne reçoivent plus le conteneur de services ;
- `AustralTools::encrypte()` et `decrypte()` sont supprimées.
