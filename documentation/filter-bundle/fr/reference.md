# Référence

[Sommaire](README.md)

## Services

| Classe à injecter | Alias public | Rôle |
|-------------------|--------------|------|
| `Mapper\FilterMapperFactory` | `austral.filter.mapper_factory` | Créer un mapper |
| `Handler\FilterHandler` | `austral.filter.handler` | Lire les valeurs |
| `Doctrine\DoctrineFilterApplier` | `austral.filter.doctrine_applier` | Appliquer les conditions |
| `View\FilterViewBuilder` | `austral.filter.view_builder` | Préparer l'affichage |

Les classes sont dans `Austral\FilterBundle`.

## Options du mapper

| Option | Par défaut | Rôle |
|--------|------------|------|
| `parameter` | `filters` | Nom du paramètre : `filters[groupe][champ]` |
| `translation_domain` | `messages` | Domaine des textes |
| `reset_parameters` | `['page']` | Paramètres retirés quand un filtre change |

Le nom du mapper commence par une lettre et contient lettres, chiffres, `_` et `-`. Celui d'un groupe : lettres, chiffres et `_`.

## FilterMapper

| Méthode | Rôle |
|---------|------|
| `filter($nom = 'default', $titre = null)` | Le groupe, créé au besoin |
| `has($nom)`, `get($nom)`, `remove($nom)`, `getGroups()` | Groupes |
| `getName()`, `getOption($nom)`, `getOptions()` | Nom et options |

## FilterGroup

| Méthode | Rôle |
|---------|------|
| `add($filtre)`, `has($nom)`, `get($nom)`, `remove($nom)` | Filtres |
| `getFilters()`, `getVisibleFilters()` | Lire les filtres |
| `getName()`, `getLabel()`, `setLabel()` | Nom et titre (`false` : titre par défaut du thème) |
| `end()` | Revenir au mapper |

## FilterState

Résultat de `FilterHandler::handle($mapper, $request)`. Sans argument, c'est le groupe `default`.

| Méthode | Rôle |
|---------|------|
| `getValues($groupe)` | Valeurs par nom de filtre |
| `getValue($groupe, $filtre)` | Une valeur, ou `null` |
| `hasValues($groupe)` | Au moins un filtre actif |
| `getCriteria($groupe)` | Conditions à appliquer |
| `getForm($groupe)` | Formulaire |
| `getQuery()`, `getMapper()` | Paramètres de l'adresse, mapper |

Un groupe inconnu lève une `InvalidArgumentException`.

## Événements

Constantes de `Austral\FilterBundle\Event\FilterEvents` :

| Constante | Nom | Événement |
|-----------|-----|-----------|
| `CONFIGURE_BEFORE` | `austral.filter.configure_before` | `FilterMapperEvent` |
| `CONFIGURE_AFTER` | `austral.filter.configure_after` | `FilterMapperEvent` |
| `CRITERIA` | `austral.filter.criteria` | `CriteriaEvent` |

## Textes à traduire

| Clé | Utilisée par |
|-----|--------------|
| `fields.<nom>.entitled` | Titre d'un filtre |
| `fields.<nom>.from.entitled`, `fields.<nom>.to.entitled` | `RangeFilter` |
| `filter.title` | Titre du formulaire |
| `filter.submit`, `filter.clear` | Boutons |
| `filter.remove` | Lien d'un filtre actif, avec `%label%` et `%value%` |
| `filter.all` | Choix vide |
| `filter.search.entitled` | `SearchFilter` |
| `filter.boolean.yes`, `filter.boolean.no`, `filter.boolean.empty` | `BooleanFilter` |
| `filter.exists.yes`, `filter.exists.no` | `ExistsFilter` |
| `filter.period.<période>` | `PeriodFilter` |

> En YAML, écrivez les clés `'yes'` et `'no'` entre guillemets.
