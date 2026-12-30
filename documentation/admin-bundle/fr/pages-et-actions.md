# Pages et actions

[Sommaire](README.md)

| Besoin | Solution |
|--------|----------|
| Une page sans entité : statistiques, import | [Un module page](#une-page-propre-au-projet) |
| Un bouton sur chaque recette : aperçu, archivage | [Une action sur une entité](#une-action-sur-une-entité) |
| Un bouton dans l'en-tête du formulaire, vers n'importe quelle adresse | [Les boutons du formulaire](#les-boutons-du-formulaire) |

## Une page propre au projet

Une page est un module sans `entity_manager`. `index` est obligatoire, les autres actions sont libres :

```yaml
austral_admin:
    modules:
        statistics:
            name:       Statistiques
            picto:      austral-picto/bar-chart
            class:      App\Admin\StatisticsAdmin
            actions:
                index:  index       # /austral-admin/statistics
                data:   data        # /austral-admin/statistics/data
```

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use App\EntityManager\RecipeEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Event\PageAdminEvent;
use Symfony\Component\HttpFoundation\JsonResponse;

final class StatisticsAdmin extends Admin
{
  public function __construct(private readonly RecipeEntityManager $recipes)
  {
  }

  public function index(PageAdminEvent $event): void
  {
    $event
      ->setTemplate('admin/statistics.html.twig')
      ->addVars(['total' => $this->recipes->countAll()]);
  }

  public function data(PageAdminEvent $event): void
  {
    $event->setResponse(new JsonResponse(['total' => $this->recipes->countAll()]));
  }
}
```

```twig
{# templates/admin/statistics.html.twig #}
{% extends '@AustralAdmin/module/page.html.twig' %}

{% block content %}
  {{ parent() }}
  <p>{{ total }} recettes</p>
{% endblock %}
```

`parent()` affiche l'en-tête avec le nom du module.

La méthode ne retourne rien. Elle répond avec l'événement :

| Méthode | Rôle |
|---------|------|
| `setTemplate($template)`, `addVars($vars)` | Afficher un template |
| `setStatus($code)` | Code HTTP, comme 422 pour un formulaire avec des erreurs |
| `setResponse($response)` | Répondre autre chose : redirection, JSON, fichier |
| `getRequest()`, `getModule()`, `getAction()` | Lire la demande |

Sans template, la page affiche la variable `content`, s'il y en a une.

### Une page qui modifie des données

> Le bundle ne vérifie **pas** le jeton CSRF sur ces pages, même en POST. Utilisez un formulaire Symfony, qui a son propre jeton, ou vérifiez-le vous-même :

```php
use Austral\AdminBundle\Security\CsrfGuard;
use Symfony\Component\HttpFoundation\Response;

// CsrfGuard est reçu dans le constructeur : private readonly CsrfGuard $csrf
public function purge(PageAdminEvent $event): void
{
  $request = $event->getRequest();
  if (!$request->isMethod('POST'))
  {
    $event->setResponse(new Response(null, Response::HTTP_METHOD_NOT_ALLOWED));

    return;
  }
  $this->csrf->check($request);
  // ...
}
```

```twig
<form method="post" action="{{ austral_admin_module_url(module, 'purge') }}">
  <input type="hidden" name="_token" value="{{ austral_admin_csrf_token() }}">
  <button>Vider</button>
</form>
```

Un jeton absent ou faux donne une erreur 403.

## Une action sur une entité

```yaml
recipes:
    # ...
    extendActions:
        preview:
            method:     preview
            picto:      austral-picto/eye
            target:     _blank
        archive:
            method:     archive
            picto:      austral-picto/archive
            post:       true
            confirm:    confirm.archive
```

Chaque action ajoute un bouton sur les lignes de la liste et dans l'en-tête du formulaire, une adresse (`/austral-admin/recipes/12/archive`) et un droit (`ROLE_RECIPES_ARCHIVE`).

| Option | Par défaut | Rôle |
|--------|------------|------|
| `method` | obligatoire | Méthode de la classe Admin |
| `picto` | | Icône |
| `post` | `false` | Le bouton envoie un formulaire avec le jeton CSRF. L'adresse ne répond qu'en POST |
| `confirm` | | Question à confirmer, clé de traduction. Demande `post: true` |
| `target` | | `_blank` pour un nouvel onglet. Pas avec `post: true` |
| `is_internal` | `true` | `false` : lien normal, sans chargement partiel. À mettre pour un fichier à télécharger |

La forme courte `preview: preview` garde ces valeurs par défaut.

```php
public function preview(PageAdminEvent $event): void
{
  $event->setTemplate('admin/recipe/preview.html.twig');
}

public function archive(PageAdminEvent $event): void
{
  $recipe = $event->getObject();
  if ($recipe instanceof Recipe)
  {
    $recipe->setIsPublished(false);
    $this->recipes->update($recipe);
  }
}
```

- `getObject()` donne l'entité, déjà chargée avec les restrictions de `configureQuery()`.
- Sans template ni réponse, l'utilisateur revient à la liste.
- En POST, le jeton CSRF est déjà vérifié : une demande sans jeton reçoit une erreur 403.

> **Mettez `post: true` sur toute action qui modifie quelque chose.** Un lien répond alors 405 et n'exécute rien. Sans cette option, l'adresse répond aussi en GET, sans jeton : un simple lien depuis un autre site peut déclencher l'action. Pour une page qui affiche puis enregistre un formulaire, testez `$event->getRequest()->isMethod('POST')` avant de modifier.

```twig
{# templates/admin/recipe/preview.html.twig #}
{% extends '@AustralAdmin/module/page.html.twig' %}

{% block content %}
  <twig:Austral:Headband title="{{ object.title }}" backUrl="{{ austral_admin_object_url(module, 'edit', object) }}"/>
  <div>{{ object.content|nl2br }}</div>
{% endblock %}
```

Le template reçoit `object`, `module` et vos variables.

Traduisez le bouton, la question et le nom du droit :

```yaml
# translations/austral.fr.yaml
actions:
  preview: Aperçu
  archive: Archiver
confirm:
  archive: Archiver cette recette ?
roles:
  preview: Aperçu
  archive: Archiver
```

> Une action ne peut pas prendre un nom de l'administration : `create`, `edit`, `export`…, ni les anciens noms `change`, `download` et `sortable`. Le cache ne se construit pas, et l'erreur donne la liste.

## Les boutons du formulaire

L'en-tête de la page d'édition contient vos actions, puis « Ajouter », « Dupliquer » et « Supprimer ». Changez-les dans `configureFormMapper()` :

```php
use Austral\AdminBundle\Page\FormAction;
use Austral\Contracts\Action\Action;

public function configureFormMapper(FormAdminEvent $event): void
{
  $mapper = $event->getMapper();
  $mapper->addFieldset('recipe')->add(Field\TextField::create('title'));
  if ($event->isCreate())
  {
    return;
  }

  $module = $event->getModule();
  $recipe = $event->getObject();
  $mapper
    ->removeAction('create')
    ->addAction(new Action('website', [
      'url' => 'https://www.example.com/recettes/'.$recipe->getId(),
      'picto' => 'austral-picto/eye',
      'target' => '_blank',
    ]), 10)
    ->addAction(new FormAction('archive', [
      'url' => $this->urls->object($module, 'archive', $recipe),
      'method' => FormAction::METHOD_POST,
      'attr' => ['data-confirm' => 'confirm.archive'],
      'granted' => $module->isGranted('archive'),
    ]));
}
```

- `Action` est un lien. Avec `METHOD_POST`, `FormAction` envoie un formulaire avec le jeton CSRF. Un POST vers un autre site n'est pas affiché.
- Une action de même nom remplace la précédente, et le nombre donne la position.
- Une action ajoutée ici est visible par tous, sauf si vous donnez `granted`.
- `$this->urls` est `Austral\AdminBundle\Routing\AdminUrlGenerator`.

La page de création n'a pas de boutons d'en-tête, sauf ceux que vous ajoutez.
