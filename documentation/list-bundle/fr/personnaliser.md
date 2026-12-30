# Personnaliser

[Sommaire](README.md)

> Page destinée aux auteurs de bundles et de thèmes.

## Modifier la liste d'un autre bundle

`ListMapperFactory` envoie `CONFIGURE_AFTER` quand la description est finie :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\ListBundle\Column\ValueColumn;
use Austral\ListBundle\Event\ListEvents;
use Austral\ListBundle\Event\ListMapperEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ListEvents::CONFIGURE_AFTER)]
final class RecipeListListener
{
  public function __invoke(ListMapperEvent $event): void
  {
    $mapper = $event->getMapper();
    if ('recipes' === $mapper->getName())
    {
      $mapper->add(new ValueColumn('servings'))->removeRowAction('archive');
    }
  }
}
```

`add()` ajoute à la fin et refuse un nom déjà pris. Pour remplacer une colonne, retirez-la d'abord ; elle passera alors en dernier.

`CONFIGURE_BEFORE` arrive avant la description, pour ajouter les premières colonnes.

## Modifier chaque ligne

`ROW_BUILD` donne la vue d'une ligne avant son ajout :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Recipe;
use Austral\ListBundle\Event\ListEvents;
use Austral\ListBundle\Event\RowBuildEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: ListEvents::ROW_BUILD)]
final class RecipeRowListener
{
  public function __invoke(RowBuildEvent $event): void
  {
    $recipe = $event->getItem();
    if ($recipe instanceof Recipe && !$recipe->isPublished())
    {
      $row = $event->getRow();
      $row['class'] = trim(($row['class'] ?? '').' is-draft');
      $event->setRow($row);
    }
  }
}
```

Les sous-éléments passent avant leur parent. Cet événement arrive pour chaque ligne de **toutes** les listes : vérifiez la classe, et n'y faites pas de requête.

## Créer une colonne

```php
<?php

declare(strict_types=1);

namespace App\List;

use Austral\ListBundle\Column\Column;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class RatingColumn extends Column
{
  protected string $widget = 'rating';

  protected function configureOptions(OptionsResolver $resolver): void
  {
    parent::configureOptions($resolver);
    $resolver->setDefault('max', 5);
    $resolver->setAllowedTypes('max', 'int');
  }

  public function buildVars(object|array $item, mixed $value, string $cellId): array
  {
    return ['max' => $this->options['max'], 'stars' => str_repeat('★', (int) $value)];
  }
}
```

- `$widget` donne le nom du bloc du thème : `austral_list_cell_rating`.
- `buildVars()` donne ses variables, lues dans `cell.vars`.
- `viewValue()` change la valeur affichée et exportée.

Sans ce bloc dans le thème, la valeur est affichée comme un texte.

## Écrire un thème

Étendez celui de design-bundle et changez les blocs utiles :

```twig
{# templates/recipe/theme.html.twig #}
{% extends '@AustralDesign/list/austral-list.html.twig' %}

{% block austral_list_cell_rating %}
  <span aria-label="{{ cell.value }} sur {{ cell.vars.max }}">{{ cell.vars.stars }}</span>
{% endblock %}
```

```twig
{{ include('recipe/theme.html.twig', {list: list}) }}
```

| Bloc | Contenu |
|------|---------|
| `austral_list_table`, `austral_list_list` | Les deux présentations |
| `austral_list_header`, `austral_list_table_row`, `austral_list_list_row` | Titre, ligne |
| `austral_list_cell_<widget>` | Cellule : `value`, `date`, `image`, `choices`, `switch` |
| `austral_list_action`, `austral_list_action_button` | Boutons |
| `austral_list_pagination` | Pages |

Sans design-bundle, écrivez votre propre template à partir de `list` : `headers`, `rows` (avec `cells` et `actions`), `actions` et `pagination`. Le détail des clés est dans le [README du bundle](https://github.com/austral-project/list-bundle#view-contract). Échappez les attributs (`attr`).
