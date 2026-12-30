# Les collections

[Sommaire](README.md)

`CollectionEmbedField` affiche une liste d'éléments que l'on ajoute, modifie, trie et retire dans le même formulaire : les étapes d'une recette, les images d'une galerie.

## Exemple

Chaque élément a son propre mapper :

```php
$stepMapper = new FormMapper('step', Step::class);
$stepMapper->addFieldset('step', false)
  ->add(Field\TextField::create('text', ['required' => true]));

$mapper->addFieldset('steps', 'recipe.steps')
  ->add(Field\CollectionEmbedField::create('steps', [
    'entry' => ['mapper' => $stepMapper],
    'sortable' => ['value' => 'position', 'editable' => true],
    'button' => 'recipe.step.new',
    'form_options' => ['by_reference' => false],
  ]));
```

Dans l'entité :

```php
#[ORM\OneToMany(targetEntity: Step::class, mappedBy: 'recipe', cascade: ['persist'], orphanRemoval: true)]
#[ORM\OrderBy(['position' => 'ASC'])]
private Collection $steps;

public function addStep(Step $step): self
{
  if (!$this->steps->contains($step))
  {
    $this->steps->add($step);
    $step->setRecipe($this);
  }

  return $this;
}

public function removeStep(Step $step): self
{
  $this->steps->removeElement($step);

  return $this;
}
```

> **Trois points à ne pas oublier :**
>
> - `by_reference: false`, sinon Symfony n'appelle pas `addStep()` : l'étape n'a pas de recette, et l'enregistrement échoue ;
> - `cascade: ['persist']`, pour enregistrer les nouveaux éléments ;
> - `orphanRemoval: true`, pour supprimer en base ceux qui sont retirés.

## Options

| Option | Par défaut | Rôle |
|--------|------------|------|
| `entry.mapper` | | Formulaire d'un élément |
| `entry.type` | | Un type Symfony, à la place du mapper |
| `button` | | Texte du bouton d'ajout |
| `title` | | Titre de la collection |
| `allow.add`, `allow.delete` | `true` | Ajouter, retirer |
| `sortable.value` | | Propriété de la position |
| `sortable.editable` | `false` | Changer l'ordre à la souris |
| `children_parameters.min`, `.max` | | Nombre d'éléments, **dans le navigateur seulement** |

Le serveur ne vérifie pas `min` et `max`. S'ils comptent, ajoutez la contrainte `Count` :

```php
'constraints' => [new Count(min: 1, max: 10)],
```

## Un titre par élément

```php
$stepMapper->addFieldset('step', 'recipe.step.title')
  ->setLabelParametersResolver(fn (Fieldset $fieldset, ?object $step): array => [
    '%position%' => $step instanceof Step ? (string) $step->getPosition() : '',
  ]);
```

`$step` est `null` pour le modèle qui sert à ajouter un élément.

## Validation

Chaque élément a ses [contraintes automatiques](traitement.md#contraintes-automatiques) et ses messages. Une seule erreur bloque tout le formulaire.

## Plusieurs sortes d'éléments

> Pour les auteurs de bundles.

`addVariant()` réunit plusieurs collections, une par sorte d'élément. Chacune lit et écrit sa part de la propriété, avec `getter` et `setter`. content-block-bundle s'en sert pour ses blocs.
