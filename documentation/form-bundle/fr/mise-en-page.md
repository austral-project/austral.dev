# La mise en page

[Sommaire](README.md)

| Élément | Rôle |
|---------|------|
| Bloc (`Fieldset`) | Une section avec un titre |
| Groupe (`Group`) | Des champs côte à côte ou empilés |
| Fenêtre (`Modal`) | Des champs ouverts par un bouton |

## Les blocs

```php
use Austral\FormBundle\Layout\Fieldset;

$mapper->addFieldset('content', 'recipe.content')
  ->add(Field\TextField::create('title'));

$mapper->addFieldset('publication', 'recipe.publication', Fieldset::POSITION_RIGHT)
  ->setCollapse()
  ->add(Field\SwitchField::create('isPublished'));
```

| Argument | Rôle |
|----------|------|
| 1. nom | Identifiant du bloc |
| 2. titre | Clé de traduction ; le nom si absent, `false` pour aucun titre |
| 3. position | `POSITION_MASTER` (par défaut), `POSITION_RIGHT`, `POSITION_LEFT`, `POSITION_BOTTOM`, `POSITION_NONE` |

- Appeler `addFieldset()` avec un nom qui existe **retourne le bloc existant**, sans changer son titre ni sa position.
- `setCollapse()` : bloc replié à l'ouverture.
- `setTheme(Fieldset::THEME_PRIMARY)` : bloc mis en avant.
- Un champ ajouté directement au mapper va dans un bloc sans titre, en bas.

## Les groupes

```php
use Austral\FormBundle\Layout\Group;

$mapper->addFieldset('content')
  ->add(Field\TextField::create('title'))
  ->addGroup('details')
    ->add(Field\NumberField::create('servings', ['size' => Group::SIZE_COL_4]))
    ->add(Field\SelectField::create('level', $levels, ['size' => Group::SIZE_COL_8]))
    ->end()
  ->add(Field\TextareaField::create('content'));
```

- `end()` revient à l'élément parent. **Sans lui, la suite est ajoutée au groupe.**
- `setDirection(Group::DIRECTION_COLUMN)` empile les champs ; ils sont côte à côte par défaut.
- La ligne a 12 colonnes : `SIZE_COL_1` à `SIZE_COL_12`. `setSize()` fixe la largeur du groupe lui-même.
- Un groupe peut en contenir d'autres.

## Les fenêtres

```php
$mapper->addFieldset('content')
  ->addModal('advanced', options: ['label' => 'recipe.advanced', 'button' => ['picto' => 'austral-picto/settings']])
    ->add(Field\TextField::create('source'));
```

Les champs d'une fenêtre font partie du même formulaire : ils sont enregistrés avec lui.

## L'ordre

Les éléments suivent l'ordre d'ajout. Le deuxième argument de `add()` et `setOrder()` donnent une position. Les autres éléments ont celle de leur ajout : 0, 1, 2…

```php
$fieldset->add(Field\TextField::create('subtitle'), -1);   // avant tous les autres
$mapper->getFieldset('publication')?->setOrder(-1);
```

À position égale, l'élément ajouté en premier passe devant. Pour être sûr d'être le premier, utilisez donc `-1`.

## Afficher selon une condition

```php
$mapper->addFieldset('seo')
  ->setVisible(fn (): bool => $security->isGranted('ROLE_SEO'))
  ->add(Field\TextField::create('refTitle'));

Field\TextField::create('code', ['visible' => $recipe->isPublished()]);
```

Un champ caché **n'est pas dans le formulaire** : il n'est ni affiché ni enregistré, et sa valeur ne change pas. Si quelqu'un l'envoie quand même, le formulaire est refusé.

C'est donc une vraie protection, pas un simple masquage en CSS.

> La condition est lue quand le formulaire est créé. Elle ne réagit pas à ce que l'on tape.

## Titre selon l'entité

```php
$fieldset->setLabelParametersResolver(fn (Fieldset $fieldset, ?object $step): array => ['%position%' => (string) $step?->getPosition()]);
```

La traduction contient `Étape %position%`. Utile surtout dans une [collection](collections.md).

## Bloc réservé aux développeurs

```php
$mapper->addDevFieldset()
  ->setVisible($security->isGranted('ROLE_ROOT'))
  ->add(Field\TextField::create('keyname'));
```

Ce bloc est replié et toujours en premier. Pensez à `setVisible()` : sans lui, tout le monde le voit.

## Réutiliser une partie de formulaire

`adds()` accepte une liste, ce qui permet de partager des champs :

```php
$mapper->addFieldset('seo')->adds($this->seoFields());
```

Un `null` dans la liste est ignoré.

> Deux champs de même nom ne peuvent pas exister : le second **remplace** le premier, où qu'il soit.
