# La liste

[Sommaire](README.md)

`configureListMapper()` reçoit une liste où les boutons sont déjà en place. Vous ajoutez les colonnes. Tous les types sont dans [list-bundle](../../list-bundle/fr/colonnes.md).

Sans colonne, la liste affiche le texte de chaque entité (`__toString()`).

## Les boutons

| Bouton | Nom | Condition |
|--------|-----|-----------|
| Ajouter | `create` | |
| Exporter | `export_csv`, `export_json`, `export_xlsx` | `downloadFormats` |
| Tout supprimer | `truncate` | `truncate: true` |
| Modifier, et le clic sur la ligne | `edit` | |
| Vos actions | leur nom | `extendActions` |
| Dupliquer | `duplicate` | |
| Supprimer | `delete` | |

Chacun n'apparaît que si l'utilisateur en a le droit. Un clic droit sur une ligne ouvre aussi ses actions.

```php
$event->getMapper()
  ->removeAction('create')          // bouton de la page
  ->removeRowAction('duplicate');   // bouton de chaque ligne
```

> Retirer un bouton ne ferme pas son adresse. Pour interdire l'action, utilisez `disabledActions` ou les [droits](droits.md).

## Changer une valeur depuis la liste

`$event->toggle()` donne à la colonne son adresse et son droit :

```php
$event->getMapper()
  ->add(new SwitchColumn('isPublished', $event->toggle('isPublished')))
  ->add(new ChoicesColumn('level', ['choices' => $choices] + $event->toggle('level')));
```

Sans le droit « modifier depuis la liste », la valeur est affichée mais ne se change pas. Seules ces colonnes peuvent être changées, avec leurs propres valeurs.

La validation de l'entité n'est pas lancée. Contrôlez au besoin dans l'événement `TOGGLE`.

Pour changer plusieurs lignes à la fois : [Actions en masse](actions-en-masse.md).

## Nombre d'éléments par page

Trente par défaut. Pour tout le projet : `austral_admin.list.per_page`. Pour un module :

```php
$event->setPerPage(50);   // 0 : tout sur une page
```

## Les sections

Une section est une partie de la liste, avec sa requête, sa pagination et ses filtres :

```php
use Doctrine\ORM\QueryBuilder;

$event
  ->addSection('drafts', 'sections.drafts', static fn (QueryBuilder $queryBuilder, string $alias) => $queryBuilder->andWhere("{$alias}.isPublished = false"), 10)
  ->addSection('default', 'sections.published', static fn (QueryBuilder $queryBuilder, string $alias) => $queryBuilder->andWhere("{$alias}.isPublished = true"));
```

Dans l'ordre : le nom, le titre (`false` pour aucun), la requête, et le nombre d'éléments par page.

Un groupe de filtres du même nom filtre la section. Les autres sections suivent le groupe `default` :

```php
$event->getMapper()->filter('drafts')->add(new SearchFilter('search', ['properties' => ['title']]));
```

Toutes les sections ont les mêmes colonnes et les mêmes boutons.

## Trier à la main

```yaml
sortable: true          # champ « position »
sortable: rank          # ou un autre champ
```

L'entité doit avoir ce champ, un entier. La liste est alors triée par position, et une poignée permet de déplacer chaque ligne. Le nouvel ordre est enregistré à chaque déplacement, et toutes les entités du module sont renumérotées 1, 2, 3…

- Il faut le droit de modifier.
- Une entité neuve garde la valeur par défaut de son champ. Avec `0`, elle arrive en tête. La méthode `placeLast()` de l'[exemple complet](classe-admin.md#exemple-complet) la met à la fin.
- Un `orderBy()` dans `configureQuery()` remplace le tri par position : retirez-le pour ce module.
- Une liste avec des sous-éléments se trie seulement dans la présentation `ListMapper::LAYOUT_LIST`, niveau par niveau.

## Exporter

```yaml
downloadFormats: [ csv, json, xlsx ]
```

Le format `xlsx` demande `composer require phpoffice/phpspreadsheet`.

Le fichier contient les colonnes visibles de la liste. Pour en ajouter ou changer son nom :

