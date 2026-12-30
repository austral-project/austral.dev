# Garder un morceau de page

[Sommaire](README.md)

`RenderCache` garde le HTML d'un morceau de page : une liste d'articles, un menu, une fiche.

## Exemple

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Article;
use App\Repository\ArticleRepository;
use Austral\CacheBundle\Cache\CacheTag;
use Austral\CacheBundle\Cache\RenderCache;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
  #[Route('/', name: 'app_home', methods: ['GET'])]
  public function __invoke(RenderCache $renderCache, ArticleRepository $articleRepository): Response
  {
    $latest = $renderCache->get(
      'latest_articles',
      'home',
      fn (): string => $this->renderView('article/_latest.html.twig', ['articles' => $articleRepository->findLatest()]),
      tags: [CacheTag::forClass(Article::class)],
    );

    return $this->render('home.html.twig', ['latest' => $latest]);
  }
}
```

```twig
{# templates/article/_latest.html.twig #}
<ul>
  {% for article in articles %}
    <li>{{ article.name }}</li>
  {% endfor %}
</ul>
```

```twig
{# templates/home.html.twig #}
<h1>Accueil</h1>
{{ latest|raw }}
```

Au premier passage, la fonction est appelée et son HTML est gardé. Ensuite, ni la requête ni le template ne sont exécutés. Dès qu'un article est créé, modifié ou supprimé, le morceau est préparé à nouveau.

> **Faites la requête dans la fonction**, pas avant : c'est ce qui fait gagner du temps.

## Les arguments

```php
$renderCache->get($name, $id, $callback, entities: [], tags: [], ttl: null);
```

| Argument | Rôle |
|----------|------|
| `name` | Sorte de morceau : `article_card`, `menu`… Préfixez-le si vous écrivez un bundle |
| `id` | Lequel : l'identifiant de l'entité, ou un mot fixe comme `home` |
| `callback` | Prépare le HTML et le retourne |
| `entities` | Entités affichées |
| `tags` | Autres dépendances |
| `ttl` | Durée en secondes, `0` pour illimitée. Par défaut, celle de la configuration |

`name` et `id` doivent suffire à reconnaître le morceau. Si le HTML dépend aussi d'un numéro de page ou d'un format, ajoutez-le à l'`id` : `"$id-large"`.

## Dire de quoi dépend un morceau

**C'est le point important** : le cache ne devine pas les entités lues dans la fonction. Une entité oubliée laisse un ancien texte affiché.

| Le morceau montre | Donnez |
|-------------------|--------|
| une ou plusieurs entités connues | `entities: [$article, $author]` |
| une liste | `tags: [CacheTag::forClass(Article::class)]` |

```php
$renderCache->get('article_card', $article->getId(), $render, entities: [$article]);
```

- Avec `entities`, seul le changement de **ces** entités compte. Un autre article modifié ne touche pas ce morceau.
- Avec `forClass()`, tout changement d'un article compte, une création aussi. Il faut la classe exacte de l'entité : une classe parente ou une interface ne marche pas.
- Une entité sans identifiant dans la base est suivie par sa classe.

### Entités traduites

Donnez seulement l'entité principale. Le changement d'une de ses [traductions](../../entity-translate-bundle/fr/README.md) compte comme le sien, pour `entities` comme pour `forClass()` :

```php
$renderCache->get('page_card', $page->getId(), $render, entities: [$page]);
```

## Une version par contexte

La même demande peut donner un HTML différent selon la page. Chaque **contexte** a donc sa version :

| Contexte | Fourni par |
|----------|------------|
| Langue de la requête | cache-bundle |
| Domaine | domain-bundle |

Si votre HTML dépend d'autre chose, ajoutez-le. Ici, un thème clair ou sombre choisi par un cookie :

```php
<?php

declare(strict_types=1);

namespace App\Cache;

use Austral\CacheBundle\Cache\CacheContextProviderInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class ThemeCacheContext implements CacheContextProviderInterface
{
  public function __construct(private readonly RequestStack $requestStack)
  {
  }

  public function getCacheContext(): array
  {
    return ['theme' => 'dark' === $this->requestStack->getCurrentRequest()?->cookies->get('theme') ? 'dark' : 'light'];
  }
}
```

La classe est reconnue toute seule. Limitez-vous à quelques valeurs : chaque valeur multiplie le nombre de versions gardées, pour **tous** les morceaux.

## Ce qu'il ne faut pas garder

> Un morceau gardé est montré à **tous les visiteurs**. N'y mettez jamais le nom du visiteur, son panier, ce que ses droits lui permettent de voir, ni un formulaire avec son jeton CSRF.

La fonction Twig `austral_csp_nonce()` peut être utilisée sans risque dans un morceau gardé : http-bundle met la bonne valeur dans chaque page. La réponse doit passer par Symfony, comme une page normale.

Un CSS ou un JavaScript ajouté depuis la fonction (Encore, AssetMapper) ne l'est plus quand le morceau vient du cache. Chargez-les dans la page.

## Vider à la main

```php
$renderCache->invalidate('article_card', $article->getId());   // un morceau, dans tous ses contextes
$renderCache->invalidate('article_card');                      // toute cette sorte
$renderCache->invalidateTags([CacheTag::ofEntity($article)]);        // tout ce qui montre cet article
```

## Afficher sans le cache

Pour un aperçu avant publication :

```php
$renderCache->disable();
```

Le cache n'est ni lu ni rempli jusqu'à la fin de la requête.
