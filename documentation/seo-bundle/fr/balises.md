# Les balises du head

[Sommaire](README.md)

```twig
<head>
  <meta charset="UTF-8">
  <twig:Austral:SeoHead />
</head>
```

N'écrivez pas de balise `<title>` à côté : le composant s'en charge.

## Ce qui est écrit

| Balise | Valeur |
|--------|--------|
| `<title>` | Titre SEO de l'adresse, ou son nom, puis le suffixe du site |
| `description` | Description SEO. Absente si elle est vide |
| `robots` | `index` ou `noindex`, `follow` ou `nofollow` |
| `canonical` | Adresse canonique saisie, ou adresse de la page |
| `hreflang` | La page dans les autres langues, et `x-default` pour la première |
| `og:*` | Titre, description, image et adresse pour les réseaux sociaux |
| `twitter:*` | Les mêmes, avec une grande image s'il y en a une |
| JSON-LD | Voir [Les données structurées](donnees-structurees.md) |

- Le titre et la description sociaux remplacent ceux de la page quand ils sont remplis.
- `hreflang` ne liste que les versions publiées et publiques.
- Une page protégée est toujours en `noindex`.

## Les réglages du site

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    defaults:
        index: true
        follow: true
        title_suffix: '| Mes recettes'
        title_suffix_homepage: ~
```

| Page | Titre |
|------|-------|
| Une recette | `Tarte aux pommes \| Mes recettes` |
| L'accueil | `Accueil` |

Une espace est ajoutée avant le suffixe.

> `index: false` met **toutes** les pages en `noindex`, quel que soit le réglage de chacune, et les retire du [sitemap](sitemap-et-robots.md).

Avec domain-bundle, chaque domaine a ses propres réglages.

## Changer une valeur en PHP

Pour une recherche, une page de liste ou un titre calculé, injectez `SeoMetadata` dans le contrôleur :

```php
use Austral\SeoBundle\Seo\SeoMetadata;

#[Route('/recherche', name: 'app_search', methods: ['GET'])]
public function search(Request $request, SeoMetadata $seoMetadata): Response
{
  $seoMetadata
    ->setTitle('Recherche | Mes recettes')
    ->setDescription('Trouvez une recette par ingrédient.')
    ->setCanonical($this->generateUrl('app_search', [], UrlGeneratorInterface::ABSOLUTE_URL));

  return $this->render('search.html.twig');
}
```

- `setImage()` change l'image sociale. Donnez une adresse complète.
- `setTitle()` donne le titre entier : le suffixe n'est pas ajouté.
- `null` retire la valeur.

> Une page sans entité n'a pas de titre par défaut. Sans `setTitle()`, la page n'a pas de balise `<title>`.

Pour afficher les balises d'une autre adresse :

```twig
<twig:Austral:SeoHead :urlParameter="urlParameter" />
```

## Les réseaux sociaux

L'image de partage se choisit dans l'administration, pour chaque adresse : 10 Mo au plus, en JPEG, PNG, GIF ou WebP. Changez cette règle dans [entity-file-bundle](../../entity-file-bundle/fr/README.md), sous le nom `social_image`.

`og:locale` n'apparaît que si la langue a la forme `fr_FR`.

`twitter:site` demande de connaître le compte X du site. website-bundle le donne. Sinon, écrivez un fournisseur :

```php
<?php

declare(strict_types=1);

namespace App\Seo;

use Austral\SeoBundle\Context\UrlContext;
use Austral\SeoBundle\JsonLd\Variable\SiteVariableProviderInterface;
use Austral\SeoBundle\JsonLd\Variable\SiteVariables;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(SiteVariableProviderInterface::TAG)]
final class SiteVariableProvider implements SiteVariableProviderInterface
{
  public function getSiteVariables(): array
  {
    return [];
  }

  public function getSiteValues(UrlContext $context): array
  {
    return [
      SiteVariables::NAME => 'Mes recettes',
      SiteVariables::SAME_AS => ['https://www.instagram.com/mesrecettes', 'https://x.com/mesrecettes'],
    ];
  }
}
```

Cet exemple écrit `<meta name="twitter:site" content="@mesrecettes">`. Les mêmes valeurs servent aux données structurées.

## Changer le template

Copiez celui du bundle dans `templates/bundles/AustralSeoBundle/components/seo-head/seo-head.html.twig`.

> Gardez `nonce="{{ austral_csp_nonce() }}"` sur le script JSON-LD, et `metadata.jsonLd|raw` seul dans ce script : le bundle l'a déjà rendu sans danger.