```php
public function getEvents(): array
{
  return [AdminEvents::EXPORT_CONFIGURE => 'configureExport'];
}

protected function configureExport(ExportAdminEvent $event): void
{
  $event->getMapper()->add(new ValueColumn('content'));
  $event->setFilename('recettes');
}
```

- Un oui/non sort en `1` ou `0`, un choix avec sa valeur, pas son libellé.
- Le bouton garde les filtres actifs de la liste. Le fichier contient toutes les pages, pas seulement celle qui est affichée.
- Toutes les sections sont réunies. Seul le groupe de filtres `default` est appliqué, pas celui d'une section.
- Un texte qui commence par `=`, `+`, `-` ou `@` est protégé : un tableur ne l'exécute pas.
- Le séparateur du CSV se règle avec `austral_admin.export.csv_delimiter`.

## Dupliquer

La copie est faite par votre entity manager, puis enregistrée et ouverte. Changez-la avant l'enregistrement avec l'événement [`DUPLICATE`](classe-admin.md#réagir-aux-actions), par exemple pour un champ unique. L'entité doit étendre `Entity` d'entity-bundle ; sinon, retirez l'action avec `disabledActions`.

## Tout supprimer

`truncate: true` ajoute un bouton qui supprime toutes les entités du module, y compris celles des autres pages et celles que les filtres cachent. `configureQuery()` et la variante choisie sont respectées.

## Variantes

Une variante est une version filtrée d'un module : les recettes d'une catégorie, les pages d'un site. L'utilisateur choisit d'abord la variante, sur une page de tuiles, puis travaille dedans. L'adresse la contient.

Ici, un second module montre les mêmes recettes, rangées par catégorie. Déclarez-le comme `recipes`, avec la clé `recipes-by-category`, puis écrivez son fournisseur de variantes :

```php
<?php

declare(strict_types=1);

namespace App\Admin\Variant;

use App\Entity\Recipe;
use App\EntityManager\CategoryEntityManager;
use Austral\AdminBundle\Module\Module;
use Austral\AdminBundle\Module\ModuleDefinition;
use Austral\AdminBundle\Variant\ModuleVariant;
use Austral\AdminBundle\Variant\ModuleVariantProviderInterface;
use Doctrine\ORM\QueryBuilder;

final class CategoryVariantProvider implements ModuleVariantProviderInterface
{
  public function __construct(private readonly CategoryEntityManager $categories)
  {
  }

  public static function supports(ModuleDefinition $definition): bool
  {
    return 'recipes-by-category' === $definition->getKey();
  }

  public function variants(Module $module, array $parents): iterable
  {
    foreach ($this->categories->selectAll() as $category)
    {
      yield new ModuleVariant(
        $category->getId(),
        (string) $category->getName(),
        query: static fn (QueryBuilder $queryBuilder, string $alias) => $queryBuilder
          ->andWhere("{$alias}.category = :category")
          ->setParameter('category', $category),
        create: static fn (Recipe $recipe) => $recipe->setCategory($category),
      );
    }
  }
}
```

| Argument de `ModuleVariant` | Rôle |
|-----------------------------|------|
| `key` | Segment de l'adresse : lettres, chiffres, `_` et `-` |
| `name` | Texte affiché, non traduit |
| `query` | Filtre toutes les requêtes du module |
| `create` | Prépare une entité neuve |
| `picto`, `image`, `attributes` | Apparence de la tuile |

- La classe est reconnue toute seule comme service. `supports()` est appelée une seule fois, à la construction du cache.
- `query` est essentielle : elle empêche d'ouvrir une recette d'une autre catégorie.
- S'il n'y a qu'une variante, l'utilisateur y va directement.
- Deux fournisseurs pour un même module donnent deux niveaux. Celui dont le tag `austral.admin.module_variants` a la plus grande priorité vient en premier.
- Implémentez `NavigationVariantProviderInterface` à la place pour montrer aussi les variantes dans le menu, à partir de deux.
- Les droits restent ceux du module, pas de la variante.
- Une adresse de création ou d'édition a besoin de la variante : `$modules->create('recipes-by-category', [$category->getId()])` donne le module à utiliser avec `AdminUrlGenerator`.
