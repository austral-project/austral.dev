# tools-bundle

`austral/tools-bundle` rassemble les outils communs à tous les bundles d'Austral. Il est installé automatiquement avec eux.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, configuration |
| [Le worker Messenger](worker-messenger.md) | Mise en production | Savoir si le worker tourne, plusieurs conteneurs |
| [Écrire une commande](commandes.md) | Développeurs | Classe de base des commandes, messages, barre de progression |
| [Twig](twig.md) | Intégrateurs | Filtres et fonctions |
| [AustralTools](australtools.md) | Développeurs | Textes, fichiers, tableaux |
| [Outils pour un bundle](outils-pour-un-bundle.md) | Auteurs de bundles | Configuration lue par clé, mesures de temps |
| [Référence](reference.md) | Tous | Services, événements, configuration |

**Pour créer un site**, lisez surtout la page sur le worker : elle évite des emails envoyés au mauvais moment en production.

## Prérequis

- PHP 8.4 ou plus, avec l'extension `fileinfo`
- Symfony 7.4

## Installation

```bash
composer require austral/tools-bundle
```

Sans Symfony Flex, déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
];
```

## Configuration

Tout est facultatif. Voici les valeurs par défaut :

```yaml
# config/packages/austral_tools.yaml
austral_tools:
    status:
        cache_pool: cache.app   # où le worker signale qu'il est actif
        ttl: 30                 # secondes sans signal avant de le considérer arrêté (10 au minimum)
```

Ces réglages sont expliqués dans [Le worker Messenger](worker-messenger.md).

## Tri et dates automatiques

Quand DoctrineBundle est installé, le bundle active deux extensions de Gedmo :

- **Timestampable** : dates de création et de modification, utilisées par `EntityTimestampableTrait` d'entity-bundle ;
- **Sortable** : position d'un élément dans une liste triable (`#[Gedmo\SortablePosition]`, `#[Gedmo\SortableGroup]`).

> Si vous utilisez aussi `stof/doctrine-extensions-bundle`, n'y activez pas `sortable` ni `timestampable` : ils s'exécuteraient deux fois. Les autres extensions de Gedmo ne sont pas activées par Austral.
