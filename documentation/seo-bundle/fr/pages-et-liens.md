# Pages, liens et redirections

[Sommaire](README.md)

## La page d'une adresse

`UrlResolver` relie un chemin à votre entité. Avec website-bundle, c'est déjà fait. Sinon, partez de [l'écouteur du premier exemple](README.md#3-trouver-la-page-demandée).

```php
$resolved = $urlResolver->resolve('desserts/tarte-aux-pommes');
```

| Résultat | À faire |
|----------|---------|
| `UrlParameterInterface` publiée | Afficher la page |
| `UrlParameterInterface` non publiée | Répondre 404 |
| `RedirectionInterface` | Rediriger |
| `null` | Répondre 404 |

- La recherche se fait dans la langue et le domaine de la page demandée. Un second argument, `UrlContext`, permet d'en choisir d'autres.
- Une adresse passe avant une redirection du même chemin, **même en brouillon**.

Ensuite :

| Méthode | Rôle |
|---------|------|
| `resolveObject($urlParameter)` | L'entité de l'adresse, dans sa langue. `null` si elle n'existe plus |
| `setRequestUrlParameter($request, $urlParameter)` | Indique au bundle quelle page est affichée |

> **Appelez `setRequestUrlParameter()` avant l'événement `kernel.controller`.** Les balises SEO et la protection en dépendent. Appelée dans le contrôleur, une page protégée s'ouvre à tout le monde.

### Une route par type de page

Pour servir les recettes sous `/recettes/…` :

```php
#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle', route: 'app_recipe')]
```

```php
#[Route('/recettes/{slug}', name: 'app_recipe', requirements: ['slug' => '.+'], methods: ['GET'])]
```

- Le paramètre s'appelle toujours `slug`.
- Ajoutez la route à la liste de l'écouteur.
- L'adresse enregistrée ne contient pas `recettes/`. La recette s'ouvre donc aussi par la route générale, `/tarte` : comparez la classe de l'entité à la route si vous voulez répondre 404.

## Écrire un lien

```twig
<a href="{{ austral_path(recipe) }}">{{ recipe.title }}</a>
{{ austral_url(recipe) }}                      {# adresse complète, avec l'hôte #}
{{ austral_url(recipe, {impression: 1}) }}     {# paramètres en plus #}
```

L'argument est une entité, un `UrlParameter` ou un `IndexedUrl`. Sans adresse dans la langue de la page, le résultat est vide.

> `austral_path()` donne aussi le lien d'un brouillon. Testez l'adresse si la liste n'est pas déjà filtrée :

```twig
{% if recipe.urlParameter and recipe.urlParameter.published %}
  <a href="{{ austral_path(recipe) }}">{{ recipe.title }}</a>
{% endif %}
```

`recipe.urlParameter` demande l'interface et le trait du [premier exemple](README.md#1-lentité). C'est un `IndexedUrl`, en lecture seule :

| Propriété | Contenu |
|-----------|---------|
| `id`, `path`, `name` | Identifiant, chemin, nom |
| `status`, `published` | Statut, publié ou non |
| `access`, `protected` | Accès, protégé ou non (parents compris) |
| `language`, `domainId` | Contexte |
| `homepage` | Page d'accueil |

Les adresses d'un contexte sont lues en une fois : une liste de liens ne fait pas une requête par ligne.

> Sur une entité que vous venez de créer, `getUrlParameter()` vaut `null` tant qu'elle n'est pas relue en base. `austral_path()` marche.

En PHP, injectez `Austral\SeoBundle\Routing\UrlGenerator` :

```php
$path = $urlGenerator->path($recipe);
$url = $urlGenerator->url($recipe, ['impression' => 1]);
```

Les deux renvoient `null` sans adresse.

> Dans une commande, l'hôte est celui de `framework.router.default_uri`.

### Un lien enregistré en base

Quand vous ne connaissez que la classe et l'identifiant, injectez `Austral\Contracts\Link\LinkResolverInterface` :

```php
$link = $linkResolver->resolve('Recipe', $id);
$link?->url;      // /desserts/tarte-aux-pommes
$link?->label;    // Tarte aux pommes
```

Le premier argument est la classe, sa clé `keyForObjectLink`, ou `UrlParameter` avec l'identifiant d'une adresse. Une adresse non publiée donne `null`.

C'est ce qu'utilisent les autres bundles pour leurs liens internes.

## Les redirections

Quand un chemin change, une redirection 301 est créée de l'ancien vers le nouveau, pour la page et toutes celles qui sont dessous.

- Après plusieurs changements, chaque ancien chemin mène directement au dernier.
- Revenir à un ancien chemin désactive sa redirection.
- Supprimer l'entité désactive ses redirections automatiques : ses anciens chemins répondent 404.

Pour ne pas en créer :

```yaml
austral_seo:
    redirection:
        auto: false
```

### Ajouter une redirection

Dans l'administration, module **Redirection**. En PHP :

```php
use App\Entity\Austral\SeoBundle\Redirection;

$redirection = (new Redirection())
  ->setLanguage('fr')
  ->setUrlSource('promo-noel')
  ->setUrlDestination('desserts?saison=hiver')
  ->setStatusCode(302)
  ->setIsActive(true);
$entityManager->persist($redirection);
$entityManager->flush();
```

> Une redirection créée en PHP est **inactive** par défaut, et sa langue est obligatoire.

| Code | Constante de `RedirectionInterface` | Sens |
|------|-------------------------------------|------|
| 301 | `STATUS_CODE_MOVED_PERMANENTLY` | Déplacée pour toujours |
| 302 | `STATUS_CODE_FOUND` | Déplacée pour un temps |
| 410 | `STATUS_CODE_GONE` | Supprimée, sans destination |

### La destination

| Destination | Résultat |
|-------------|----------|
| `/desserts?x=1#haut` | Acceptée, enregistrée sans le premier `/` |
| `https://www.exemple.fr/a` | Acceptée |
| `//exemple.fr`, `javascript:…`, une valeur avec un espace | Remplacée par `null` |

Pour un autre site, le formulaire de l'administration vérifie l'hôte :

```yaml
austral_seo:
    redirection:
        allowed_domains: ['www.exemple.fr']
```

En PHP, cette liste n'est pas vérifiée. Utilisez la contrainte `Austral\SeoBundle\Validator\AllowedDomain` sur vos propres formulaires.

Le formulaire refuse aussi :

- une destination vide, sauf avec le code 410. Pour l'accueil, écrivez `/` ;
- une destination égale à la source.

En PHP, ces règles ne sont pas vérifiées. Une redirection vers elle-même est alors ignorée : son chemin répond 404.

> Deux redirections qui se renvoient l'une à l'autre ne sont pas détectées : le navigateur tourne en boucle.

> Si vos routes ont un préfixe, comme `/{_locale}`, il n'est pas dans la destination. L'écouteur du premier exemple l'ajoute pour les redirections automatiques. Pour une redirection manuelle, écrivez-le : `fr/desserts`.
