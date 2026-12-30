# Étendre

[Sommaire](README.md)

> Page destinée aux auteurs de bundles et de thèmes.

Avec `autoconfigure: true`, vos classes sont trouvées par leur interface. Sinon, ajoutez le tag :

| Interface (`Austral\ContentBlockBundle\…`) | Tag |
|--------------------------------------------|-----|
| `Field\FieldTypeInterface` | `austral_content_block.field_type` |
| `Bridge\Admin\FieldForm\FieldFormBuilderInterface` | `austral_content_block.field_form_builder` |
| `DataProvider\DataProviderInterface` | `austral_content_block.data_provider` |
| `Link\Selector\LinkSelectorProviderInterface` | `austral_content_block.link_selector_provider` |

## Créer un type de champ

Une note de 0 à 5 :

```php
<?php

declare(strict_types=1);

namespace App\Field;

use Austral\ContentBlockBundle\Entity\Interfaces\ComponentValueInterface;
use Austral\ContentBlockBundle\Exception\InvalidFieldValueException;
use Austral\ContentBlockBundle\Field\AbstractFieldType;
use Austral\ContentBlockBundle\Field\FieldContext;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class RatingType extends AbstractFieldType
{
  public static function getName(): string
  {
    return 'rating';
  }

  public function configureOptions(OptionsResolver $resolver): void
  {
    $resolver->setDefault('max', 5)->setAllowedTypes('max', 'int');
  }

  public function normalize(ComponentValueInterface $value, FieldContext $context): void
  {
    if ((int) $value->getContent() > $context->option('max'))
    {
      throw new InvalidFieldValueException('field.rating.max', ['%max%' => $context->option('max')], 'The rating is too high.');
    }
  }

  protected function resolveValue(ComponentValueInterface $value, FieldContext $context): ?int
  {
    $content = $this->text($value);

    return null !== $content ? min((int) $content, $context->option('max')) : null;
  }
}
```

```yaml
# translations/austral.fr.yaml
content_block:
  field_types:
    rating: Note
field:
  rating:
    max: La note ne dépasse pas %max%.
```

| Méthode | Rôle |
|---------|------|
| `getName()` | Nom du type, enregistré en base |
| `configureOptions()` | Options permises |
| `normalize()` | Contrôle et nettoie la valeur à l'enregistrement |
| `resolveValue()` | Valeur donnée au template |
| `emptyValue()` | Valeur d'un champ vide, `null` par défaut |
| `isDynamic()` | `true` si la valeur dépend de la requête : le HTML n'est alors pas gardé en cache |
| `hasValue()` | `false` pour un simple élément de l'éditeur |

- La valeur est un texte, un nombre, un booléen, une date, un objet de valeur ou un tableau. Jamais une entité ni un service.
- Le type apparaît dans la famille « Autres ».
- La fiche du composant n'affiche que les options connues du bundle. Une option propre à votre type se donne en PHP, avec `setOptions()`.

### Son formulaire

Sans formulaire, la valeur est saisie comme un texte. Sinon :

```php
<?php

declare(strict_types=1);

namespace App\Field;

use Austral\ContentBlockBundle\Bridge\Admin\FieldForm\FieldFormBuilderInterface;
use Austral\ContentBlockBundle\Bridge\Admin\FieldForm\FieldFormContext;
use Austral\FormBundle\Field\NumberField;
use Austral\FormBundle\Mapper\FormMapper;

final class RatingFieldFormBuilder implements FieldFormBuilderInterface
{
  public function supports(string $type): bool
  {
    return 'rating' === $type;
  }

  public function build(FormMapper $mapper, FieldFormContext $context): void
  {
    $mapper->add(NumberField::create('content', [
      'label' => $context->label(),
      'required' => $context->isRequired(),
    ]));
  }
}
```

Le formulaire écrit dans un `ComponentValue`. Utilisez ses propriétés : `content`, `date`, `image`, `file`, celles des liens, ou `data` avec un `getter` et un `setter`. Les champs sont ceux de [form-bundle](../../form-bundle/fr/champs.md).

