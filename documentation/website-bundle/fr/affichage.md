# Afficher une page

[Sommaire](README.md)

Quand un visiteur demande une adresse, le bundle trouve la page, appelle votre **handler**, puis affiche le **template** de la page. Il n'y a pas de contrôleur à écrire.

```
adresse → page → handler (prépare les données) → template → variables %cle% remplacées
```

## Le template

Le [modèle](pages.md#les-modèles-daffichage) choisi pour la page donne le template. Il reçoit :

| Variable | Contenu |
|----------|---------|
| `currentPage` | L'objet de l'adresse : une page, ou [une entité du projet](etendre.md) |
| `pageParent` | Sa page parente, `null` pour l'accueil |
| `statusCode` | Code de l'erreur, sur une page d'erreur seulement |
| `template` | `template.name` et `template.path` |

Avec en plus tout ce que votre handler ajoute.

```twig
{# templates/website/recipes.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
  {% if pageParent %}
    <a href="{{ austral_path(pageParent) }}">{{ pageParent }}</a>
  {% endif %}
  <h1>{{ currentPage.refH1OrDefault }}</h1>
  <ul>
    {% for recipe in recipes %}
      <li><a href="{{ austral_path(recipe) }}">{{ recipe.title }}</a></li>
    {% endfor %}
  </ul>
  {{ austral_content_block(currentPage) }}
{% endblock %}
```

Le résumé et le nom sont du texte simple : Twig les protège, n'ajoutez pas `|raw`. Pour l'image, utilisez [les fonctions d'entity-file-bundle](../../entity-file-bundle/fr/images.md).

## Le handler

Le handler prépare les données. Celui du projet étend celui du bundle :

```php
<?php

declare(strict_types=1);

namespace App\Handler;

use App\EntityManager\RecipeEntityManager;
use Austral\WebsiteBundle\Entity\Interfaces\PageInterface;
use Austral\WebsiteBundle\Handler\WebsiteHandler as BaseWebsiteHandler;
use Symfony\Contracts\Service\Attribute\Required;

class WebsiteHandler extends BaseWebsiteHandler
{
  private RecipeEntityManager $recipes;

  #[Required]
  public function setRecipes(RecipeEntityManager $recipes): void
  {
    $this->recipes = $recipes;
  }

  protected function initPageEntityPage(): void
  {
    if ($this->page instanceof PageInterface && 'recipes' === $this->page->getTemplate())
    {
      $this->templateParameters?->addParameters('recipes', $this->recipes->selectAll('title', 'ASC'));
    }
  }
}
```

```yaml
# config/packages/austral_website.yaml
austral_website:
    handler: App\Handler\WebsiteHandler
```

`recipes` est le [modèle](pages.md#les-modèles-daffichage) choisi pour la page dans l'administration. Pour viser une page par sa clé, écrivez d'abord cette clé avec un compte root : une page créée sans clé en reçoit une avec un identifiant, comme `recettes-<uuid>`.

`#[Required]` évite de recopier les neuf arguments du constructeur parent. `RecipeEntityManager` est un [entity manager Austral](../../entity-bundle/fr/entity-manager.md) de votre projet.

### Les étapes

Pour chaque page, dans cet ordre :

| Méthode | Appelée |
|---------|---------|
| `pageBefore()` | Toujours |
| `initPageEntity<Classe>()` | Selon l'objet affiché : `initPageEntityPage()`, `initPageEntityRecipe()`. Facultative |
| `init()` | Toujours |
| `pageAfter()` | Toujours |

### Ce que le handler connaît

| Appel | Résultat |
|-------|----------|
| `$this->page` | L'objet affiché |
| `$this->getUrlParameter()` | Son adresse, avec son référencement |
| `$this->getRequest()`, `$this->getSession()` | Requête et session |
| `$this->templateParameters` | `addParameters()` ajoute une variable, `setPath()` change le template |
| `$this->getConfigVariable()` | [Réglages du site](reglages-du-site.md#en-php) |
| `$this->isGranted('ROLE_…')` | Droit de l'utilisateur. Toujours faux sans firewall sur le site |

Les autres raccourcis sont ceux du [handler de http-bundle](../../http-bundle/fr/evenements.md#le-handler).

> Le handler est partagé entre les requêtes. Si vous gardez une donnée de la requête dans une propriété, videz-la dans `reset()`, et appelez `parent::reset()`.

### Rediriger

```php
protected function pageAfter(): void
{
  if ('ancienne' === $this->page?->getKeyname())
  {
    $this->setRedirectUrl('/recettes')->setRedirectStatus(302);
  }
}
```

Sans `setRedirectStatus()`, la redirection est définitive (301). Pour rediriger une ancienne adresse, le module [Redirections](../../seo-bundle/fr/pages-et-liens.md#les-redirections) suffit.

### Modifier la réponse

```php
use Symfony\Component\HttpFoundation\Response;

public function executeResponse(Response $response): void
{
  $response->headers->set('X-Robots-Tag', 'noarchive');
}
```

> Une [page protégée](../../seo-bundle/fr/protection.md) que le visiteur n'a pas ouverte n'appelle pas le handler, ni `executeResponse()`.

## Une page de plus : imprimer, étape, résultat

Pour ajouter `/…/imprimer` derrière chaque page, déclarez une route **avant** l'import de celles du bundle :

```yaml
# config/routes.yaml
app_print:
    path: /{slug}/imprimer
    controller: Austral\WebsiteBundle\Controller\WebsiteController::page
    requirements: { slug: .+ }
    defaults:
        _austral_http_event: Austral\WebsiteBundle\Event\WebsiteHttpEvent
        _austral_page: true
        _handler_method: print
```

```php
// App\Handler\WebsiteHandler
protected function print(): void
{
  $this->templateParameters?->setPath('website/print.html.twig')
    ->addParameters('portions', $this->getRequest()?->query->getInt('portions', 4));
}
```

La page de `slug` est cherchée comme d'habitude : 404, redirections, brouillons et protection compris. `print()` remplace les quatre étapes.

## Une page sans entité : la recherche

Sans `_austral_page`, aucune page n'est cherchée. Le modèle qui porte le nom de la méthode est utilisé :

```yaml
# config/routes.yaml
app_search:
    path: /recherche
    controller: Austral\WebsiteBundle\Controller\WebsiteController::page
    defaults:
        _austral_http_event: Austral\WebsiteBundle\Event\WebsiteHttpEvent
        _handler_method: search
```

```yaml
austral_website:
    templates:
        search: { path: 'website/search.html.twig', isChoice: false }
```

```php
protected function search(): void
{
  $search = trim((string) $this->getRequest()?->query->get('q'));
  $this->templateParameters?->addParameters('search', $search);
}
```

- `currentPage` n'existe pas dans ce template.
- [Donnez-lui un titre](../../seo-bundle/fr/balises.md#changer-une-valeur-en-php), sinon la page n'a pas de `<title>`.
- Une méthode mal écrite dans `_handler_method` ne donne pas d'erreur : rien n'est appelé.

Un contrôleur Symfony ordinaire convient aussi. Il n'a alors ni les variables `%cle%`, ni les pages d'erreur du site, sauf si sa route a `_austral_http_event`.

## Les pages d'erreur

Une page d'erreur est une page ordinaire, reconnue à sa clé :

| Clé | Affichée pour |
|-----|---------------|
| `error-404` | Une page introuvable |
| `error-410` | Une page [supprimée](../../seo-bundle/fr/pages-et-liens.md#ajouter-une-redirection), avec une redirection 410 |
| `error-500` | Une erreur du serveur |
| `error` | Toutes les autres |

La page du site passe avant celle de tous les domaines. Elle doit être **publiée**, non protégée, et exister dans la langue du visiteur.

- `ROLE_ROOT` écrit la clé dans le formulaire. En PHP : `setKeyname('error-404')`.
- Le handler et le template sont ceux d'une page. `statusCode` donne le code.
- La page a aussi sa propre adresse. Retirez-la du sitemap et de l'indexation dans sa partie SEO.

Sans page d'erreur :

| Erreur | Affichage |
|--------|-----------|
| 500 et plus | Une page simple fournie par le bundle, sans requête en base |
| Les autres | La page d'erreur de Symfony |

Pour changer la page simple, copiez-la dans `templates/bundles/AustralWebsiteBundle/error/error.html.twig`.

> En environnement `dev`, la page de Symfony s'affiche toujours. Testez les pages d'erreur dans un autre environnement.

## Les adresses qui commencent par `_`

La route des pages laisse à Symfony les chemins qui **commencent** par `_`, comme `/_profiler`. Tous les autres sont pour le site : une ancienne adresse comme `/ancienne_page` peut être [redirigée](../../seo-bundle/fr/pages-et-liens.md#ajouter-une-redirection).
