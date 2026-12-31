# Référence

[Sommaire](README.md)

## Options d'une liste

Données à `ListMapperFactory::create($name, $options)` ou par `setOptions()` :

| Option | Par défaut | Rôle |
|--------|------------|------|
| `layout` | `table` | `table` ou `list` |
| `translation_domain` | `null` | Domaine des textes |
| `empty_message` | `list.empty` | Texte d'une liste vide, `false` pour rien |
| `attr`, `body_attr` | `[]` | Attributs de la liste, de son corps |
| `row_url`, `row_class`, `row_attr` | `null` | Fonctions qui reçoivent l'élément |
| `row_key` | `null` | Identifiant de la ligne ; la propriété `id` par défaut |
| `row_header` | `null` | Nom de la colonne qui nomme la ligne pour les lecteurs d'écran ; la première `ValueColumn` par défaut, `false` pour aucune |
| `children` | `null` | Fonction qui donne les sous-éléments |
| `max_depth` | `10` | Niveaux de sous-éléments, `0` pour aucun |

Le nom de la liste commence par une lettre et ne contient que lettres, chiffres, `_` et `-`. Il sert aux identifiants HTML : `recipes-row-12`, `recipes-title-12`. Deux listes d'une même page ont donc deux noms.

## ListMapper

| Méthode | Rôle |
|---------|------|
| `add($column)`, `get($name)`, `has($name)`, `remove($name)` | Colonnes |
| `getColumns()`, `getVisibleColumns()` | Lire les colonnes |
| `addAction()`, `hasAction()`, `removeAction()`, `getActions()` | Boutons de la page |
| `addRowAction()`, `hasRowAction()`, `removeRowAction()`, `getRowActions()` | Boutons d'une ligne |
| `setLayout()`, `children()`, `setRowUrl()`, `setOptions()` | Options |

## Pagination

`new Pagination($page, $perPage, $total, $url)`

| Méthode | Rôle |
|---------|------|
| `getPage()`, `getNbPages()` | Page affichée, nombre de pages |
| `getPerPage()`, `getOffset()` | Pour la requête |
| `getTotal()` | Nombre d'éléments |
| `hasPrevious()`, `hasNext()`, `url($page)` | Navigation |

## Services

| Alias public | Classe (`Austral\ListBundle\…`) |
|--------------|---------------------------------|
| `austral.list.mapper_factory` | `Mapper\ListMapperFactory` |
| `austral.list.view_builder` | `View\ListViewBuilder` |

Les classes s'injectent aussi dans un constructeur. Une liste créée avec `new ListMapper()` n'envoie pas les événements de configuration.

## Événements

Constantes de `Austral\ListBundle\Event\ListEvents` :

| Constante | Nom | Objet reçu |
|-----------|-----|------------|
| `CONFIGURE_BEFORE` | `austral.list.configure_before` | `ListMapperEvent` : `getMapper()` |
| `CONFIGURE_AFTER` | `austral.list.configure_after` | `ListMapperEvent` |
| `ROW_BUILD` | `austral.list.row.build` | `RowBuildEvent` : `getMapper()`, `getItem()`, `getDepth()`, `getRow()`, `setRow()` |
