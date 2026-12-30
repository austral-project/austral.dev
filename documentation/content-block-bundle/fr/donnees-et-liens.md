# Données et liens

[Sommaire](README.md)

## Un bloc dynamique

Un bloc dynamique affiche des données calculées à chaque visite : dernières recettes, formulaire, résultats. Un **fournisseur de données** les prépare :

```php
<?php

declare(strict_types=1);

namespace App\ContentBlock;

use App\Entity\Recipe;
use Austral\ContentBlockBundle\DataProvider\DataProviderInterface;
use Austral\ContentBlockBundle\Render\RenderContext;
use Austral\ContentBlockBundle\Tree\Block;
use Doctrine\ORM\EntityManagerInterface;

final class LatestRecipesProvider implements DataProviderInterface
{
  public function __construct(private readonly EntityManagerInterface $entityManager)
  {
  }

  public static function getName(): string
  {
    return 'latest-recipes';
  }

  public function provide(Block $block, RenderContext $context): array
  {
    $limit = (int) ($block->values['number'] ?? 3);

    return [
      'recipes' => $this->entityManager->getRepository(Recipe::class)->findBy([], ['title' => 'ASC'], $limit),
    ];
  }
}
```

Créez ensuite un composant avec un champ `number`, et choisissez `latest-recipes` dans « Fournisseur de données ». Son template lit `data` :

```twig
<ul>
  {% for recipe in data.recipes %}
    <li>{{ recipe.title }}</li>
  {% endfor %}
</ul>
```

- `$block->values` contient les réglages du contributeur.
- `$context` donne `locale`, `channel`, `owner`, `request` et `extra`. `owner` et `request` peuvent être `null`.
- La classe est trouvée seule avec `autoconfigure: true`. Sinon, ajoutez le tag `austral_content_block.data_provider`.
- Un nom inconnu donne `data = []` et un avertissement dans le journal.

## Rendre une entité sélectionnable

Rien n'est proposé par défaut. Une entité peut être choisie, ou visée par un lien, seulement avec l'attribut `#[ContentBlockTarget]` :

```php
use Austral\ContentBlockBundle\Attribute\ContentBlockTarget;

#[ContentBlockTarget(label: 'recipe.target', orderBy: 'title', enabledProperty: 'isPublished')]
class Recipe extends Entity
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `label` | Nom court de la classe | Clé du domaine `austral` |
| `object` | `true` | Proposée dans les champs `object` et `objects` |
| `link` | `true` | Proposée dans les liens internes |
| `orderBy`, `orderType` | `null`, `ASC` | Tri de la liste |
| `repositoryMethod` | `null` | Méthode du repository qui donne la liste, à la place de toutes les entités |
| `enabledProperty` | `null` | Propriété booléenne. Quand elle est fausse, l'entité n'est ni proposée, ni affichée, ni liée |

- Le nom affiché vient de `__toString()`.
- Pour une entité traduite, mettez l'attribut sur l'entité principale. `enabledProperty` est aussi cherchée sur la traduction.
- Une propriété sans méthode de lecture lève une `LogicException`.

> **Sécurité.** Sans `enabledProperty`, un brouillon choisi dans un bloc s'affiche sur le site.

## Choisir des objets

Les champs `object` et `objects` donnent des références. Une fonction charge les entités :

```twig
{% set recipe = austral_content_block_object(values.recipe) %}
{% if recipe %}
  <h3>{{ recipe.title }}</h3>
{% endif %}

{% for recipe in austral_content_block_objects(values.recipes) %}
  <h3>{{ recipe.title }}</h3>
{% endfor %}
```

Un objet supprimé ou désactivé est absent du résultat. Une entité traduite est donnée avec sa traduction courante.

## Les liens internes

Un contributeur choisit une page ou une recette dans le « Sélecteur de lien », depuis un champ bouton ou un texte enrichi. Le bundle enregistre l'entité, pas son adresse : si l'adresse change, le lien suit.

L'adresse vient d'un service `LinkResolverInterface`. seo-bundle le fournit. Sans lui, un lien interne mène à `#` : écrivez le vôtre.

```php
<?php

declare(strict_types=1);

namespace App\ContentBlock;

use App\Entity\Recipe;
use Austral\Contracts\Link\LinkResolverInterface;
use Austral\Contracts\Link\ResolvedLink;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsAlias(LinkResolverInterface::class)]
final class RecipeLinkResolver implements LinkResolverInterface
{
  public function __construct(
    private readonly EntityManagerInterface $entityManager,
    private readonly UrlGeneratorInterface $urlGenerator,
  ) {
  }

  public function resolve(string $entityClass, string $id): ?ResolvedLink
  {
    $recipe = 'Recipe' === $entityClass ? $this->entityManager->find(Recipe::class, $id) : null;

    return null !== $recipe
      ? new ResolvedLink($this->urlGenerator->generate('app_recipe_show', ['id' => $id]), $recipe->getTitle(), $recipe)
      : null;
  }
}
```

`$entityClass` est ici le nom court de la classe.

Dans un template, un lien interne n'a pas encore son adresse : `values.link.href` contient un repère, remplacé dans le HTML final. Affichez-le tel quel avec `{{ values.link.href }}`, sans le découper ni le comparer.

Dans un texte enregistré par votre code, un lien interne s'écrit ainsi :

```html
<a href="#INTERNAL_LINK_Recipe:6ed08222-663a-4865-8e42-40b626169985#">la soupe</a>
```

Un lien vers une entité désactivée, supprimée ou sans attribut mène à `#`. Un bouton vers une classe sans attribut vaut `null`, ou n'a que son ancre.

## Données structurées

Avec seo-bundle, les blocs remplissent les données structurées (JSON-LD) de leur page. Donnez un rôle aux champs du composant :

| Rôle | Types de champ | Effet |
|------|----------------|-------|
| Question de FAQ | `title`, `text`, `textarea` | Une question |
| Réponse de FAQ | `text`, `textarea`, `wysiwyg` | Sa réponse |
| Objets listés par la page | `object`, `objects` | Les éléments de la liste de la page |

La question et la réponse sont au même niveau : dans le bloc, ou dans une liste pour une question par ligne.

Pour la FAQ, ajoutez ensuite le type « FAQPage (blocs de contenu, questions et réponses) » dans le module « Données structurées ».

Un fournisseur de données peut aussi donner les objets qu'il affiche. Il implémente alors `ItemListDataProviderInterface` :

```php
public function items(Block $block, RenderContext $context, int $limit): iterable
{
  return $this->repository->findBy([], ['title' => 'ASC'], $limit);
}
```

Donnez les mêmes objets que `provide()`, dans le même ordre.

> Une bibliothèque appelée par `austral_library()` n'est pas lue. Pour que sa FAQ compte, posez-la comme un bloc dans la page.
