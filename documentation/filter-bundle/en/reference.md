# Reference

[Contents](README.md)

## Services

| Class to inject | Public alias | Role |
|-------------------|--------------|------|
| `Mapper\FilterMapperFactory` | `austral.filter.mapper_factory` | Create a mapper |
| `Handler\FilterHandler` | `austral.filter.handler` | Read the values |
| `Doctrine\DoctrineFilterApplier` | `austral.filter.doctrine_applier` | Apply the conditions |
| `View\FilterViewBuilder` | `austral.filter.view_builder` | Prepare the display |

The classes are in `Austral\FilterBundle`.

## Options of the mapper

| Option | Default | Role |
|--------|------------|------|
| `parameter` | `filters` | Name of the parameter: `filters[group][field]` |
| `translation_domain` | `messages` | Domain of the texts |
| `reset_parameters` | `['page']` | Parameters removed when a filter changes |

The name of the mapper starts with a letter and contains letters, digits, `_` and `-`. The one of a group: letters, digits and `_`.

## FilterMapper

| Method | Role |
|---------|------|
| `filter($name = 'default', $title = null)` | The group, created if needed |
| `has($name)`, `get($name)`, `remove($name)`, `getGroups()` | Groups |
| `getName()`, `getOption($name)`, `getOptions()` | Name and options |

## FilterGroup

| Method | Role |
|---------|------|
| `add($filter)`, `has($name)`, `get($name)`, `remove($name)` | Filters |
| `getFilters()`, `getVisibleFilters()` | Read the filters |
| `getName()`, `getLabel()`, `setLabel()` | Name and title (`false`: default title of the theme) |
| `end()` | Go back to the mapper |

## FilterState

Result of `FilterHandler::handle($mapper, $request)`. Without an argument, it is the `default` group.

| Method | Role |
|---------|------|
| `getValues($group)` | Values by name of filter |
| `getValue($group, $filter)` | One value, or `null` |
| `hasValues($group)` | At least one active filter |
| `getCriteria($group)` | Conditions to apply |
| `getForm($group)` | Form |
| `getQuery()`, `getMapper()` | Parameters of the address, mapper |

An unknown group throws an `InvalidArgumentException`.

## Events

Constants of `Austral\FilterBundle\Event\FilterEvents`:

| Constant | Name | Event |
|-----------|-----|-----------|
| `CONFIGURE_BEFORE` | `austral.filter.configure_before` | `FilterMapperEvent` |
| `CONFIGURE_AFTER` | `austral.filter.configure_after` | `FilterMapperEvent` |
| `CRITERIA` | `austral.filter.criteria` | `CriteriaEvent` |

## Texts to translate

| Key | Used by |
|-----|--------------|
| `fields.<name>.entitled` | Title of a filter |
| `fields.<name>.from.entitled`, `fields.<name>.to.entitled` | `RangeFilter` |
| `filter.title` | Title of the form |
| `filter.submit`, `filter.clear` | Buttons |
| `filter.remove` | Link of an active filter, with `%label%` and `%value%` |
| `filter.all` | Empty choice |
| `filter.search.entitled` | `SearchFilter` |
| `filter.boolean.yes`, `filter.boolean.no`, `filter.boolean.empty` | `BooleanFilter` |
| `filter.exists.yes`, `filter.exists.no` | `ExistsFilter` |
| `filter.period.<period>` | `PeriodFilter` |

> In YAML, write the keys `'yes'` and `'no'` between quotes.
