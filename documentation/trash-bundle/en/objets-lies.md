# Linked objects

[Contents](README.md)

The trash does what a real deletion would do. It reads the links in the Doctrine mapping: there is nothing more to declare.

## What becomes of each link

| Link to the deleted item | Effect |
|------------------------------|-------|
| `onDelete: 'CASCADE'` or `cascade: ['remove']`, entity with a trash | Follows the item to the trash, then is restored or deleted with it |
| `onDelete: 'CASCADE'` or `cascade: ['remove']`, entity **without** a trash | Does not change, then disappears at the permanent deletion |
| Optional field, `onDelete: 'SET NULL'` | Emptied, then given back at the restoration if it is still empty |
| Any other link from a visible item | **The deletion is refused**, the message says who uses the item |

The translations follow their item. The collections (`ManyToMany`) lose the item and get it back at the restoration.

## Example

A recipe has steps, a category and menus that offer it:

```php
// Step: deleted with its recipe
class Step extends Entity implements TrashableInterface
{
  #[ORM\ManyToOne(targetEntity: Recipe::class, inversedBy: 'steps')]
  #[ORM\JoinColumn(name: 'recipe_id', nullable: false, onDelete: 'CASCADE')]
  protected ?Recipe $recipe = null;
}

// Menu: keeps its place empty if the recipe disappears
class Menu extends Entity
{
  #[ORM\ManyToOne(targetEntity: Recipe::class)]
  #[ORM\JoinColumn(name: 'recipe_id', nullable: true, onDelete: 'SET NULL')]
  protected ?Recipe $recipe = null;
}

// Recipe: the category is required and without onDelete
class Recipe extends Entity implements TrashableInterface
{
  #[ORM\ManyToOne(targetEntity: Category::class)]
  #[ORM\JoinColumn(name: 'category_id', nullable: false)]
  protected ?Category $category = null;
}
```

| Action | Result |
|--------|----------|
| Delete the recipe | The recipe and its steps go to the trash, the menu no longer has a recipe |
| Restore the recipe | The steps come back, the menu gets its recipe back if it has not received another one |
| Delete a category that has recipes | Refused: the message says that it is used, and by what |
| Delete a category whose recipes are in the trash | Refused too, if the deletion is permanent: first restore or delete these recipes |

> Put `TrashableInterface` on the step too. Without it, the step stays visible while its recipe is in the trash, and its link leads to an object that Doctrine cannot load.

## Order of restoration

An item that needs another one still in the trash cannot be restored first. The message gives the item to restore before it.

## Limits

- **Unique values.** An item in the trash keeps its own: a keyname, the path of a URL. Another item cannot take them before the permanent deletion. `UniqueEntity` does not see the hidden item: it is the database that gives the error.
- **Files.** The public files remain accessible at their address. They are deleted with the item, at the permanent deletion.
- **SQL written by hand.** It is not filtered: add your condition on `austral_trash_item`. A result kept in your own cache is not filtered either.
- **Translations.** A query on the translation entity alone finds those of the items in the trash. Join its `master`.
- **Same HTTP request.** `find()` can still give an item that has just been moved to the trash, kept in memory by the entity manager, until `clear()`.
- **Items that follow.** They go to the trash without a check of the rights of the user on them, nor of the `modules` key, as in a real cascading deletion.
- **`SET NULL` and large volumes.** Each linked entity is loaded to be changed. A tag used by thousands of items takes time and memory.
