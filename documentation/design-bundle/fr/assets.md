# Construire les styles et les scripts

[Sommaire](README.md)

Le bundle fournit les sources (`assets/`). Votre projet les construit avec Webpack Encore, avec ses propres fichiers.

- **Administration** : `configureAustralAdmin()` d'admin-bundle fait tout, dans l'entrée `austral-admin`. Passez à [Construire](#construire).
- **Site public** : suivez cette page.

## 1. Installer les paquets

```bash
composer require symfony/webpack-encore-bundle
npm install --save-dev @symfony/webpack-encore@^7.2 webpack@^5.82 webpack-cli@^7.0 \
  @babel/core@^8.0 @babel/preset-env@^8.0 sass@^1.80 sass-loader@^17.0
npm install --save-dev @simonwep/pickr@1.8.2 autosize@^4.0.2 choices.js@~10.1.0 clipboard@^2.0.11 \
  codemirror@^5.65.0 cropperjs@^1.6.0 gsap@^3.14.2 intl-tel-input@^25.3.2 sortablejs@^1.15.7 \
  suneditor@^3.4.3 uuid@^13.0.0
```

> Les onze paquets de la seconde commande sont **tous** nécessaires, même si vous n'utilisez qu'un bouton. S'il en manque un, la construction échoue avec « These dependencies were not found ». Seul `js-beautify` est facultatif.

Les gros paquets (éditeur de texte, recadrage, calendrier…) sont dans des fichiers séparés. Le navigateur ne les charge que si la page en a besoin.

## 2. Configurer Encore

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
// Les paquets importés par le bundle sont dans le node_modules du projet
config.resolve.modules = [path.resolve("node_modules"), "node_modules"];

export default config;
```

Un fichier `webpack.config.js` serait lu avant `webpack.config.mjs` : n'en gardez qu'un.

`configureAustralDesign()` active Sass et crée l'alias `@austral/design`, qui pointe vers les sources du bundle. N'ajoutez pas `@austral/design` à votre `package.json`.

| Option | Par défaut | Rôle |
|--------|------------|------|
| `debug` | hors production | Messages du design system dans la console |
| `debugContext` | `false` | Ajoute l'origine de chaque message |
| `themePath` | `assets/theme` | Dossier du [thème du projet](theme.md#changer-les-couleurs) |
| `exports`, `exportPath`, `illustrations` | `false`, `assets/export`, aucune | Fichiers lus par [Storybook](composants.md#storybook) |

```js
configureAustralDesign(Encore, { debugContext: true })
```

## 3. Écrire l'entrée

```js
// assets/app.js
import "@austral/design/styles/app.scss";
import "./app.scss";
import { Config, Loader } from "@austral/design";

Config.disableModule("Storybook");

window.addEventListener("DOMContentLoaded", () => Loader.initialize());
```

Vos styles viennent après ceux du design system. Vos réglages (`Config`, `Hook`) viennent avant `Loader.initialize()`.

## 4. Compléter la balise `body`

| Attribut | Rôle |
|----------|------|
| `data-uri` | Adresse de la page. Après un chargement en AJAX, c'est elle qui s'affiche dans le navigateur. Sans elle, c'est l'adresse de la réponse |
| `data-reload-trigger-enabled` | Active le chargement en AJAX, et donne les parties de la page à remplacer, en JSON |

```twig
<body
  data-uri="{{ app.request.uri }}"
  data-reload-trigger-enabled="{{ {refresh: {default: ['#content']}, refreshElementsClass: []}|json_encode }}"
>
```

- `refresh.default` est une **liste** de sélecteurs CSS, présents sur toutes les pages. Leur contenu est remplacé. Par défaut : `['body']`.
- `refreshElementsClass` liste les éléments dont seules les classes changent. Par défaut : `['#header-area']`.

Un attribut vide ou égal à `{}` donne les valeurs par défaut.

Pour ne pas charger les pages en AJAX, n'écrivez pas `data-reload-trigger-enabled`. Les liens, les formulaires et le bouton « Précédent » sont alors ceux du navigateur.

## Construire

```bash
npx encore dev --watch    # pendant le développement
npx encore production     # avant la mise en ligne
```

- Relancez la construction après chaque `composer update` du bundle : ses sources ont pu changer.
- Le dossier `vendor/austral/design-bundle/assets/svg` doit être accessible en écriture : la construction y écrit `svg.json`, la liste des pictos.
- Des avertissements « Deprecation Warning » de Sass s'affichent. Ils viennent du bundle et n'arrêtent rien.
- La police Poppins est dans le bundle : aucun appel à un service extérieur.

## Ajouter des entrées à l'administration

Le même fichier construit l'administration et le site :

```js
configureAustralAdmin(Encore)
  .setOutputPath("public/build/")
  .setPublicPath("/build")
  .addEntry("app", "./assets/app.js")
  .enableSingleRuntimeChunk();
```

`configureAustralAdmin()` appelle déjà `configureAustralDesign()` et accepte ses options. Ne l'appelez pas une seconde fois.
