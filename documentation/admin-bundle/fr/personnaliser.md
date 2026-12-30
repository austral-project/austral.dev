# Personnaliser

[Sommaire](README.md)

| Besoin | Moyen |
|--------|-------|
| Couleurs, polices, arrondis | [Un fichier de thème](#changer-les-couleurs-et-les-polices) |
| Votre CSS ou votre JavaScript | [Une entrée de plus](#ajouter-votre-css-et-votre-javascript) |
| Le contenu d'une page | [Un template](#changer-un-template) |
| Le comportement d'un module, d'un autre bundle par exemple | [Un écouteur](#agir-sur-tous-les-modules) |

## Construire les styles et les scripts

Votre projet construit l'administration avec Webpack Encore. La recipe Flex copie ces deux fichiers ; sans Flex, écrivez-les.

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

- S'il existe aussi un `webpack.config.js`, supprimez-le : il est lu en premier.
- Les scripts des autres bundles d'Austral installés sont ajoutés tout seuls.
- Relancez `npm run build` après une mise à jour des bundles.
- Si vous changez le dossier de sortie, indiquez le nouveau fichier dans `austral_admin.build`.

## Changer les couleurs et les polices

Un fichier de `assets/theme/` remplace celui qui a le même nom dans `assets/styles/theme/` de design-bundle :

| Fichier | Contenu |
|---------|---------|
| `colors/lightmode.scss`, `colors/darkmode.scss` | Couleurs des thèmes clair et sombre |
| `atoms/main.scss`, `atoms/desktop.scss`, `atoms/mobile.scss` | Polices, arrondis, tailles, espacements |
| `section/primary.scss`, `section/secondary.scss` | Fonds et contrastes des sections |

```bash
mkdir -p assets/theme/colors
cp vendor/austral/design-bundle/assets/styles/theme/colors/lightmode.scss assets/theme/colors/
```

> Le fichier est remplacé **en entier** : partez toujours d'une copie, et comparez-la à l'original après une mise à jour.

## Ajouter votre CSS et votre JavaScript

Déclarez une entrée après `configureAustralAdmin(Encore)` :

```js
configureAustralAdmin(Encore)
  .addEntry("admin-app", "./assets/admin/admin.js")
  // ...
```

Puis chargez-la avec ce template, que l'administration inclut dans l'en-tête de chaque page s'il existe :

```twig
{# templates/AustralAdmin/Layout/head.html.twig #}
{{ austral_admin_styles('admin-app') }}
{{ austral_admin_scripts('admin-app') }}
```

Respectez les majuscules de ce chemin.

L'administration peut recharger une partie de la page sans tout relire : un script qui s'attache à des éléments doit en tenir compte.

> Les templates du bundle n'ont ni style ni script dans le HTML, pour rester compatibles avec une [politique de sécurité stricte](../../http-bundle/fr/securite.md). Faites de même.

## Changer un template

### Partout

Comme pour tout bundle Symfony, un fichier de `templates/bundles/AustralAdminBundle/` remplace l'original. `@!` permet de le prolonger :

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
| `layout.html.twig` | Structure commune : blocs `title`, `stylesheets`, `header`, `body`, `content`, `javascripts` |
| `dashboard.html.twig`, `dashboard/modules.html.twig` | Tableau de bord, tuiles des modules |
| `module/list.html.twig`, `module/form.html.twig` | Liste, formulaire |
| `module/tiles.html.twig`, `module/page.html.twig` | Tuiles d'un conteneur, page libre |
| `list/austral-admin-list.html.twig` | Lignes, cellules et boutons des listes |
| `security/*.html.twig` | Connexion |
| `email/*.html.twig` | Texte des [emails](connexion.md#les-emails), sans leur gabarit |

### Pour un seul module

L'événement `PAGE_RENDER` change le template ou ajoute des variables :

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
      $event->setTemplate('admin/recipe/form.html.twig')->addVars(['tips' => ['Relisez les quantités.']]);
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

`form_fieldsets` ajoute du contenu sous les champs, dans la colonne principale. `form_after` contient les fenêtres, hors du formulaire : gardez `parent()`.

`getPage()` vaut `dashboard`, `list`, `create`, `edit`, `variants`, `container`, `page`, `action`, `translation`, `account`, `login`, `login_link`, `login_link_check`, `password_forgot`, `password_reset` ou `two_factor`. Dans une fenêtre, `create_modal`, `edit_modal` ou `translation_modal`.

## Agir sur tous les modules

Les événements d'un module passent d'abord par sa classe Admin, puis par les écouteurs du projet. Vous pouvez donc compléter un module sans toucher à sa classe :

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

L'écouteur reçoit les événements de **tous** les modules : vérifiez toujours lequel. Leur liste est dans la [référence](reference.md#événements).

Pour remplacer toute la classe d'un module, donnez la vôtre en YAML avec [la clé du module](modules.md#modifier-un-module-dun-bundle).

## Livrer un module dans un bundle

> Cette partie s'adresse aux auteurs de bundles.

Déclarez les modules dans un fichier YAML, ajouté par l'extension du bundle :

```php
use Austral\AdminBundle\DependencyInjection\AdminModulesPrepender;
use Symfony\Component\DependencyInjection\ContainerBuilder;

public function prepend(ContainerBuilder $container): void
{
  AdminModulesPrepender::prepend($container, __DIR__.'/../Bridge/Admin/austral_admin.yaml');
}
```

Le fichier contient `austral_admin: modules: …`, comme dans un projet. Rien ne se passe si admin-bundle n'est pas activé, et le projet peut tout changer. Ne prenez pas l'attribut `#[AsAdminModule]` dans un bundle.

Sans autoconfiguration, ajoutez les tags `austral.admin` à la classe Admin et `austral.admin.module_variants` à un fournisseur de variantes.

### Ajouter des scripts à la construction

Un fichier `encore.mjs` à la racine du bundle est lu par celui d'admin-bundle :

```js
import path from "node:path";
import { fileURLToPath } from "node:url";

const directory = path.dirname(fileURLToPath(import.meta.url));

export default function (Encore, { options })
{
  return { admin: [path.resolve(directory, "assets/admin.js")] };
}
```

- Seuls les bundles de `vendor/austral/` sont cherchés.
- La fonction peut régler Encore, mais n'ajoute pas d'entrée. Pas de `await` au premier niveau du fichier.
- Le projet choisit les bundles avec `configureAustralAdmin(Encore, { bundles: ["notify-bundle"] })`, ou `false` pour aucun.

### Ajouter des variables à toutes les pages

Écoutez `austral.event.http.request`, l'événement de [http-bundle](../../http-bundle/fr/evenements.md), après admin-bundle :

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

Le site utilise le même événement : vérifiez toujours la classe `AdminHttpEvent`.
