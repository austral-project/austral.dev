# Les adresses

[Sommaire](README.md)

Une **adresse** est un objet `UrlParameter`, enregistré à côté de votre entité. Il porte le chemin, le statut, l'accès et les réglages SEO.

Une entité a une adresse par **contexte** : un domaine et une langue. Sur un site simple, il y a un seul contexte, donc une seule adresse.

## Choisir le chemin

```php
#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle')]
class Recipe extends Entity implements UrlParameterAwareInterface
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `methodGenerateLastPath` | `__toString()` | Méthode qui donne le dernier segment |
| `methodUrlName` | `__toString()` | Méthode qui donne le nom de l'adresse, utilisé comme titre de page |
| `keyForObjectLink` | Nom court de la classe | Clé de la classe dans les liens internes |
| `route` | `austral_seo.routes.page` | Route des pages de cette entité |

- Le texte est transformé en segment : `Tarte aux pommes` donne `tarte-aux-pommes`.
- Un chemin déjà pris reçoit un numéro : `tarte-aux-pommes-2`.
- Le segment est calculé **une fois**. Changer le titre ensuite change le nom de l'adresse, pas son chemin : les liens reçus restent valables.

> Une méthode mal écrite dans l'attribut ne donne pas d'erreur : `__toString()` la remplace.

> Le chemin complet est limité à 255 caractères.

### Changer le chemin

Dans l'administration, modifiez le champ « url de la page ». En PHP, changez le dernier segment, jamais `setPath()` :

```php
$urlParameter->setPathLast('Tarte de Nora');   // tarte-de-nora
$entityManager->flush();
```

L'ancien chemin est [redirigé](pages-et-liens.md#les-redirections). Un segment vide garde l'ancien.

### La page d'accueil

L'accueil est l'adresse dont le chemin est vide. La méthode du segment renvoie alors une chaîne vide :

```php
public function getPathSource(): string
{
  return $this->isHomepage ? '' : $this->title;
}
```

> Une seule entité peut avoir un chemin vide par contexte. La suivante reçoit `-2`. Vérifiez donc que vos titres ne sont pas vides.

## Une page sous une autre

Pour obtenir `/desserts/tarte-aux-pommes`, l'entité donne sa page parente :

```php
use Austral\SeoBundle\Entity\Interfaces\TreePageInterface;

#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle')]
class Recipe extends Entity implements UrlParameterAwareInterface, TreePageInterface
{
  // ...

  public function getTreePageParent(?string $domainId = null): ?TreePageInterface
  {
    return $this->category;
  }
}
```

La catégorie a aussi `#[UrlParameterObject]`, et implémente `TreePageInterface`.

| Action | Effet |
|--------|-------|
| Le chemin de la catégorie change | Les chemins de ses recettes changent aussi |
| La recette change de catégorie | Son chemin change |
| La catégorie est supprimée | Les chemins des recettes ne bougent pas avant leur prochain enregistrement |
| La catégorie passe en brouillon | Les recettes restent visibles |

Chaque changement de chemin crée une redirection.

Si le parent est donné par un autre bundle, écoutez [`TreePageParentEvent`](reference.md#événements).

## Le statut

`Austral\Contracts\Enum\PublicationStatus` a trois valeurs :

| Statut | Dans l'administration |
|--------|-----------------------|
| `Published` | Publié |
| `Draft` | Brouillon |
| `Unpublished` | Désactivé |

Seule une adresse publiée a un lien interne, et entre dans le sitemap et les balises de langues.

> **Une nouvelle adresse est publiée aussitôt.** La copie d'une entité, elle, commence désactivée.

`prepare()` donne les adresses d'une entité avant son enregistrement. Pour créer une recette en brouillon :

```php
<?php

declare(strict_types=1);

namespace App\Seo;

use App\Entity\Recipe;
use Austral\Contracts\Enum\PublicationStatus;
use Austral\SeoBundle\Generator\UrlParameterGenerator;
use Doctrine\ORM\EntityManagerInterface;

final class RecipePublisher
{
  public function __construct(
    private readonly UrlParameterGenerator $urlParameterGenerator,
    private readonly EntityManagerInterface $entityManager,
  ) {
  }

  public function save(Recipe $recipe, PublicationStatus $status): void
  {
    $this->entityManager->persist($recipe);
    foreach ($this->urlParameterGenerator->prepare($recipe) as $urlParameter)
    {
      $urlParameter->setStatus($status);
      $this->entityManager->persist($urlParameter);
    }
    $this->entityManager->flush();
  }
}
```

Le même service change ensuite le statut de la recette, qu'elle vienne d'être créée ou qu'elle soit lue en base.

## Plusieurs langues

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    languages: [fr, en]
```

La première langue est celle par défaut. Mettez la langue dans vos routes, sinon deux adresses auront le même lien :

```php
#[Route('/{_locale}', name: 'app_homepage', requirements: ['_locale' => 'fr|en'], methods: ['GET'])]
#[Route('/{_locale}/{slug}', name: 'app_page', requirements: ['_locale' => 'fr|en', 'slug' => '.+'], methods: ['GET'], priority: -100)]
```

- Le chemin enregistré ne contient pas la langue : `desserts/tarte`, et non `fr/desserts/tarte`.
- Chaque langue a son chemin, son statut et son titre SEO, modifiables séparément.
- Une entité simple a une adresse dans toutes les langues. Une [entité traduite](../../entity-translate-bundle/fr/README.md) en a une par traduction existante.
- Après l'ajout d'une langue, lancez `austral:seo:generate`.

> Sans la condition sur `_locale`, une langue inconnue affiche les pages de la première langue.

Une langue avec un pays s'écrit `fr_FR`. Les balises `hreflang` reçoivent `fr-FR`.

## Plusieurs domaines

Installez domain-bundle : il remplace la liste des contextes par celle de vos sites et de leurs langues.

- L'adresse d'un autre domaine s'écrit avec son hôte.
- Quand une entité change de domaine, ses anciennes adresses sont supprimées, **sans redirection**.
- `languages` et `defaults` servent encore pour ce qu'un domaine ne précise pas.

Pour gérer vous-même les contextes, écrivez une classe qui implémente `Austral\SeoBundle\Context\UrlContextProviderInterface`, et faites pointer l'interface vers elle :

```yaml
# config/services.yaml
services:
    Austral\SeoBundle\Context\UrlContextProviderInterface:
        alias: App\Seo\RecipeUrlContextProvider
```

## Quand les adresses sont créées

| Moment | Effet |
|--------|-------|
| `flush()` avec une entité nouvelle ou modifiée | Adresses créées ou mises à jour |
| Suppression de l'entité | Adresses supprimées, redirections automatiques désactivées |
| Copie avec un [entity manager](../../entity-bundle/fr/entity-manager.md#dupliquer) d'Austral | Même chemin avec `-copy`, désactivé |
| `austral:seo:generate` | Adresses manquantes créées, les autres recalculées |

Une requête SQL ou DQL directe n'est pas vue. Lire une entité ne crée jamais d'adresse.
