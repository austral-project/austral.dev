# JavaScript

[Sommaire](README.md)

Tout part de `Loader.initialize()`, appelé dans votre [entrée](assets.md#3-écrire-lentrée). Les composants se règlent ensuite avec des attributs HTML.

## Fenêtres et panneaux

### Une fenêtre

```twig
<twig:Austral:Button htmlTag="button" entitled="Voir les allergènes" data-modal-open="allergens"/>

<twig:Austral:Modal modalId="allergens" aria-label="Allergènes" hasLoader="{{ false }}">
  <twig:block name="content"><p>Gluten, œufs, lait.</p></twig:block>
</twig:Austral:Modal>
```

`data-modal-close` sur un bouton de la fenêtre la ferme. Échap et un clic en dehors aussi. `theme` choisit sa place : `center`, `left`, `right` ou `full`.

Pour une étape obligatoire, `dismissible="{{ false }}"` retire la croix : Échap et le clic en dehors ne ferment plus la fenêtre, seul un bouton `data-modal-close` le fait.

### Un panneau, une bulle, un bloc repliable

| Élément | Le bouton | L'élément ouvert |
|---------|-----------|------------------|
| Panneau | `data-aside-container="#filters"` | `<twig:Austral:Aside id="filters" title="Filtres">` |
| Bulle | `data-toast-container="#help"` | `<div id="help" class="toast-container" data-toast="" data-toast-position="bottom-center">` |
| Bloc | `data-toggle-container="#notes"` | `<div id="notes" class="toggle-element" data-toggle="">` |

Le JavaScript gère le clavier, le focus et les attributs `aria-*`.

## Demander une confirmation

```twig
<form method="post" action="{{ path('app_recipe_delete', {id: recipe.id}) }}"
  data-confirm="Supprimer cette recette ?"
  data-confirm-yes="Supprimer"
  data-confirm-no="Annuler"
  data-confirm-color="tertiary"
  data-reload-trigger=""
>
  <input type="hidden" name="_token" value="{{ csrf_token('delete_recipe') }}">
  <twig:Austral:Button htmlTag="button" type="submit" entitled="Supprimer" color="tertiary"/>
</form>
```

Le gabarit contient une fois `@AustralDesign/components/modal/confirm.html.twig`. Sinon, c'est la question du navigateur qui s'affiche.

> Sans JavaScript, le formulaire part sans question. Le contrôleur vérifie donc toujours la méthode POST, le jeton et les droits.

`data-confirm-text` ajoute un texte sous la question.

## Afficher un message

```twig
{{ include('@AustralDesign/components/notification/notifications.html.twig', {flashes: app.flashes}) }}
```

Types acceptés : `success`, `info`, `warning`, `error` (et `notice`, `danger`). Un message d'erreur reste jusqu'à sa fermeture ; les autres partent après 5 ou 8 secondes. Les messages doivent être déjà traduits.

```js
import { notify } from "@austral/design/utils/notification";

notify({ text: "Recette enregistrée", status: "success" });
```

## Les pages sans rechargement

Le module `ReloadTrigger` charge une page en AJAX, puis remplace une partie de la page affichée. Il s'occupe de l'adresse, du titre et du bouton « Précédent ».

Il traite chaque élément qui porte `data-reload-trigger` :

- les liens internes d'`Austral:Button` et d'`Austral:Tiles` ;
- les formulaires affichés avec le [thème de formulaire](formulaires-et-listes.md#les-formulaires) ;
- les listes : lignes, interrupteurs et choix.

Le serveur répond une **page complète**, comme d'habitude. Rien à changer dans vos contrôleurs, redirections comprises. Seules les parties données dans [`data-reload-trigger-enabled`](assets.md#4-compléter-la-balise-body) sont remplacées. Sans cet attribut sur `body`, le module ne fait rien : les liens et les formulaires sont ceux du navigateur.

### Sur vos éléments

```twig
<a href="{{ path('app_recipe_list') }}" data-reload-trigger="">Recettes</a>

<tr data-reload-trigger="" data-reload-trigger-options="{{ {pathUrl: path('app_recipe_show', {id: recipe.id})}|json_encode }}">
  <td>{{ recipe.title }}</td>
  <td><span data-reload-trigger-ignore="">⋮</span></td>
</tr>
```

Dans la ligne, un clic sur un lien, un bouton ou un champ reste à cet élément. `data-reload-trigger-ignore` protège un autre élément.

| Option | Par défaut | Rôle |
|--------|------------|------|
| `pathUrl` | `href` ou `action` | Adresse chargée |
| `refreshElements` | ceux de `body` | Autres parties à remplacer, en liste |
| `pushHistory`, `replaceState` | `true` | Changer l'adresse et l'historique |
| `autoScroll` | `true` | Remonter en haut |
| `scrollToElement`, `scrollTopOffset` | aucun, `0` | Aller à un élément |
| `dispatch` | aucun | Événement à envoyer à la fin |

Pour le refuser sur un lien, utilisez `isInternal="{{ false }}"`. Pour un formulaire de form-bundle : `$mapper->setAttr(['data-reload-trigger' => false])`.

### En cas d'erreur

Sans réseau, ou si le serveur répond une erreur 5xx, la page et la saisie restent en place. Un message prévient l'utilisateur, qui peut renvoyer le formulaire.

Les textes viennent du [template des messages](#afficher-un-message), en français et en anglais : `notification.network_error` et `notification.server_error`, domaine `austral`. Sans ce template dans la page, ils s'affichent en anglais.

Une erreur 422 garde son fonctionnement : la page est réaffichée avec les erreurs du formulaire.

Pour traiter ces erreurs vous-même, retournez `false` : le message du bundle ne s'affiche pas.

```js
import { RequestHook } from "@austral/design";

RequestHook.register("request.error", () => false);
RequestHook.register("request.response", ({ fetchResponse }) => fetchResponse.status >= 500 ? false : undefined);
```

## Créer un composant

Un composant est une classe liée aux éléments qui portent son attribut. Celui-ci change le nombre de personnes :

```twig
<div data-servings="">
  <button type="button" value="-1" aria-label="Une personne de moins">−</button>
  <span data-servings-value="" aria-live="polite">4</span>
  <button type="button" value="1" aria-label="Une personne de plus">+</button>
</div>
```

```js
// assets/components/servings.js
import { abstractComponent, DomEventManager } from "@austral/design";

export default class Servings extends abstractComponent
{
  static initComponent()
  {
    super.initComponent("servings");
  }

  create(element)
  {
    this.output = element.querySelector("[data-servings-value]");
  }

  addEventListener()
  {
    this.element.querySelectorAll("button").forEach((button) => {
      DomEventManager.addListener("click", () => {
        this.output.textContent = Math.max(1, Number(this.output.textContent) + Number(button.value));
      }, button);
    });
  }
}

DomEventManager.addListener("component::initialize", () => Servings.initComponent());
```

```js
// assets/app.js, avant Loader.initialize()
import "./components/servings.js";
```

`component::initialize` est envoyé au départ et après chaque page chargée en AJAX : le composant n'a rien d'autre à prévoir.

| Méthode | Rôle |
|---------|------|
| `create(element)` | Préparer, à la création |
| `addEventListener()` | Écouter les événements |
| `refreshComponent()` | Appelée à chaque nouvelle recherche, si l'élément est toujours là |
| `addExternalListener(type, fonction, cible)` | Écouter `window` ou `document`. L'écoute s'arrête avec le composant |
| `destroy()` | Ranger, quand l'élément a quitté la page. Appelez `super.destroy()` |

> Une erreur dans `create()` ou `addEventListener()` n'arrête pas la page et n'apparaît que si `debug` est actif. Développez avec `encore dev`.

Après avoir ajouté du HTML vous-même, demandez une nouvelle recherche :

```js
DomEventManager.dispatch("components::load");
DomEventManager.dispatch("reload-trigger::load");
```

## Désactiver

```js
Config.disableModule("LazyLoading");
Config.disableComponent("button-animate");
```

Les noms sont dans la [référence](reference.md#modules-javascript). Appelez ces méthodes avant `Loader.initialize()`.

## Réagir, modifier, annuler

| Besoin | Outil |
|--------|-------|
| Réagir | Un événement : `DomEventManager.addListener("page::init", …)` |
| Modifier ou annuler | Un hook : `Hook.register("…", …)` |

```js
import { ComponentHook, DomEventManager, Hook } from "@austral/design";

// Envoyer une page vue après chaque chargement
DomEventManager.addListener("analytics::refresh", () => {
  window.dataLayer?.push({ event: "page_view", page: window.location.pathname });
});

// Annuler un clic
Hook.register("reloadTrigger.click.before", ({ reloadTriggerElement }) => {
  if (reloadTriggerElement.element.classList.contains("is-locked"))
  {
    return false;
  }
});

// Agir sur une fenêtre qui vient d'être créée
ComponentHook.register("component.modal.create", ({ module }) => {
  module.element.classList.add("recipe-modal");
});
```

Un hook reçoit un objet. Il peut en retourner un autre, qui complète le premier, ou `false` pour arrêter. La liste est dans la [référence](reference.md#hooks).

### Animer le changement de page

```js
Hook.register("pageTransition.start", async () => {
  await document.querySelector("#content").animate({ opacity: [1, 0] }, { duration: 200, fill: "forwards" }).finished;
});
Hook.register("pageTransition.end", () => {
  document.querySelector("#content").animate({ opacity: [0, 1] }, { duration: 200, fill: "forwards" });
});
```

Passez par ces hooks : un module à vous nommé `PageTransition` serait remplacé par celui du bundle.
