# Build the styles and the scripts

[Contents](README.md)

The bundle provides the sources (`assets/`). Your project builds them with Webpack Encore, with its own files.

- **Back office**: `configureAustralAdmin()` of admin-bundle does everything, in the `austral-admin` entry. Go to [Build](#build).
- **Public site**: follow this page.

## 1. Install the packages

```bash
composer require symfony/webpack-encore-bundle
npm install --save-dev @symfony/webpack-encore@^7.2 webpack@^5.82 webpack-cli@^7.0 \
  @babel/core@^8.0 @babel/preset-env@^8.0 sass@^1.80 sass-loader@^17.0
npm install --save-dev @simonwep/pickr@1.8.2 autosize@^4.0.2 choices.js@~10.1.0 clipboard@^2.0.11 \
  codemirror@^5.65.0 cropperjs@^1.6.0 gsap@^3.14.2 intl-tel-input@^25.3.2 sortablejs@^1.15.7 \
  suneditor@^3.4.3 uuid@^13.0.0
```

> The eleven packages of the second command are **all** necessary, even if you only use a button. If one is missing, the build fails with "These dependencies were not found". Only `js-beautify` is optional.

The big packages (text editor, cropping, calendar…) are in separate files. The browser only loads them if the page needs them.

## 2. Configure Encore

```js
// webpack.config.mjs
import path from "node:path";
import Encore from "@symfony/webpack-encore";
import configureAustralDesign from "./vendor/austral/design-bundle/encore.mjs";

if (!Encore.isRuntimeEnvironmentConfigured())
{
  Encore.configureRuntimeEnvironment(process.env.NODE_ENV || "dev");
}

configureAustralDesign(Encore)
  .setOutputPath("public/build/")
  .setPublicPath("/build")
  .addEntry("app", "./assets/app.js")
  .enableSingleRuntimeChunk()
  .cleanupOutputBeforeBuild()
  .enableVersioning(Encore.isProduction());

const config = await Encore.getWebpackConfig();
// The packages imported by the bundle are in the node_modules of the project
config.resolve.modules = [path.resolve("node_modules"), "node_modules"];

export default config;
```

A `webpack.config.js` file would be read before `webpack.config.mjs`: only keep one.

`configureAustralDesign()` enables Sass and creates the alias `@austral/design`, which points to the sources of the bundle. Do not add `@austral/design` to your `package.json`.

| Option | Default | Role |
|--------|------------|------|
| `debug` | outside production | Messages of the design system in the console |
| `debugContext` | `false` | Adds the origin of each message |
| `themePath` | `assets/theme` | Folder of the [theme of the project](theme.md#change-the-colors) |
| `exports`, `exportPath`, `illustrations` | `false`, `assets/export`, none | Files read by [Storybook](composants.md#storybook) |

```js
configureAustralDesign(Encore, { debugContext: true })
```

## 3. Write the entry

```js
// assets/app.js
import "@austral/design/styles/app.scss";
import "./app.scss";
import { Config, Loader } from "@austral/design";

Config.disableModule("Storybook");

window.addEventListener("DOMContentLoaded", () => Loader.initialize());
```

Your styles come after those of the design system. Your settings (`Config`, `Hook`) come before `Loader.initialize()`.

## 4. Complete the `body` tag

| Attribute | Role |
|----------|------|
| `data-uri` | Address of the page. After a loading in AJAX, it is the one shown in the browser. Without it, it is the address of the response |
| `data-reload-trigger-enabled` | Enables loading in AJAX, and gives the parts of the page to replace, in JSON |

```twig
<body
  data-uri="{{ app.request.uri }}"
  data-reload-trigger-enabled="{{ {refresh: {default: ['#content']}, refreshElementsClass: []}|json_encode }}"
>
```

- `refresh.default` is a **list** of CSS selectors, present on every page. Their content is replaced. Default: `['body']`.
- `refreshElementsClass` lists the elements whose classes alone change. Default: `['#header-area']`.

An empty attribute or one equal to `{}` gives the default values.

To not load the pages in AJAX, do not write `data-reload-trigger-enabled`. The links, the forms and the "Previous" button are then those of the browser.

## Build

```bash
npx encore dev --watch    # during development
npx encore production     # before going live
```

- Run the build again after each `composer update` of the bundle: its sources may have changed.
- The folder `vendor/austral/design-bundle/assets/svg` must be writable: the build writes `svg.json` there, the list of the icons.
- "Deprecation Warning" messages of Sass appear. They come from the bundle and stop nothing.
- The Poppins font is in the bundle: no call to an external service.

## Add entries to the back office

The same file builds the back office and the site:

```js
configureAustralAdmin(Encore)
  .setOutputPath("public/build/")
  .setPublicPath("/build")
  .addEntry("app", "./assets/app.js")
  .enableSingleRuntimeChunk();
```

`configureAustralAdmin()` already calls `configureAustralDesign()` and accepts its options. Do not call it a second time.
