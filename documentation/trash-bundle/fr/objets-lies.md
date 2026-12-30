# Objets liés

[Sommaire](README.md)

La corbeille fait ce que ferait une vraie suppression. Elle lit les liens dans le mapping Doctrine : il n'y a rien à déclarer en plus.

## Ce que devient chaque lien

| Lien vers l'élément supprimé | Effet |
|------------------------------|-------|
| `onDelete: 'CASCADE'` ou `cascade: ['remove']`, entité avec corbeille | Suit l'élément à la corbeille, puis est restaurée ou supprimée avec lui |
| `onDelete: 'CASCADE'` ou `cascade: ['remove']`, entité **sans** corbeille | Ne change pas, puis disparaît à la suppression définitive |
| Champ facultatif, `onDelete: 'SET NULL'` | Vidé, puis rendu à la restauration s'il est encore vide |
| Tout autre lien d'un élément visible | **La suppression est refusée**, le message dit qui utilise l'élément |

Les traductions suivent leur élément. Les collections (`ManyToMany`) perdent l'élément et le retrouvent à la restauration.

## Exemple

Une recette a des étapes, une catégorie et des menus qui la proposent :

```php
// Étape : supprimée avec sa recette
class Step extends Entity implements TrashableInterface
{
  #[ORM\ManyToOne(targetEntity: Recipe::class, inversedBy: 'steps')]
  #[ORM\JoinColumn(name: 'recipe_id', nullable: false, onDelete: 'CASCADE')]
  protected ?Recipe $recipe = null;
}

// Menu : garde sa place vide si la recette disparaît
class Menu extends Entity
{
  #[ORM\ManyToOne(targetEntity: Recipe::class)]
  #[ORM\JoinColumn(name: 'recipe_id', nullable: true, onDelete: 'SET NULL')]
  protected ?Recipe $recipe = null;
}

// Recette : la catégorie est obligatoire et sans onDelete
class Recipe extends Entity implements TrashableInterface
{
  #[ORM\ManyToOne(targetEntity: Category::class)]
  #[ORM\JoinColumn(name: 'category_id', nullable: false)]
  protected ?Category $category = null;
}
```

| Action | Résultat |
|--------|----------|
| Supprimer la recette | La recette et ses étapes vont à la corbeille, le menu n'a plus de recette |
| Restaurer la recette | Les étapes reviennent, le menu retrouve sa recette s'il n'en a pas reçu une autre |
| Supprimer une catégorie qui a des recettes | Refusé : « … ne peut pas être supprimé, il est utilisé par : … » |
| Supprimer une catégorie dont les recettes sont à la corbeille | Refusé aussi, si la suppression est définitive : restaurez ou supprimez d'abord ces recettes |

> Mettez `TrashableInterface` sur l'étape aussi. Sans elle, l'étape reste visible pendant que sa recette est à la corbeille, et son lien mène à un objet que Doctrine ne peut pas charger.

## Ordre de restauration

Un élément qui a besoin d'un autre encore à la corbeille ne peut pas être restauré le premier. Le message donne l'élément à restaurer d'abord.

## Limites

- **Valeurs uniques.** Un élément à la corbeille garde les siennes : une clé, le chemin d'une URL. Un autre élément ne peut pas les prendre avant la suppression définitive. `UniqueEntity` ne voit pas l'élément caché : c'est la base qui donne l'erreur.
- **Fichiers.** Les fichiers publics restent accessibles à leur adresse. Ils sont supprimés avec l'élément, à la suppression définitive.
- **SQL écrit à la main.** Il n'est pas filtré : ajoutez votre condition sur `austral_trash_item`. Un résultat gardé dans votre propre cache ne l'est pas non plus.
- **Traductions.** Une requête sur la seule entité des traductions trouve celles des éléments à la corbeille. Joignez son `master`.
- **Même requête HTTP.** `find()` peut encore donner un élément tout juste mis à la corbeille, gardé en mémoire par l'entity manager, jusqu'à `clear()`.
- **Éléments qui suivent.** Ils vont à la corbeille sans vérifier les droits de l'utilisateur sur eux, ni la clé `modules`, comme dans une vraie suppression en cascade.
- **`SET NULL` et gros volumes.** Chaque entité liée est chargée pour être modifiée. Une étiquette utilisée par des milliers d'éléments demande du temps et de la mémoire.
