# Référence

[Sommaire](README.md)

## Configuration

```yaml
# config/packages/austral_design.yaml
austral_design:
  picto:
    paths: []                              # dossiers de SVG du projet, lus avant ceux du bundle
    default: austral-picto/circle-help     # picto d'un nom absent ou inconnu
    sources: []                            # adresses de fichiers JSON pour le champ picto
  email:                                   # voir « Les emails »
    default_layout: framed
    brand:
      name: Austral
      logo: bundles/australdesign/images/email/logo.png   # fichier de public/ ou adresse complète
    layouts: {}                            # vos gabarits : template, label, description, image, enabled
```

La recette Flex met `%kernel.project_dir%/assets/svg` dans `paths`.

## Valeurs par défaut des composants

Paramètre `austral_design.component_default_value`. Pour en changer une, recopiez **tout** le paramètre :

```yaml
# config/services.yaml
parameters:
  austral_design.component_default_value:
    image:             { size: height_auto, option: cover }
    button:
      size: md
      theme: solid
      color: primary
      align: centered
      options:
        colors: [default, primary, secondary, tertiary]
        themes: [solid, outline, soft, ghost, link]
    button-navigation: { size: sm, theme: ghost, color: primary, align: centered }
    spacer:            { size: md }
    text:              { size: md }
```

Pour le bouton, seule `size` a un effet sans rien écrire dans le template. Les autres servent quand vous écrivez `theme="default"`, `color="default"` ou `align="default"`. Le bouton lit une autre entrée si `keyname` en donne le nom : `keyname="button-navigation"`.

## Services, paramètres et Twig

