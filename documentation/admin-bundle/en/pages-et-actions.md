# Pages and actions

[Contents](README.md)

| Need | Solution |
|--------|----------|
| A page without an entity: statistics, import | [A page module](#a-page-of-your-own) |
| A button on each recipe: preview, archiving | [An action on an entity](#an-action-on-an-entity) |
| A button in the header of the form, to any address | [The buttons of the form](#the-buttons-of-the-form) |

## A page of your own

A page is a module without `entity_manager`. `index` is required, the other actions are free:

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
  <p>{{ total }} recipes</p>
{% endblock %}
```

`parent()` shows the header with the name of the module.

The method returns nothing. It answers with the event:

| Method | Role |
|---------|------|
| `setTemplate($template)`, `addVars($vars)` | Show a template |
| `setStatus($code)` | HTTP code, such as 422 for a form with errors |
| `setResponse($response)` | Answer something else: redirection, JSON, file |
| `getRequest()`, `getModule()`, `getAction()` | Read the request |

Without a template, the page shows the `content` variable, if there is one.

### A page that changes data

> The bundle does **not** check the CSRF token on these pages, even in POST. Use a Symfony form, which has its own token, or check it yourself:

```php
use Austral\AdminBundle\Security\CsrfGuard;
use Symfony\Component\HttpFoundation\Response;

// CsrfGuard is received in the constructor: private readonly CsrfGuard $csrf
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

A missing or wrong token gives a 403 error.

## An action on an entity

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

Each action adds a button on the rows of the list and in the header of the form, an address (`/austral-admin/recipes/12/archive`) and a right (`ROLE_RECIPES_ARCHIVE`).

| Option | Default | Role |
|--------|------------|------|
| `method` | required | Method of the Admin class |
| `picto` | | Icon |
| `post` | `false` | The button sends a form with the CSRF token. The address only answers in POST |
| `confirm` | | Question to confirm, translation key. Needs `post: true` |
| `target` | | `_blank` for a new tab. Not with `post: true` |
| `is_internal` | `true` | `false`: normal link, without partial loading. To use for a file to download |

The short form `preview: preview` keeps these default values.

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

- `getObject()` gives the entity, already loaded with the restrictions of `configureQuery()`.
- Without a template or a response, the user goes back to the list.
- In POST, the CSRF token is already checked: a request without a token receives a 403 error.

> **Set `post: true` on every action that changes something.** A link then answers 405 and executes nothing. Without this option, the address also answers in GET, without a token: a simple link from another site can trigger the action. For a page that shows then saves a form, test `$event->getRequest()->isMethod('POST')` before you change anything.

```twig
{# templates/admin/recipe/preview.html.twig #}
{% extends '@AustralAdmin/module/page.html.twig' %}

{% block content %}
  <twig:Austral:Headband title="{{ object.title }}" backUrl="{{ austral_admin_object_url(module, 'edit', object) }}"/>
  <div>{{ object.content|nl2br }}</div>
{% endblock %}
```

The template receives `object`, `module` and your variables.

Translate the button, the question and the name of the right:

```yaml
# translations/austral.en.yaml
actions:
  preview: Preview
  archive: Archiver
confirm:
  archive: Archive this recipe?
roles:
  preview: Preview
  archive: Archiver
```

> An action cannot take a name of the back office: `create`, `edit`, `export`…, nor the old names `change`, `download` and `sortable`. The cache is not built, and the error gives the list.

## The buttons of the form

The header of the edit page contains your actions, then "Add", "Duplicate" and "Delete". Change them in `configureFormMapper()`:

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
      'url' => 'https://www.example.com/recipes/'.$recipe->getId(),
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

- `Action` is a link. With `METHOD_POST`, `FormAction` sends a form with the CSRF token. A POST to another site is not shown.
- An action of the same name replaces the previous one, and the number gives the position.
- An action added here is visible to everyone, unless you give `granted`.
- `$this->urls` is `Austral\AdminBundle\Routing\AdminUrlGenerator`.

The creation page has no header buttons, except those you add.
