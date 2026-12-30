# Modules

[Contents](README.md)

A module is an entry of the back office: its address, its name, its class and its options. It is declared in YAML or with an attribute.

## Three kinds of modules

| Kind | What you give | What you get |
|-------|----------------|------------------|
| Entity | `class` and `entity_manager` | List, form, actions |
| Page | `class` and `actions` | [A free page](pages-et-actions.md#a-page-of-your-own) |
| Container | neither of them, only `children` | A page of tiles to its children |

A container with a single child visible to the user redirects to it.

## In YAML

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        cooking:
            name:           Cuisine
            picto:          austral-picto/book
            navigation:     { position: 10 }
            children:
                recipes:
                    name:               Recipes
                    picto:              austral-picto/file-text
                    class:              App\Admin\RecipeAdmin
                    entity_manager:     App\EntityManager\RecipeEntityManager
                    entity:             App\Entity\Recipe
                    sortable:           true
                    downloadFormats:    [ csv, json ]
                    disabledActions:    [ duplicate ]
```

- `class` is the Admin class, or the identifier of its service.
- `entity_manager` is the identifier of the service: its class, in an ordinary Symfony application.
- Modules can be nested: up to four levels below the first one.

The configuration is checked when the cache is built. A missing class, an unknown service or a misspelled option gives a clear error right away. All the options are in the [reference](reference.md#options-of-a-module).

## With an attribute

For your own modules, you can write everything on the Admin class:

```php
use App\Entity\Category;
use App\EntityManager\CategoryEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Attribute\AsAdminModule;

#[AsAdminModule(
  parent: 'cooking',
  name: 'Categories',
  entityManager: CategoryEntityManager::class,
  entity: Category::class,
  picto: 'austral-picto/tag',
)]
final class CategoryAdmin extends Admin
{
  // ...
}
```

- Without `key`, the name of the class is used: `CategoryAdmin` gives `category`, `ProductCategoryAdmin` gives `product-category`.
- `parent` contains the keys of the parents, separated by `/`. The parent must exist, in YAML or through another attribute.
- The options have the same names as in YAML, except `entityManager` and `securityKey`. `children` only exists in YAML: a child gives its `parent`.
- The attribute can be repeated: one class for several modules.
- The class must be a service, which is automatic in `src/`.

When a module is described in both places, **YAML wins**.

## Key, address, name and translation

| Element | Where it comes from | Example |
|---------|---------------|---------|
| Key | The YAML key | `recipes` |
| Path | The segments of the parents, then its own | `cooking/recipes` |
| Address | The path, after the one of the back office | `/austral-admin/cooking/recipes` |
| Text shown | `pages.names.<path in camelCase>` | `pages.names.cookingRecipes.plural` |
| `name` | The option | Used for the name of the roles, **not** for display |

`route` changes the segment of the address, and so the path, the translation and the roles:

```yaml
recipes:
    route: dishes       # /austral-admin/cooking/dishes, pages.names.cookingDishes
```

```yaml
# translations/austral.en.yaml
pages:
  names:
    cooking: { singular: Cuisine, plural: Cuisine }
    cookingRecipes: { singular: Recipe, plural: Recipes }
```

The plural is used for the menu and the list, the singular for the creation page.

> If the menu shows `pages.names.cookingRecipes.plural`, this translation is missing.

> At the first level, a module cannot have the address `login`, `logout`, `me`, `passkeys`, `password` nor `two-factor`: these are pages of the back office. The cache is not built. Give it another `route`.

## The class of the entity

Always give `entity` when the entity manager is a class of your project. The bundle cannot guess it when it builds the modules. Without it:

- an `EntityField` of another form does not have the [create and edit](classe-admin.md#create-a-related-entity-without-leaving-the-page) buttons;
- the [variants](liste.md#variants) chosen from the class do not find the module.

## Remove actions

```yaml
disabledActions: [ create, duplicate, delete ]
```

| Action | Effect |
|--------|-------|
| `create`, `edit`, `duplicate`, `delete` | Enabled by default |
| `toggle` | Change a value from the list, enabled by default |
| `sort`, `export`, `truncate` | Only exist if `sortable`, `downloadFormats` or `truncate` are set |
| An added action | By its name |

A disabled action no longer has a button nor an address, even for a root user. To close the list itself, disable the module.

## Change a module of a bundle

The bundles declare their modules before your configuration. Use their keys to change an option:

```yaml
austral_admin:
    modules:
        austral_admin_configuration_status: { enabled: false }
        security:
            navigation: { position: 500 }
            children:
                user: { enabled: false }
```

`enabled: false` also removes the children. Be sure to use the **key** of the module, not its address: the key of the module `security/users` is `user`. An unknown key creates a new module, without a warning.

To see the keys and the final result:

```bash
php bin/console debug:config austral_admin modules
php bin/console debug:router | grep austral_admin.module
```

`debug:config` does not show the modules declared with an attribute; `debug:router` shows them all.
