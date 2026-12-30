# Customize

[Contents](README.md)

| Need | How |
|--------|-------|
| Colors, fonts, rounded corners | [A theme file](#change-the-colors-and-the-fonts) |
| Your CSS or your JavaScript | [One more entry](#add-your-css-and-your-javascript) |
| The content of a page | [A template](#change-a-template) |
| The behavior of a module, of another bundle for example | [A listener](#act-on-every-module) |

## Build the styles and the scripts

Your project builds the back office with Webpack Encore. The Flex recipe copies these two files; without Flex, write them.

```json
{
    "private": true,
    "devDependencies": {
        "@austral/admin": "file:vendor/austral/admin-bundle",
        "@babel/core": "^8.0.0",
        "@babel/preset-env": "^8.0.0",
        "@symfony/webpack-encore": "^7.2.0",
        "sass": "^1.80.0",
        "sass-loader": "^17.0.0",
        "webpack": "^5.82.0",
        "webpack-cli": "^6.0.0 || ^7.0.0"
    },
    "scripts": {
        "dev": "encore dev",
        "watch": "encore dev --watch",
        "build": "encore production --progress"
    }
}
```

```js
// webpack.config.mjs
import path from "node:path";
import Encore from "@symfony/webpack-encore";
import configureAustralAdmin from "./vendor/austral/admin-bundle/encore.mjs";

if (!Encore.isRuntimeEnvironmentConfigured())
{
  Encore.configureRuntimeEnvironment(process.env.NODE_ENV || "dev");
}

configureAustralAdmin(Encore)
  .setOutputPath("public/build/")
  .setPublicPath("/build")
  .splitEntryChunks()
  .enableSingleRuntimeChunk()
  .cleanupOutputBeforeBuild()
  .enableSourceMaps(!Encore.isProduction())
  .enableVersioning(Encore.isProduction());

const config = await Encore.getWebpackConfig();
config.resolve.modules = [path.resolve("node_modules"), "node_modules"];

export default config;
```

- If there is also a `webpack.config.js`, delete it: it is read first.
- The scripts of the other Austral bundles installed are added by themselves.
- Run `npm run build` again after an update of the bundles.
- If you change the output folder, give the new file in `austral_admin.build`.

## Change the colors and the fonts

A file of `assets/theme/` replaces the one that has the same name in `assets/styles/theme/` of design-bundle:

| File | Content |
|---------|---------|
| `colors/lightmode.scss`, `colors/darkmode.scss` | Colors of the light and dark themes |
| `atoms/main.scss`, `atoms/desktop.scss`, `atoms/mobile.scss` | Fonts, rounded corners, sizes, spacing |
| `section/primary.scss`, `section/secondary.scss` | Backgrounds and contrasts of the sections |

```bash
mkdir -p assets/theme/colors
cp vendor/austral/design-bundle/assets/styles/theme/colors/lightmode.scss assets/theme/colors/
```

> The **whole** file is replaced: always start from a copy, and compare it with the original after an update.

## Add your CSS and your JavaScript

Declare an entry after `configureAustralAdmin(Encore)`:

```js
configureAustralAdmin(Encore)
  .addEntry("admin-app", "./assets/admin/admin.js")
  // ...
```

Then load it with this template, which the back office includes in the head of each page if it exists:

```twig
{# templates/AustralAdmin/Layout/head.html.twig #}
{{ austral_admin_styles('admin-app') }}
{{ austral_admin_scripts('admin-app') }}
```

Respect the capital letters of this path.

The back office can reload a part of the page without reading everything again: a script attached to elements must take this into account.

> The templates of the bundle have neither style nor script in the HTML, to stay compatible with a [strict security policy](../../http-bundle/en/securite.md). Do the same.

## Change a template

### Everywhere

As for any Symfony bundle, a file of `templates/bundles/AustralAdminBundle/` replaces the original. `@!` lets you extend it:

```twig
{# templates/bundles/AustralAdminBundle/dashboard.html.twig #}
{% extends '@!AustralAdmin/dashboard.html.twig' %}

{% block content %}
  <p>Bienvenue !</p>
  {{ parent() }}
{% endblock %}
```

| Template | Page |
|----------|------|
| `layout.html.twig` | Common structure: blocks `title`, `stylesheets`, `header`, `body`, `content`, `javascripts` |
| `dashboard.html.twig`, `dashboard/modules.html.twig` | Dashboard, tiles of the modules |
| `module/list.html.twig`, `module/form.html.twig` | List, form |
| `module/tiles.html.twig`, `module/page.html.twig` | Tiles of a container, free page |
| `list/austral-admin-list.html.twig` | Rows, cells and buttons of the lists |
| `security/*.html.twig` | Login |
| `email/*.html.twig` | Text of the [emails](connexion.md#the-emails), without their layout |

### For a single module

The `PAGE_RENDER` event changes the template or adds variables:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\PageRenderEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: AdminEvents::PAGE_RENDER)]
final class RecipeFormPageListener
{
  public function __invoke(PageRenderEvent $event): void
  {
    if ('edit' === $event->getPage() && 'recipes' === $event->getModule()?->getPath())
    {
      $event->setTemplate('admin/recipe/form.html.twig')->addVars(['tips' => ['Check the quantities again.']]);
    }
  }
}
```

```twig
{# templates/admin/recipe/form.html.twig #}
{% extends '@AustralAdmin/module/form.html.twig' %}

{% block form_fieldsets %}
  <ul>
    {% for tip in tips %}
      <li>{{ tip }}</li>
    {% endfor %}
  </ul>
{% endblock %}
```

`form_fieldsets` adds content below the fields, in the main column. `form_after` contains the dialogs, outside the form: keep `parent()`.

`getPage()` is `dashboard`, `list`, `create`, `edit`, `variants`, `container`, `page`, `action`, `translation`, `account`, `login`, `login_link`, `login_link_check`, `password_forgot`, `password_reset` or `two_factor`. In a dialog, `create_modal`, `edit_modal` or `translation_modal`.

## Act on every module

The events of a module first go through its Admin class, then through the listeners of the project. You can therefore complete a module without touching its class:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Recipe;
use Austral\AdminBundle\Event\AdminEvents;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\ListBundle\Column\ValueColumn;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: AdminEvents::LIST_CONFIGURE)]
final class RecipeListListener
{
  public function __invoke(ListAdminEvent $event): void
  {
    if (Recipe::class === $event->getModule()->getEntityClass())
    {
      $event->getMapper()->add(new ValueColumn('servings'));
    }
  }
}
```

The listener receives the events of **every** module: always check which one. Their list is in the [reference](reference.md#events).

To replace the whole class of a module, give yours in YAML with [the key of the module](modules.md#change-a-module-of-a-bundle).

## Ship a module in a bundle

> This part is for bundle authors.

Declare the modules in a YAML file, added by the extension of the bundle:

```php
use Austral\AdminBundle\DependencyInjection\AdminModulesPrepender;
use Symfony\Component\DependencyInjection\ContainerBuilder;

public function prepend(ContainerBuilder $container): void
{
  AdminModulesPrepender::prepend($container, __DIR__.'/../Bridge/Admin/austral_admin.yaml');
}
```

The file contains `austral_admin: modules: …`, as in a project. Nothing happens if admin-bundle is not enabled, and the project can change everything. Do not use the `#[AsAdminModule]` attribute in a bundle.

Without autoconfiguration, add the tags `austral.admin` to the Admin class and `austral.admin.module_variants` to a variant provider.

### Add scripts to the build

An `encore.mjs` file at the root of the bundle is read by the one of admin-bundle:

```js
import path from "node:path";
import { fileURLToPath } from "node:url";

const directory = path.dirname(fileURLToPath(import.meta.url));

export default function (Encore, { options })
{
  return { admin: [path.resolve(directory, "assets/admin.js")] };
}
```

- Only the bundles of `vendor/austral/` are looked for.
- The function can set up Encore, but does not add an entry. No `await` at the first level of the file.
- The project chooses the bundles with `configureAustralAdmin(Encore, { bundles: ["notify-bundle"] })`, or `false` for none.

### Add variables to every page

Listen to `austral.event.http.request`, the event of [http-bundle](../../http-bundle/en/evenements.md), after admin-bundle:

```php
public static function getSubscribedEvents(): array
{
  return [HttpEventInterface::EVENT_AUSTRAL_HTTP_REQUEST => ['onRequest', HttpAdminEventSubscriber::PRIORITY - 1]];
}

public function onRequest(HttpEventInterface $httpEvent): void
{
  if ($httpEvent instanceof AdminHttpEvent)
  {
    $httpEvent->getHandler()?->getTemplateParameters()?->addParameters('notice', $this->notices->current());
  }
}
```

The site uses the same event: always check the `AdminHttpEvent` class.
