# Reference

[Contents](README.md)

## Complete configuration

```yaml
# config/packages/austral_graphic_items.yaml
austral_graphic_items:
    extend_libraries_picto: []        # your libraries, by name
    #   kitchen:
    #       path: assets/kitchen      # required, from the folder of the project
    entities:
        item:           App\Entity\Austral\GraphicItemsBundle\Item
        item_category:  App\Entity\Austral\GraphicItemsBundle\ItemCategory
```

The sending of the files is set with `austral_entity_file.uploads.graphic_items_picto`: 10 MB, `image/jpg`, `image/jpeg`, `image/png`, `image/gif`, `image/svg` and `image/svg+xml` by default.

The bundle adds by itself, without any action from you:

- the address of each library to `austral_design.picto.sources`;
- its form theme to `twig.form_themes`;
- the link between its interfaces and your entities to `doctrine.orm.resolve_target_entities`;
- its two modules to the back office.

## Routes

| Route | Address | Access |
|-------|---------|-------|
| `austral_graphic_items_icon` | `/graphic-items/icons/{keyname}.svg` | Public |
| `austral_graphic_items_icons` | `/graphic-items/icons.svg` | Public |
| `austral_graphic_items_library` | `/graphic-items/libraries/{library}.json` | `ROLE_ADMIN_ACCESS` |

An unknown icon or library gives a 404 error. `austral-picto` has no JSON: design-bundle already provides it.

The file of an icon is served with `X-Content-Type-Options: nosniff` and a security policy that prevents any script.

An element of the JSON:

```json
{
  "kitchen/whisk": {
    "keyname": "kitchen/whisk",
    "category": "kitchen",
    "categoryEntitled": "kitchen",
    "entitled": "Whisk",
    "source": "<svg …>…</svg>"
  }
}
```

`url` replaces `source` for an image.

## Components and classes to use

| Element | Role |
|---------|------|
| `Austral:GraphicItem` | [Twig component](afficher.md#with-twig) |
| `Bridge\Form\GraphicItemField` | Field of form-bundle |
| `Bridge\Form\GraphicItemType` | Symfony form type |
| `Bridge\List\GraphicItemColumn` | Column of list-bundle |

The classes are in `Austral\GraphicItemsBundle\`.

| Template | Role |
|----------|------|
| `@AustralGraphicItems/components/graphic-item/graphic-item.html.twig` | The component |
| `@AustralGraphicItems/form/graphic-item-theme.html.twig` | The field, block `graphic_item_widget` |
| `@AustralGraphicItems/list/graphic-item-column/graphic-item-column.html.twig` | The cell of a list |

## Services

| Public alias | Class (`Austral\GraphicItemsBundle\…`) |
|--------------|-----------------------------------------|
| `austral.graphic_items.renderer` | `Services\GraphicItemRenderer` |
| `austral.graphic_items.management` | `Services\GraphicItemManagement` |
| `austral.entity_manager.graphic_items.item` | `EntityManager\ItemEntityManager` |
| `austral.entity_manager.graphic_items.item_category` | `EntityManager\ItemCategoryEntityManager` |

The classes can also be injected in a constructor. The two entity managers have `retrieveByKeyname($keyname)`, in addition to the [common methods](../../entity-bundle/en/entity-manager.md).

The one of the icons also has `isKeynameUsed($keyname)` and `freeKeyname($keyname)`, which gives the keyname or the first free one: `logo-2`, `logo-3`…

### GraphicItemManagement

| Method | Result |
|---------|----------|
| `getPicto($keyname)` | A `Picto`, or `null` |
| `getPictos()` | All the icons, by name |
| `getGroups()` | The groups of the selection dialog: `key`, `label`, `translateLabel`, `pictos` |
| `getSources()` | The libraries, by name |
| `getSpriteOutput()` | The content of `/graphic-items/icons.svg` |

### Picto

`getKeyname()`, `getCategory()` (the library), `getTitle()`, `getAlt()` (alternative text of an icon of the back office), `getPath()`, `getIsSVG()`, `getHexa()` (color of the brand, without `#`), `getViewBox()`.

### Tags

| Tag | Role |
|-----|------|
| `austral.graphic_items.picto_source` | [A source of icons](bibliotheques.md#a-source-in-php). Priorities of the bundle: `austral-picto` 300, `simple-icons` 200, your folders 100 |

## Cache

| Content | Where | Update |
|---------|----|-------------|
| Lists of files, their JSON, `icons.svg` file | `cache.system` | `cache:clear` |
| Cleaned SVG files of the back office | `cache.system` | By itself, when the file changes |
| Icons of the back office | None, read once per request | Immediate |

## Roles

| Module | Base role |
|--------|--------------|
| Config | `ROLE_CONFIG` |
| Graphic Items | `ROLE_CONFIG_GRAPHIC_ITEM` |
| Categories | `ROLE_CONFIG_GRAPHIC_ITEM_CATEGORY` |

Each of the last two is completed with `_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE` and `_CHANGE`: see [Rights](../../admin-bundle/en/droits.md#one-role-per-action). Choosing an icon in a form only needs the access to the back office.

## Tables

`austral_graphic_items_item` and `austral_graphic_items_item_category`. The names are in your entities, so you can change them.

## Texts to translate

Domain `austral`, provided in French and in English:

| Key | English text |
|-----|----------------|
| `graphic-item.type.austral-picto` | Austral |
| `graphic-item.type.simple-icon` | Simple Icon |
| `graphic-item.type.custom-picto` | Custom |
| `pages.names.configGraphicItem.singular`, `.plural` | Graphic Item |
| `pages.names.configGraphicItemCategory.singular`, `.plural` | Graphic Item Category |
| `fields.picto.entitled`, `fields.graphicItem.entitled` | Picto |

Domain `validators`:

| Key | Use |
|-----|-------|
| `graphic-item.keyname.used` | Keyname already taken |
| `graphic-item.picto.svg_size` | SVG too large |

The title of a library of the project is its name, without a translation.

The bundle has neither a command, nor an event, nor a Twig function.