| Nom | Type | Rôle |
|-----|------|------|
| `austral.design.picto_provider` | Tag | Fournisseur de pictos, `PictoProviderInterface` |
| `austral_design.picto`, `austral_design.picto_sources` | Paramètres | Réglages calculés à partir de la configuration |
| `austral_design.email_brand_provider` | Tag | Nom et logo des emails, `EmailBrandProviderInterface` |
| `austral_email_styles` | Filtre Twig | Écrit les [styles d'un email](emails.md#ajouter-un-gabarit) sur ses éléments |
| `austral_list_csrf_token()` | Fonction Twig | Jeton CSRF des listes, `null` sans protection CSRF |
| `@AustralDesign` | Espace de noms Twig | Templates du bundle |

Le bundle n'a ni service public, ni route, ni commande, ni événement PHP. `php bin/console debug:twig-component` liste les composants. Cette commande demande que le dossier `templates/components/` existe.

## Templates à inclure

| Template | Variables |
|----------|-----------|
| `components/notification/notifications.html.twig` | `flashes` |
| `components/modal/confirm.html.twig` | `title`, `text`, `yes`, `no`, `token`, `reloadTrigger` (facultatives) |
| `list/austral-list.html.twig` | `list` |
| `filter/austral-filter.html.twig` | `filter`, `filter_show_title` (`true`) |

Ils commencent tous par `@AustralDesign/`.

## Modules JavaScript

Pour `Config.disableModule()` :

| Module | Rôle |
|--------|------|
| `Page` | Départ et arrivée d'une page. Nécessaire |
| `Components` | Crée les composants. Nécessaire |
| `ReloadTrigger` | [Pages sans rechargement](javascript.md#les-pages-sans-rechargement) |
| `PageBack` | Bouton « Précédent » du navigateur, avec `ReloadTrigger` |
| `PageTransition` | Défilement et hooks d'animation |
| `Notification` | Messages |
| `Keyboard` | Espace sur les boutons et les éléments cliquables (pas sur un lien), Entrée sur un choix de liste, `data-keyboard-shortcut="CTRL+S"` |
| `LazyLoading` | `data-lazy-load` : images, vidéos, iframes, fonds |
| `Storybook` | À désactiver hors de Storybook |

## Composants JavaScript

Pour `Config.disableComponent()`. L'attribut est `data-<nom>`.

| Usage | Noms |
|-------|------|
| Ouvrir, fermer | `modal`, `aside`, `toast`, `toggle`, `collapse`, `tabs` |
| Agir | `confirm`, `clipboard`, `search`, `sortable`, `button-animate`, `multi-user` |
| Pages et listes | `pagination`, `list-switch`, `select-status`, `sticky-bandeau` |
| Formulaire | `form-ajax`, `field-toggle`, `view-by-choices`, `refresh-value-by` |
| Champs | `select`, `switcher`, `choice-list`, `collection`, `datepicker`, `timepicker`, `colorpicker`, `phone`, `password-toggle`, `counter`, `address-autocomplete`, `upload-file`, `wysiwyg`, `picto-field`, `entity-modal` |

### Attributs utiles

| Attribut | Rôle |
|----------|------|
| `data-modal-open="<id>"`, `data-modal-close` | Ouvrir, fermer une fenêtre |
| `data-modal-url` | Avec `data-modal-open` : charge le contenu à cette adresse, en JSON `{"status": "success", "templateHtml": "..."}` |
| `data-modal-autofocus` | Élément qui reçoit le focus |
| `data-aside-container="#<id>"`, `data-toast-container="#<id>"`, `data-toggle-container="#<id>"` | Ouvrir un panneau, une bulle, un bloc |
| `data-tabs`, `data-tab-choice="<nom>"`, `data-tab="<nom>"` | Onglets : conteneur, bouton, contenu |
| `data-confirm`, `data-confirm-text`, `-yes`, `-no`, `-color`, `-theme` | Confirmation |
| `data-confirm-url` | Bouton sans formulaire : adresse envoyée par la fenêtre de confirmation. Donnez `token` à son template |
| `data-clipboard-value`, `data-clipboard-message` | Avec `data-clipboard` : texte à copier, message affiché |
| `data-reload-trigger`, `data-reload-trigger-options`, `data-reload-trigger-ignore` | Chargement en AJAX |
| `data-refresh-container="<nom>"` | Élément remplacé en plus, s'il existe dans les deux pages |

## Événements JavaScript

Envoyés sur `document`, sauf indication. Les données sont dans `event.detail`.

| Événement | Quand |
|-----------|-------|
| `modules::load` | Modules prêts |
| `page::init.first`, `page::init` | Première page, page suivante |
| `page::load`, `page::unload` | Début et fin d'un chargement |
| `component::initialize`, `component::initialize.finish` | Recherche des composants, fin |
| `analytics::refresh` | Page changée en AJAX |
| `modal::<id>::open.finish`, `modal::<id>::close.finish` | Fenêtre ouverte, fermée |
| `confirm::accepted` | Accord donné à un bouton `data-confirm` sans adresse ; sur ce bouton |
| `component::sortable.end` | Élément déplacé ; sur la liste d'arrivée |
| `keyDown:<touche>`, `keyUp:<touche>` | Touche, en minuscules : `keyDown:escape` |

À envoyer vous-même :

| Événement | Effet |
|-----------|-------|
| `components::load`, `reload-trigger::load` | Chercher les nouveaux éléments |
| `modal::<id>::open`, `modal::<id>::close` | Ouvrir, fermer une fenêtre |
| `component::action.open`, `component::action.close` | Sur un panneau, une bulle, un bloc |
| `notification::show` | Message : `{text, status, timeout}` |
| `lazy-loading::refresh` | Chercher les images à charger |

## Hooks

| Registre | Noms |
|----------|------|
| `Hook` | `page.init.start`, `page.init.end`, `page.unload.start`, `page.unload.end` |
| | `reloadTrigger.click.before`, `.finish`, `.after`, `reloadTrigger.submit.before`, `.after`, `reloadTrigger.button.finish` |
| | `pageTransition.load`, `.start`, `.end` |
| | `pageBack.load`, `pageBack.back.start`, `pageBack.back.options`, `pageBack.back`, `pageBack.back.end` |
| | `notification.initialise` |
| `RequestHook` | `request.start`, `request.response`, `request.error` |
| `ResponseHook` | `response.start`, `response.refresh`, `response.finish` |
| `ComponentHook` | `component.<nom>.create`, `component.<nom>.delete` |

`false` annule l'action dans `reloadTrigger.click.before`, `reloadTrigger.submit.before`, `request.start` et `request.response`. Dans `request.error`, `false` évite le message du bundle.

Dans `pageBack.back.options`, retournez un objet qui contient `reloadTriggerOptions`, ou rien.

## Imports

| Import | Contenu |
|--------|---------|
| `@austral/design` | `Loader`, `Config`, `DomEventManager`, `Request`, `Response`, hooks, `abstractComponent`, `abstractModule`, `abstractField`, `IconRegistry`, `Debug`, `utils` |
| `@austral/design/utils/notification` | `notify()` |
| `@austral/design/styles/app.scss` | Tous les styles |
| `@austral/design/styles/mixin/…`, `@austral/design/styles/config/config` | Mixins et tailles d'écran |

`IconRegistry.register("recipe/pan", "<svg …>")` rend un picto disponible en JavaScript.

## Textes à traduire

Domaine `austral`, en français et en anglais :

| Préfixe | Textes |
|---------|--------|
| `actions.` | Afficher, fermer, retour, nouvelle fenêtre |
| `confirm.` | Fenêtre de confirmation |
| `notification.`, `navigation.`, `pager.`, `select_status.` | Messages, menu, pages, choix d'un état |
| `list.` | Sous-éléments, déplacement |
| `form.` | Bouton d'envoi, mot de passe, collections, nombres, pictos, listes déroulantes, fichiers, éditeur |

Pour changer un texte, redéfinissez sa clé dans `translations/austral.fr.yaml` de votre projet.

## Maintenir le bundle

> Section destinée aux auteurs de bundles et de thèmes.

`npm run icons`, dans le bundle, réécrit les pictos utilisés par le JavaScript (`assets/dom/pictos.js`) et par l'éditeur de texte. À lancer après avoir changé l'un d'eux.
