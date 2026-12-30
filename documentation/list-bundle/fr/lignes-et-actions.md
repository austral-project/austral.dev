# Lignes, boutons et pages

[Sommaire](README.md)

## Rendre une ligne cliquable

```php
$mapper->setRowUrl(fn (Recipe $recipe): string => $this->generateUrl('app_recipe_show', ['id' => $recipe->getId()]));
```

Retournez `null` pour une ligne sans lien. Le clic a besoin du JavaScript de design-bundle : ajoutez aussi un bouton, utilisable au clavier.

## Classe et attributs d'une ligne

```php
$mapper->setOptions([
  'row_class' => fn (Recipe $recipe): ?string => $recipe->isPublished() ? null : 'is-draft',
  'row_attr' => fn (Recipe $recipe): array => ['data-level' => $recipe->getLevel()],
]);
```

## Les boutons

```php
use Austral\Contracts\Action\Action;

$mapper->addRowAction(new Action('edit', [
  'url' => fn (Recipe $recipe): string => $this->generateUrl('app_recipe_edit', ['id' => $recipe->getId()]),
  'picto' => 'austral-picto/edit',
  'granted' => fn (Recipe $recipe): bool => $this->isGranted('EDIT', $recipe),
]), 10);
```

| Méthode | Bouton |
|---------|--------|
| `addRowAction($action, $position)` | Sur chaque ligne |
| `addAction($action, $position)` | Sur la page : « Ajouter », « Exporter » |

- Le nombre donne la position, le plus petit d'abord.
- Une action de même nom **remplace** la précédente.
- Une action sans `granted` est visible par tous. Le contrôleur doit vérifier le droit lui aussi.

> **Les boutons de la page ne sont pas affichés avec la liste.** Placez-les où vous voulez, à partir de `list.actions` :

```twig
{% for action in list.actions %}
  <a href="{{ action.url }}">{{ action.label|trans(action.label_parameters, action.translation_domain ?? list.translation_domain) }}</a>
{% endfor %}
```

| Option d'une action | Par défaut | Rôle |
|---------------------|------------|------|
| `label` | `actions.<nom>` | Texte |
| `url` | | Adresse, ou fonction |
| `picto`, `theme`, `color` | | Apparence |
| `granted` | `true` | Droit, ou fonction |
| `target` | | `_blank` pour un nouvel onglet |
| `is_internal` | `true` | `false` : lien normal, sans le chargement partiel de design-bundle. À mettre pour un fichier à télécharger ou un autre site |
| `attr` | `[]` | Attributs, ou fonction |
| `keyboard_shortcut` | | Raccourci clavier |

Une suppression ne doit jamais être un simple lien. Envoyez vers une page de confirmation, ou servez-vous de l'administration.

### Regrouper des boutons

```php
use Austral\Contracts\Action\ActionGroup;

$group = new ActionGroup('more');
$group
  ->add(new Action('duplicate', ['url' => fn (Recipe $recipe): string => "/recettes/{$recipe->getId()}/copie"]))
  ->add(new Action('archive', ['url' => fn (Recipe $recipe): string => "/recettes/{$recipe->getId()}/archive"]));
$mapper->addRowAction($group, 20);
```

Le groupe est caché quand aucune de ses actions n'est permise.

## Les sous-éléments

```php
$mapper
  ->setLayout(ListMapper::LAYOUT_LIST)
  ->children(fn (Page $page): iterable => $page->getChildren());
```

- `LAYOUT_LIST` affiche des listes imbriquées, que l'on ouvre et ferme. `LAYOUT_TABLE`, par défaut, met les sous-éléments à la suite.
- Ne donnez alors que les éléments du premier niveau : les autres viennent par `children()`.
- La profondeur s'arrête à 10 niveaux (`max_depth`), et une boucle est ignorée.

## Les pages

```php
$pagination = new Pagination($page, 20, $total, fn (int $page): string => $this->generateUrl('app_recipe_list', ['page' => $page]));
$recipes = $repository->findBy([], $order, $pagination->getPerPage(), $pagination->getOffset());
```

- **Comptez d'abord, chargez ensuite** : une page qui n'existe pas (`?page=99`) est ramenée à la dernière.
- Gardez les filtres et le tri dans l'adresse de chaque page.
- La navigation n'apparaît que s'il y a plus d'une page.

## Exporter

```php
foreach ($recipes as $recipe)
{
  fputcsv($file, $listViewBuilder->values($mapper, $recipe), escape: '');
}
```

`values()` donne les valeurs des colonnes visibles, dates mises en forme. Les clés de traduction et les libellés des choix ne sont pas traduits.

> Dans un tableur, un texte qui commence par `=`, `+`, `-` ou `@` est exécuté comme une formule. Protégez les textes saisis par des visiteurs, en ajoutant par exemple une apostrophe devant.
