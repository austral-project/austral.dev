# Reference

[Contents](README.md)

## Options of a list

Given to `ListMapperFactory::create($name, $options)` or through `setOptions()`:

| Option | Default | Role |
|--------|------------|------|
| `layout` | `table` | `table` or `list` |
| `translation_domain` | `null` | Domain of the texts |
| `empty_message` | `list.empty` | Text of an empty list, `false` for nothing |
| `attr`, `body_attr` | `[]` | Attributes of the list, of its body |
| `row_url`, `row_class`, `row_attr` | `null` | Functions that receive the item |
| `row_key` | `null` | Identifier of the row; the `id` property by default |
| `row_header` | `null` | Name of the column that names the row for screen readers; the first `ValueColumn` by default, `false` for none |
| `children` | `null` | Function that gives the sub-items |
| `max_depth` | `10` | Levels of sub-items, `0` for none |

The name of the list starts with a letter and only contains letters, digits, `_` and `-`. It is used for the HTML identifiers: `recipes-row-12`, `recipes-title-12`. Two lists of the same page therefore have two names.

## ListMapper

| Method | Role |
|---------|------|
| `add($column)`, `get($name)`, `has($name)`, `remove($name)` | Columns |
| `getColumns()`, `getVisibleColumns()` | Read the columns |
| `addAction()`, `hasAction()`, `removeAction()`, `getActions()` | Buttons of the page |
| `addRowAction()`, `hasRowAction()`, `removeRowAction()`, `getRowActions()` | Buttons of a row |
| `setLayout()`, `children()`, `setRowUrl()`, `setOptions()` | Options |

## Pagination

`new Pagination($page, $perPage, $total, $url)`

| Method | Role |
|---------|------|
| `getPage()`, `getNbPages()` | Page shown, number of pages |
| `getPerPage()`, `getOffset()` | For the query |
| `getTotal()` | Number of items |
| `hasPrevious()`, `hasNext()`, `url($page)` | Navigation |

## Services

| Public alias | Class (`Austral\ListBundle\…`) |
|--------------|---------------------------------|
| `austral.list.mapper_factory` | `Mapper\ListMapperFactory` |
| `austral.list.view_builder` | `View\ListViewBuilder` |

The classes can also be injected in a constructor. A list created with `new ListMapper()` does not dispatch the configuration events.

## Events

Constants of `Austral\ListBundle\Event\ListEvents`:

| Constant | Name | Object received |
|-----------|-----|------------|
| `CONFIGURE_BEFORE` | `austral.list.configure_before` | `ListMapperEvent`: `getMapper()` |
| `CONFIGURE_AFTER` | `austral.list.configure_after` | `ListMapperEvent` |
| `ROW_BUILD` | `austral.list.row.build` | `RowBuildEvent`: `getMapper()`, `getItem()`, `getDepth()`, `getRow()`, `setRow()` |
