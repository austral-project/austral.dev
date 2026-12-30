# Reference

[Contents](README.md)

## Configuration

```yaml
# config/packages/austral_design.yaml
austral_design:
  picto:
    paths: []                              # SVG folders of the project, read before those of the bundle
    default: austral-picto/circle-help     # icon of a missing or unknown name
    sources: []                            # addresses of JSON files for the icon field
  email:                                   # see "Emails"
    default_layout: framed
    brand:
      name: Austral
      logo: bundles/australdesign/images/email/logo.png   # file of public/ or complete address
    layouts: {}                            # your layouts: template, label, description, image, enabled
```

The Flex recipe puts `%kernel.project_dir%/assets/svg` in `paths`.

## Default values of the components

Parameter `austral_design.component_default_value`. To change one, copy the **whole** parameter:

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

For the button, only `size` has an effect without writing anything in the template. The others are used when you write `theme="default"`, `color="default"` or `align="default"`. The button reads another entry if `keyname` gives its name: `keyname="button-navigation"`.

## Services, parameters and Twig

| Name | Type | Role |
|-----|------|------|
| `austral.design.picto_provider` | Tag | Icon provider, `PictoProviderInterface` |
| `austral_design.picto`, `austral_design.picto_sources` | Parameters | Settings calculated from the configuration |
| `austral_design.email_brand_provider` | Tag | Name and logo of the emails, `EmailBrandProviderInterface` |
| `austral_email_styles` | Twig filter | Writes the [styles of an email](emails.md#add-a-layout) on its elements |
| `austral_list_csrf_token()` | Twig function | CSRF token of the lists, `null` without the CSRF protection |
| `@AustralDesign` | Twig namespace | Templates of the bundle |

The bundle has neither a public service, nor a route, nor a command, nor a PHP event. `php bin/console debug:twig-component` lists the components. This command needs the folder `templates/components/` to exist.

## Templates to include

| Template | Variables |
|----------|-----------|
| `components/notification/notifications.html.twig` | `flashes` |
| `components/modal/confirm.html.twig` | `title`, `text`, `yes`, `no`, `token`, `reloadTrigger` (optional) |
| `list/austral-list.html.twig` | `list` |
| `filter/austral-filter.html.twig` | `filter`, `filter_show_title` (`true`) |

They all start with `@AustralDesign/`.

## JavaScript modules

For `Config.disableModule()`:

| Module | Role |
|--------|------|
| `Page` | Departure and arrival of a page. Necessary |
| `Components` | Creates the components. Necessary |
| `ReloadTrigger` | [Pages without reloading](javascript.md#pages-without-reloading) |
| `PageBack` | "Previous" button of the browser, with `ReloadTrigger` |
| `PageTransition` | Scrolling and animation hooks |
| `Notification` | Messages |
| `Keyboard` | Space on the buttons and the clickable elements (not on a link), Enter on a choice of a list, `data-keyboard-shortcut="CTRL+S"` |
| `LazyLoading` | `data-lazy-load`: images, videos, iframes, backgrounds |
| `Storybook` | To disable outside Storybook |

## JavaScript components

For `Config.disableComponent()`. The attribute is `data-<name>`.

| Use | Names |
|-------|------|
| Open, close | `modal`, `aside`, `toast`, `toggle`, `collapse`, `tabs` |
| Act | `confirm`, `clipboard`, `search`, `sortable`, `button-animate`, `multi-user` |
| Pages and lists | `pagination`, `list-switch`, `select-status`, `sticky-bandeau` |
| Form | `form-ajax`, `field-toggle`, `view-by-choices`, `refresh-value-by` |
| Fields | `select`, `switcher`, `choice-list`, `collection`, `datepicker`, `timepicker`, `colorpicker`, `phone`, `password-toggle`, `counter`, `address-autocomplete`, `upload-file`, `wysiwyg`, `picto-field`, `entity-modal` |

### Useful attributes

| Attribute | Role |
|----------|------|
| `data-modal-open="<id>"`, `data-modal-close` | Open, close a dialog |
| `data-modal-url` | With `data-modal-open`: loads the content at this address, in JSON `{"status": "success", "templateHtml": "..."}` |
| `data-modal-autofocus` | Element that receives the focus |
| `data-aside-container="#<id>"`, `data-toast-container="#<id>"`, `data-toggle-container="#<id>"` | Open a panel, a popover, a block |
| `data-tabs`, `data-tab-choice="<name>"`, `data-tab="<name>"` | Tabs: container, button, content |
| `data-confirm`, `data-confirm-text`, `-yes`, `-no`, `-color`, `-theme` | Confirmation |
| `data-confirm-url` | Button without a form: address sent by the confirmation dialog. Give `token` to its template |
| `data-clipboard-value`, `data-clipboard-message` | With `data-clipboard`: text to copy, message shown |
| `data-reload-trigger`, `data-reload-trigger-options`, `data-reload-trigger-ignore` | Loading in AJAX |
| `data-refresh-container="<name>"` | Element replaced in addition, if it exists in both pages |

## JavaScript events

Dispatched on `document`, unless stated otherwise. The data are in `event.detail`.

| Event | When |
|-----------|-------|
| `modules::load` | Modules ready |
| `page::init.first`, `page::init` | First page, next page |
| `page::load`, `page::unload` | Start and end of a loading |
| `component::initialize`, `component::initialize.finish` | Search for the components, end |
| `analytics::refresh` | Page changed in AJAX |
| `modal::<id>::open.finish`, `modal::<id>::close.finish` | Dialog opened, closed |
| `confirm::accepted` | Agreement given to a `data-confirm` button without an address; on this button |
| `component::sortable.end` | Item moved; on the destination list |
| `keyDown:<key>`, `keyUp:<key>` | Key, in lowercase: `keyDown:escape` |

To dispatch yourself:

| Event | Effect |
|-----------|-------|
| `components::load`, `reload-trigger::load` | Look for the new elements |
| `modal::<id>::open`, `modal::<id>::close` | Open, close a dialog |
| `component::action.open`, `component::action.close` | On a panel, a popover, a block |
| `notification::show` | Message: `{text, status, timeout}` |
| `lazy-loading::refresh` | Look for the images to load |

## Hooks

| Registry | Names |
|----------|------|
| `Hook` | `page.init.start`, `page.init.end`, `page.unload.start`, `page.unload.end` |
| | `reloadTrigger.click.before`, `.finish`, `.after`, `reloadTrigger.submit.before`, `.after`, `reloadTrigger.button.finish` |
| | `pageTransition.load`, `.start`, `.end` |
| | `pageBack.load`, `pageBack.back.start`, `pageBack.back.options`, `pageBack.back`, `pageBack.back.end` |
| | `notification.initialise` |
| `RequestHook` | `request.start`, `request.response`, `request.error` |
| `ResponseHook` | `response.start`, `response.refresh`, `response.finish` |
| `ComponentHook` | `component.<name>.create`, `component.<name>.delete` |

`false` cancels the action in `reloadTrigger.click.before`, `reloadTrigger.submit.before`, `request.start` and `request.response`. In `request.error`, `false` avoids the message of the bundle.

In `pageBack.back.options`, return an object that contains `reloadTriggerOptions`, or nothing.

## Imports

| Import | Content |
|--------|---------|
| `@austral/design` | `Loader`, `Config`, `DomEventManager`, `Request`, `Response`, hooks, `abstractComponent`, `abstractModule`, `abstractField`, `IconRegistry`, `Debug`, `utils` |
| `@austral/design/utils/notification` | `notify()` |
| `@austral/design/styles/app.scss` | All the styles |
| `@austral/design/styles/mixin/…`, `@austral/design/styles/config/config` | Mixins and screen sizes |

`IconRegistry.register("recipe/pan", "<svg …>")` makes an icon available in JavaScript.

## Texts to translate

Domain `austral`, in French and in English:

| Prefix | Texts |
|---------|--------|
| `actions.` | Show, close, back, new window |
| `confirm.` | Confirmation dialog |
| `notification.`, `navigation.`, `pager.`, `select_status.` | Messages, menu, pages, choice of a status |
| `list.` | Sub-items, moving |
| `form.` | Submit button, password, collections, numbers, icons, drop-down lists, files, editor |

To change a text, redefine its key in `translations/austral.en.yaml` of your project.

## Maintain the bundle

> Section for authors of bundles and themes.

`npm run icons`, in the bundle, writes again the icons used by the JavaScript (`assets/dom/pictos.js`) and by the text editor. To run after one of them has changed.
