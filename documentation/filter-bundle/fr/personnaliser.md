# Personnaliser

[Sommaire](README.md)

> Page destinée aux auteurs de bundles et de thèmes.

## Modifier les filtres d'un autre bundle

`FilterMapperFactory` envoie `CONFIGURE_AFTER` quand la description est finie :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\FilterBundle\Event\FilterEvents;
use Austral\FilterBundle\Event\FilterMapperEvent;
use Austral\FilterBundle\Filter\PeriodFilter;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FilterEvents::CONFIGURE_AFTER)]
final class RecipeFilterListener
{
  public function __invoke(FilterMapperEvent $event): void
  {
    $mapper = $event->getMapper();
    if ('recipes' === $mapper->getName())
    {
      $mapper->filter()
        ->remove('category')
        ->add(new PeriodFilter('updatedAt'));
    }
  }
}
```

`add()` ajoute à la fin et refuse un nom déjà pris : retirez d'abord l'ancien filtre. `CONFIGURE_BEFORE` arrive avant la description.

## Créer un filtre

Étendez `Filter` et écrivez ces méthodes :

```php
<?php

declare(strict_types=1);

namespace App\Filter;

use Austral\FilterBundle\Criteria\CriteriaGroup;
use Austral\FilterBundle\Criteria\Criterion;
use Austral\FilterBundle\Criteria\Operator;
use Austral\FilterBundle\Filter\Filter;
use Austral\FormBundle\Field\SelectField;
use Austral\FormBundle\Mapper\FormMapper;

final class PublicationFilter extends Filter
{
  private const array CHOICES = ['publication.online' => 'online', 'publication.incomplete' => 'incomplete'];

  public function buildForm(FormMapper $mapper): void
  {
    $mapper->add(SelectField::create($this->name, self::CHOICES, $this->fieldOptions()));
  }

  public function normalize(array $data): ?string
  {
    return $data[$this->name] ?? null;
  }

  public function criteria(mixed $value): array
  {
    if ('online' === $value)
    {
      return [new Criterion('isPublished', Operator::EQUAL, true)];
    }

    return [CriteriaGroup::or(
      new Criterion('content', Operator::IS_NULL),
      new Criterion('category', Operator::IS_NULL),
    )];
  }

  public function display(mixed $value): array
  {
    return [$this->chip($this->getFieldNames(), $this->getOption('label'), (string) array_search($value, self::CHOICES, true), true)];
  }
}
```

| Méthode | Rôle |
|---------|------|
| `buildForm()` | Ajoute le ou les champs de form-bundle |
| `normalize()` | Transforme les données du champ en valeur, `null` si le filtre est vide |
| `criteria()` | Donne les conditions |
| `display()` | Donne le texte du filtre actif. Facultative : par défaut, la valeur elle-même |
| `getFieldNames()` | Noms des champs, s'il y en a plusieurs ou si le nom change |
| `configureOptions()` | Ajoute vos options, après l'appel à `parent::configureOptions()` |

- `fieldOptions()` prépare les options du champ : titre, champ facultatif, `field_options`.
- `chip()` prépare un filtre actif. Son quatrième argument demande la traduction de la valeur.
- `normalize()` ne reçoit que les champs valides.

## Changer l'affichage

Étendez le thème et redéfinissez les blocs voulus :

```twig
{# templates/filter/recipes.html.twig #}
{% extends '@AustralDesign/filter/austral-filter.html.twig' %}

{% block austral_filter_active_item %}
  {% set values = active.value is iterable ? active.value : [active.value] %}
  {% if active.translate_value %}
    {% set values = values|map(value => value|trans({}, domain)) %}
  {% endif %}
  <li>
    {{ active.label|trans({}, domain) }} : {{ values|join(', ') }}
    <a href="{{ active.remove_url }}">Retirer</a>
  </li>
{% endblock %}
```

```twig
{{ include('filter/recipes.html.twig', {filter: filter}) }}
```

`domain` est le domaine de traduction du mapper.

| Bloc | Contenu |
|------|---------|
| `austral_filter` | L'ensemble |
| `austral_filter_open` | Bouton qui ouvre les filtres |
| `austral_filter_modal` | Fenêtre |
| `austral_filter_form`, `austral_filter_form_content` | Formulaire |
| `austral_filter_fields` | Champs |
| `austral_filter_buttons` | Boutons « filtrer » et « effacer » |
| `austral_filter_active`, `austral_filter_active_item` | Filtres actifs, puis chacun d'eux |

## Écrire son propre thème

`FilterViewBuilder::build()` donne un tableau par groupe :

| Clé | Contenu |
|-----|---------|
| `name`, `id`, `label` | Groupe, identifiant HTML, titre |
| `translation_domain` | Domaine de traduction |
| `form` | Le formulaire (`FormView`) |
| `action` | Adresse du formulaire |
| `preserved` | Champs cachés à garder : `name`, `value` |
| `active` | Filtres actifs |
| `has_values` | Au moins un filtre actif |
| `clear_url` | Adresse sans les filtres de ce groupe |

Chaque filtre actif contient `filter`, `fields`, `label`, `label_parameters`, `value` (texte ou tableau), `translate_value` et `remove_url`.

> Envoyez le formulaire en GET et ajoutez les champs de `preserved` : sans eux, le tri et les filtres des autres listes sont perdus.