Les vôtres passent avant ceux du bundle : vous pouvez donc aussi remplacer le formulaire d'un type fourni.

### Un objet de valeur

Le cache ne relit que les classes connues. Déclarez la vôtre :

```yaml
# config/services.yaml
services:
    App\Field\RatingType:
        autoconfigure: true
        tags:
            - { name: austral_content_block.value_class, class: App\Value\Rating }
```

La classe est `final`, sans entité ni service, et sans `__wakeup()`, `__unserialize()`, `__destruct()` ni `Serializable`. Sinon, le conteneur n'est pas construit.

Sans déclaration, tout fonctionne, mais les blocs qui l'utilisent sont reconstruits à chaque visite.

## Un groupe dans le sélecteur de lien

Le bundle propose un groupe par entité, avec une liste simple. Pour un arbre ou une recherche en base, écrivez le vôtre :

```php
<?php

declare(strict_types=1);

namespace App\ContentBlock;

use App\Entity\Recipe;
use Austral\ContentBlockBundle\Link\Selector\LinkSelectorGroup;
use Austral\ContentBlockBundle\Link\Selector\LinkSelectorItem;
use Austral\ContentBlockBundle\Link\Selector\LinkSelectorProviderInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(priority: 10)]
final class RecipeLinkSelectorProvider implements LinkSelectorProviderInterface
{
  public function __construct(private readonly EntityManagerInterface $entityManager)
  {
  }

  public function groups(): iterable
  {
    yield new LinkSelectorGroup('Recipe', 'Recettes', 'Toutes les recettes publiées');
  }

  public function items(string $group, ?string $parent = null, ?string $search = null): iterable
  {
    foreach ($this->entityManager->getRepository(Recipe::class)->findBy(['isPublished' => true], ['title' => 'ASC'], 100) as $recipe)
    {
      if (null === $search || false !== mb_stripos($recipe->getTitle(), $search))
      {
        yield $this->item($recipe);
      }
    }
  }

  public function describe(string $key): ?LinkSelectorItem
  {
    $recipe = str_starts_with($key, 'Recipe:') ? $this->entityManager->find(Recipe::class, substr($key, 7)) : null;

    return null !== $recipe ? $this->item($recipe) : null;
  }

  private function item(Recipe $recipe): LinkSelectorItem
  {
    return new LinkSelectorItem('Recipe:'.$recipe->getId(), $recipe->getTitle(), '/recettes/'.$recipe->getId());
  }
}
```

- La clé d'un élément est `<nom court de la classe>:<identifiant>`, d'une entité [sélectionnable](donnees-et-liens.md#rendre-une-entité-sélectionnable) avec `link: true`. Les autres sont ignorées.
- Un groupe avec l'identifiant d'un groupe existant le remplace si sa priorité est plus grande. Celle du bundle est 0.
- Pour un arbre, passez `hasChildren: true` à l'élément. `items()` reçoit ensuite sa clé dans `$parent`.
- `describe()` donne le nom d'un lien déjà enregistré. S'il renvoie `null` partout, le lien n'est pas accepté.

## Savoir si un bloc peut être placé

```php
use Austral\ContentBlockBundle\Placement\ParentContext;
use Austral\ContentBlockBundle\Placement\PlacementRules;

$context = ParentContext::forOwner($recipe, 'master');
$decision = $this->placementRules->canPlace($component, $context);
$decision->allowed;
$decision->reason;
```

`$context->withParent($container)` donne l'intérieur d'un conteneur, et `withParent($layout, 'left')` un emplacement. La raison a un texte : `content_block.placement.<raison>`.

## Afficher un bloc soi-même

`ContentBlockRenderer::normalize($tree, $context)` donne un arbre sous forme de tableau, avec les liens résolus. `ComponentLoader` fournit l'arbre, et `RenderContextFactory::create('web', $recipe)` le contexte.
