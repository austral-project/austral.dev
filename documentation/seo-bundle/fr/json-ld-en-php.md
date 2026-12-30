# Le JSON-LD en PHP

[Sommaire](README.md)

> Page destinée aux auteurs de bundles et de thèmes.

L'attribut et le module suffisent le plus souvent : voir [Les données structurées](donnees-structurees.md). Cette page couvre ce qu'ils ne font pas.

| Besoin | À écrire |
|--------|----------|
| Un élément entièrement construit en PHP | [Un fournisseur](#écrire-un-fournisseur) |
| Une valeur calculée, utilisable dans le module | [Une variable](#ajouter-une-variable) |
| Un type absent du catalogue | [Un type](#ajouter-un-type) |
| La liste d'une page, sans passer par son contrôleur | [Un résolveur de liste](#donner-la-liste-dune-page) |

## Écrire un fournisseur

```php
<?php

declare(strict_types=1);

namespace App\JsonLd;

use App\Entity\Recipe;
use Austral\SeoBundle\JsonLd\JsonLdContext;
use Austral\SeoBundle\JsonLd\JsonLdProviderInterface;

final class RecipeVideoProvider implements JsonLdProviderInterface
{
  public function nodes(JsonLdContext $context): iterable
  {
    $recipe = $context->getObject();
    if (!$recipe instanceof Recipe || null === $context->url)
    {
      return [];
    }

    return [[
      '@type' => 'VideoObject',
      '@id' => $context->url.'#video',
      'name' => $recipe->getTitle(),
    ]];
  }
}
```

Avec l'autoconfiguration, il n'y a rien à déclarer. Sinon, utilisez le tag `austral_seo.json_ld_provider`.

| `JsonLdContext` | Contenu |
|-----------------|---------|
| `getObject()` | L'entité de la page, ou `null`. Chargée au premier appel |
| `url`, `homepageUrl` | Adresses complètes de la page et de l'accueil |
| `isHomepage` | Page d'accueil |
| `urlContext` | Langue et domaine |
| `urlParameter`, `indexedUrl` | Adresse de la page, `null` sans entité |

- Un élément sans `@type` est ignoré.
- Deux éléments de même `@id` : le fournisseur le plus prioritaire gagne. Le vôtre (0) passe avant celui du module (-100). `@id` = adresse + `#recipe` remplace donc la recette du module.
- Une exception est écrite dans les logs, et la page s'affiche sans ces éléments.
- Une page protégée n'appelle aucun fournisseur.

N'échappez pas les valeurs : le bundle encode tout, y compris `<` et `&`.

## Ajouter une variable

```php
<?php

declare(strict_types=1);

namespace App\Seo;

use App\Entity\Recipe;
use Austral\SeoBundle\Event\JsonLdVariablesEvent;
use Austral\SeoBundle\JsonLd\Variable\Variable;
use Austral\SeoBundle\JsonLd\Variable\VariableGroup;
use Austral\SeoBundle\JsonLd\Variable\VariableType;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: JsonLdVariablesEvent::NAME)]
final class RecipeVariablesListener
{
  public function __invoke(JsonLdVariablesEvent $event): void
  {
    if (Recipe::class === $event->getClass() && VariableGroup::Object === $event->getGroup())
    {
      $event
        ->add(new Variable('object.duration', VariableType::Text, VariableGroup::Object, 'fields.duration.entitled', path: 'duration'))
        ->remove('object.internalNote');
    }
  }
}
```

`%object.duration%` lit alors `getDuration()` sur la recette.

- Le nom commence par son groupe : `object.` ou `item.`.
- Le quatrième argument est la clé de traduction du nom, dans le domaine `austral`.
- `VariableType` limite les propriétés qui acceptent la variable : `Text`, `Url`, `Image`, `Date`, `Number`, `Boolean`, `UrlList`, `Collection`. Une durée ISO 8601 est un `Text`.

> Une variable ajoutée est visible de tous ceux qui utilisent le module, et peut être publiée.

### Une variable du site

Dans un [fournisseur de variables du site](balises.md#les-réseaux-sociaux), déclarez-la puis donnez sa valeur :

```php
public function getSiteVariables(): array
{
  return [new Variable('site.publisher', VariableType::Text, VariableGroup::Site, 'json_ld.variables.site.publisher')];
}

public function getSiteValues(UrlContext $context): array
{
  return ['site.publisher' => 'Éditions du Marché'];
}
```

`site.name`, `site.url`, `site.logo` et `site.sameAs` existent toujours : donnez seulement leur valeur. Le fournisseur le plus prioritaire qui a une valeur gagne : domain-bundle est à 10, website-bundle à 0, seo-bundle à -100.

## Ajouter un type

```php
<?php

declare(strict_types=1);

namespace App\JsonLd;

use Austral\SeoBundle\JsonLd\Catalog\AbstractJsonLdType;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdProperty;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdTypeGroup;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdTypeInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(JsonLdTypeInterface::TAG)]
final class MenuType extends AbstractJsonLdType
{
  public function getKey(): string
  {
    return 'menu';
  }

  public function getSchemaType(): string
  {
    return 'Menu';
  }

  public function getGroup(): JsonLdTypeGroup
  {
    return JsonLdTypeGroup::Base;
  }

  protected function properties(): array
  {
    return [
      JsonLdProperty::text('name', required: true, default: '%page.name%'),
      JsonLdProperty::url('url', default: '%page.url%'),
      JsonLdProperty::textList('hasMenuItem'),
    ];
  }
}
```

Le type apparaît dans le module, et `#[JsonLd('Menu')]` marche.

| Constructeur de `JsonLdProperty` | Valeur |
|----------------------------------|--------|
| `text`, `url`, `image`, `date`, `number`, `boolean` | Une valeur |
| `person`, `organization` | Un nom, écrit comme un élément `Person` ou `Organization` |
| `textList`, `imageList`, `urlList` | Plusieurs valeurs |
| `list` | Une liste d'éléments, avec leurs propriétés |
| `nodeType` | Un choix parmi des types |
| `automatic` | Calculée par `automaticValue()` |

Un nom avec un point, `offers.price`, écrit un élément imbriqué. Donnez son type dans `getNestedTypes()`.

Textes à traduire, dans le domaine `austral` : `json_ld.types.<clé>` et `json_ld.properties.<propriété>`, où les points deviennent `_`.

> Deux types de même clé lèvent une exception. Pour remplacer un type du bundle, désactivez-le et donnez une autre clé au vôtre.

## Donner la liste d'une page

Quand le contrôleur ne connaît pas la liste, un résolveur la cherche :

```php
<?php

declare(strict_types=1);

namespace App\JsonLd;

use App\Entity\Page;
use App\Entity\Recipe;
use Austral\SeoBundle\JsonLd\JsonLdContext;
use Austral\SeoBundle\JsonLd\Mapping\ItemListResolverInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(ItemListResolverInterface::TAG)]
final class CategoryItemListResolver implements ItemListResolverInterface
{
  public function __construct(private readonly EntityManagerInterface $entityManager)
  {
  }

  public function resolve(JsonLdContext $context, int $limit): ?iterable
  {
    $category = $context->getObject();
    if (!$category instanceof Page)
    {
      return null;
    }

    return $this->entityManager->getRepository(Recipe::class)->findBy(['category' => $category], ['title' => 'ASC'], $limit);
  }
}
```

`null` laisse la main au résolveur suivant, puis à la source du module. Le type `item_list` doit concerner la page.

> Seuls les fournisseurs sont déclarés par l'autoconfiguration. Les types, les variables du site et les résolveurs demandent le tag, comme ici avec `#[AutoconfigureTag]`.
