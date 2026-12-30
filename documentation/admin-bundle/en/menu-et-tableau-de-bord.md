# Menu and dashboard

[Contents](README.md)

## The menu

The menu contains the modules that the user can open. It builds itself.

```yaml
recipes:
    picto: austral-picto/book
    navigation: { position: 10 }
```

| Option | Default | Role |
|--------|------------|------|
| `navigation.position` | `0` | Order, the smallest first; when equal, the order of the configuration |
| `navigation.enabled` | `true` | `false`: not in the menu, but the page still exists |
| `picto` | | Icon, with its folder: `austral-picto/book` |

- The icons provided are the files of `assets/svg/austral-picto/` in design-bundle.
- Your modules go between the pages and the settings: see [the positions of the bundles](#the-positions-of-the-bundles).
- A container appears as soon as one of its children is allowed.
- The children of an entity module are only in the menu if the user can also open this module.

Removing a module from the menu does not protect it. For that, use the [rights](droits.md).

### The positions of the bundles

| Group | Entry | Position |
|--------|--------|----------|
| **Content** | Pages | 10 |
| | *Your modules* | 11 to 49 |
| | Navigations | 50 |
| | Content blocks | 60 |
| **Site** | SEO | 200 |
| | Domains | 210 |
| | Config | 220 |
| | Emails | 230 |
| **Access** | Security | 1000 |
| | API | 1010 |
| | MCP | 1020 |
| **Technical monitoring** | Logs | 2000 |
| | Cache | 2010 |
| | Configuration status | 2020 |
| | Trash | 3000 |

Between 240 and 999, your module goes between the emails and the security. Without a position, it comes before everything else.

To move an entry of a bundle, give it another position:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        email:
            navigation: { position: 70 }
```

## The tiles

The dashboard shows one tile per first-level module that is in the menu. A container shows those of its children.

```yaml
recipes:
    pictoTile: folder
    tile: { position: 5 }
```

| Option | Default | Role |
|--------|------------|------|
| `tile.position` | `0` | Order of the tiles of the dashboard |
| `tile.enabled` | `true` | `false`: no tile |
| `pictoTile` | the `picto` | An illustration, or an icon with its folder |

A name without a folder is a color illustration: `box`, `building`, `calendar`, `cart`, `category`, `code`, `creditcard`, `domain`, `email`, `event`, `file`, `folder`, `gear`, `link`, `lock`, `map`, `message`, `network`, `notification`, `parameters`, `picture`, `security`, `stats`, `target`, `template`, `user`, `warning`, `world`…

With the attribute: `#[AsAdminModule(pictoTile: 'folder', tile: ['position' => 5])]`. In a container, the tiles follow `navigation.position`.

## Add to the dashboard

The `DASHBOARD` event receives numbers, statuses and shortcuts:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\EntityManager\RecipeEntityManager;
use Austral\AdminBundle\Dashboard\Action;
use Austral\AdminBundle\Dashboard\Status;
use Austral\AdminBundle\Dashboard\Tile;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\DashboardEvent;
use Austral\AdminBundle\Module\ModuleFactory;
use Austral\AdminBundle\Routing\AdminUrlGenerator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: AdminEvents::DASHBOARD)]
final class DashboardListener
{
  public function __construct(
    private readonly RecipeEntityManager $recipes,
    private readonly ModuleFactory $modules,
    private readonly AdminUrlGenerator $urls,
  ) {
  }

  public function __invoke(DashboardEvent $event): void
  {
    $module = $this->modules->create('recipes');
    $total = $this->recipes->countAll();

    $event->addTile(new Tile(
      'recipes',
      'dashboard.tiles.recipes',
      $total,
      $module->isGranted() ? $this->urls->module($module) : null,
      'folder',
      4,
      ['%count%' => $total],
    ));
    $event->addStatus(new Status('orders', 'dashboard.statuses.orders', true));

    if ($module->isGranted('create'))
    {
      $event->addAction(new Action('recipe', 'dashboard.actions.recipe', $this->urls->module($module, 'create'), 'austral-picto/plus'));
    }
  }
}
```

```yaml
# translations/austral.en.yaml
dashboard:
  tiles:
    recipes: '{0} No recipe|{1} Recipe|]1,Inf[ Recipes'
  statuses:
    orders: Commandes en ligne
  actions:
    recipe: Add a recipe
```

`create()` expects the **path** of the module: `recipes`, or `cooking/recipes` with a parent.

| Class | Arguments |
|--------|-----------|
| `Tile` | name, text, value, address, icon, color (1 to 6), parameters of the text, position |
| `Status` | name, text, active or not, description, position |
| `Action` | name, text, address, icon, parameters of the text, position, method, confirmation |

- A missing position is 100, the smallest first.
- The same name replaces the previous value.
- A tile without an address is plain information.
- The rights are not checked for you: test `isGranted()`, as in the example.

> The parameter is written `%count%`, as in the translation. It also works with an ICU file `austral+intl-icu.en.yaml`, where the text contains `{count}`.

### A shortcut that changes data

A shortcut is a link. To clear a cache or start a process, send it in POST, with a confirmation:

```php
$event->addAction(new Action(
  'export',
  'dashboard.actions.export.entitled',
  $this->urls->module($module),
  'austral-picto/refresh',
  method: Action::METHOD_POST,
  confirm: 'dashboard.actions.export.confirm',
));
```

The shortcut becomes a button, with the CSRF token of the back office. `confirm` is a translation key, reserved for POST. An address of another site is ignored.

The page that receives the request checks the token itself, with [`CsrfGuard`](pages-et-actions.md):

```php
if (!$request->isMethod('POST'))
{
  throw new MethodNotAllowedHttpException(['POST']);
}
$this->csrf->check($request);
```

### A free block

```php
$event->addBlock('news', 'admin/dashboard/news.html.twig', ['items' => $items], 500);
$event->removeBlock('modules');
```

The blocks are below the numbers, the statuses and the shortcuts. The one of the module tiles is named `modules`, in position 1000. To remove it, your listener is enough: the block is added before the event.

## The configuration page

`/austral-admin/status-configuration` checks the site: HTTPS, environment, debug mode, emails, then the checks of the other bundles. Add your own:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\AdminBundle\Configuration\ConfigurationCheck;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\ConfigurationCheckEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: AdminEvents::CONFIGURATION_CHECK)]
final class ImportCheckListener
{
  public function __construct(#[Autowire('%kernel.project_dir%/var/import')] private readonly string $directory)
  {
  }

  public function __invoke(ConfigurationCheckEvent $event): void
  {
    $event->add(ConfigurationCheck::check(
      'import',
      'directory',
      is_writable($this->directory),
      'configuration.import.entitled',
      'configuration.import.description',
    ));
  }
}
```

`check()` gives "OK" or "Warning". A sixth argument changes the status in case of failure: `ConfigurationCheck::STATUS_ERROR`. The constructor also accepts a value to show and a group:

```php
new ConfigurationCheck('import', 'size', ConfigurationCheck::STATUS_INFO, 'configuration.import_size.entitled', value: '12 Mo', group: 'configuration.import_group')
```

The title of the category is `configuration.categories.import`, and its explanation, optional, `configuration.descriptions.import`.

This page is an ordinary module: its role is `ROLE_STATUS_CONFIGURATION`.
