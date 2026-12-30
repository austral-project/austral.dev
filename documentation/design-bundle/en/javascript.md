# JavaScript

[Contents](README.md)

Everything starts from `Loader.initialize()`, called in your [entry](assets.md#3-write-the-entry). The components are then set up with HTML attributes.

## Dialogs and panels

### A dialog

```twig
<twig:Austral:Button htmlTag="button" entitled="See the allergens" data-modal-open="allergens"/>

<twig:Austral:Modal modalId="allergens" aria-label="Allergens" hasLoader="{{ false }}">
  <twig:block name="content"><p>Gluten, eggs, milk.</p></twig:block>
</twig:Austral:Modal>
```

`data-modal-close` on a button of the dialog closes it. So do Escape and a click outside. `theme` chooses its place: `center`, `left`, `right` or `full`.

For a required step, `dismissible="{{ false }}"` removes the cross: Escape and the click outside no longer close the dialog, only a `data-modal-close` button does.

### A panel, a popover, a collapsible block

| Element | The button | The opened element |
|---------|-----------|------------------|
| Panel | `data-aside-container="#filters"` | `<twig:Austral:Aside id="filters" title="Filters">` |
| Popover | `data-toast-container="#help"` | `<div id="help" class="toast-container" data-toast="" data-toast-position="bottom-center">` |
| Block | `data-toggle-container="#notes"` | `<div id="notes" class="toggle-element" data-toggle="">` |

The JavaScript handles the keyboard, the focus and the `aria-*` attributes.

## Ask for a confirmation

```twig
<form method="post" action="{{ path('app_recipe_delete', {id: recipe.id}) }}"
  data-confirm="Delete this recipe?"
  data-confirm-yes="Supprimer"
  data-confirm-no="Annuler"
  data-confirm-color="tertiary"
  data-reload-trigger=""
>
  <input type="hidden" name="_token" value="{{ csrf_token('delete_recipe') }}">
  <twig:Austral:Button htmlTag="button" type="submit" entitled="Supprimer" color="tertiary"/>
</form>
```

The layout contains `@AustralDesign/components/modal/confirm.html.twig` once. Otherwise, the question of the browser is shown.

> Without JavaScript, the form is sent without a question. The controller therefore always checks the POST method, the token and the rights.

`data-confirm-text` adds a text below the question.

## Show a message

```twig
{{ include('@AustralDesign/components/notification/notifications.html.twig', {flashes: app.flashes}) }}
```

Accepted types: `success`, `info`, `warning`, `error` (and `notice`, `danger`). An error message stays until it is closed; the others leave after 5 or 8 seconds. The messages must already be translated.

```js
import { notify } from "@austral/design/utils/notification";

notify({ text: "Recipe saved", status: "success" });
```

## Pages without reloading

The `ReloadTrigger` module loads a page in AJAX, then replaces a part of the page shown. It takes care of the address, the title and the "Previous" button.

It handles each element that has `data-reload-trigger`:

- the internal links of `Austral:Button` and `Austral:Tiles`;
- the forms shown with the [form theme](formulaires-et-listes.md#forms);
- the lists: rows, switches and choices.

The server answers with a **complete page**, as usual. Nothing to change in your controllers, redirections included. Only the parts given in [`data-reload-trigger-enabled`](assets.md#4-complete-the-body-tag) are replaced. Without this attribute on `body`, the module does nothing: the links and the forms are those of the browser.

### On your elements

```twig
<a href="{{ path('app_recipe_list') }}" data-reload-trigger="">Recipes</a>

<tr data-reload-trigger="" data-reload-trigger-options="{{ {pathUrl: path('app_recipe_show', {id: recipe.id})}|json_encode }}">
  <td>{{ recipe.title }}</td>
  <td><span data-reload-trigger-ignore="">⋮</span></td>
</tr>
```

In the row, a click on a link, a button or a field stays with this element. `data-reload-trigger-ignore` protects another element.

| Option | Default | Role |
|--------|------------|------|
| `pathUrl` | `href` or `action` | Address loaded |
| `refreshElements` | those of `body` | Other parts to replace, as a list |
| `pushHistory`, `replaceState` | `true` | Change the address and the history |
| `autoScroll` | `true` | Go back to the top |
| `scrollToElement`, `scrollTopOffset` | none, `0` | Go to an element |
| `dispatch` | none | Event to dispatch at the end |

To refuse it on a link, use `isInternal="{{ false }}"`. For a form of form-bundle: `$mapper->setAttr(['data-reload-trigger' => false])`.

### In case of an error

Without a network, or if the server answers with a 5xx error, the page and what was typed stay in place. A message tells the user, who can send the form again.

The texts come from the [template of the messages](#show-a-message), in French and in English: `notification.network_error` and `notification.server_error`, `austral` domain. Without this template in the page, they are shown in English.

A 422 error keeps its behavior: the page is shown again with the errors of the form.

To handle these errors yourself, return `false`: the message of the bundle is not shown.

```js
import { RequestHook } from "@austral/design";

RequestHook.register("request.error", () => false);
RequestHook.register("request.response", ({ fetchResponse }) => fetchResponse.status >= 500 ? false : undefined);
```

## Create a component

A component is a class linked to the elements that have its attribute. This one changes the number of people:

```twig
<div data-servings="">
  <button type="button" value="-1" aria-label="One person less">−</button>
  <span data-servings-value="" aria-live="polite">4</span>
  <button type="button" value="1" aria-label="One person more">+</button>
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

`component::initialize` is dispatched at the start and after each page loaded in AJAX: the component has nothing else to plan for.

| Method | Role |
|---------|------|
| `create(element)` | Prepare, at the creation |
| `addEventListener()` | Listen to the events |
| `refreshComponent()` | Called at each new search, if the element is still there |
| `addExternalListener(type, function, target)` | Listen to `window` or `document`. The listening stops with the component |
| `destroy()` | Tidy up, when the element has left the page. Call `super.destroy()` |

> An error in `create()` or `addEventListener()` does not stop the page and only appears if `debug` is active. Develop with `encore dev`.

After you have added HTML yourself, ask for a new search:

```js
DomEventManager.dispatch("components::load");
DomEventManager.dispatch("reload-trigger::load");
```

## Disable

```js
Config.disableModule("LazyLoading");
Config.disableComponent("button-animate");
```

The names are in the [reference](reference.md#javascript-modules). Call these methods before `Loader.initialize()`.

## React, change, cancel

| Need | Tool |
|--------|-------|
| React | An event: `DomEventManager.addListener("page::init", …)` |
| Change or cancel | A hook: `Hook.register("…", …)` |

```js
import { ComponentHook, DomEventManager, Hook } from "@austral/design";

// Send a page view after each loading
DomEventManager.addListener("analytics::refresh", () => {
  window.dataLayer?.push({ event: "page_view", page: window.location.pathname });
});

// Cancel a click
Hook.register("reloadTrigger.click.before", ({ reloadTriggerElement }) => {
  if (reloadTriggerElement.element.classList.contains("is-locked"))
  {
    return false;
  }
});

// Act on a dialog that has just been created
ComponentHook.register("component.modal.create", ({ module }) => {
  module.element.classList.add("recipe-modal");
});
```

A hook receives an object. It can return another one, which completes the first, or `false` to stop. The list is in the [reference](reference.md#hooks).

### Animate the change of page

```js
Hook.register("pageTransition.start", async () => {
  await document.querySelector("#content").animate({ opacity: [1, 0] }, { duration: 200, fill: "forwards" }).finished;
});
Hook.register("pageTransition.end", () => {
  document.querySelector("#content").animate({ opacity: [0, 1] }, { duration: 200, fill: "forwards" });
});
```

Use these hooks: a module of your own named `PageTransition` would be replaced by the one of the bundle.
