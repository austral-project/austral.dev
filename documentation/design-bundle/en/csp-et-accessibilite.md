# CSP and accessibility

[Contents](README.md)

## Content Security Policy

The bundle writes no script in the page and calls no external service. `script-src 'self'` and `font-src 'self'` are enough.

However, some elements write a `style` attribute, which a strict CSP blocks:

| Element | What is then missing |
|---------|---------------------|
| `Austral:Picture` | The proportions reserved for the image |
| `Austral:Avatar` with `backgroundColor` | The background color |
| Colors of a `SwitchColumn`, a `SwitchField` or a `ChoiceField` | These colors |
| Text editor (`WysiwygField`) | A part of its display |

The page remains usable. To allow them without opening the scripts nor the `<style>` tags, with http-bundle:

```yaml
# config/packages/austral_http.yaml
austral_http:
    content_security_policy:
        default:
            directives:
                style-src-attr: ["'unsafe-inline'"]
```

A nonce does not work for a `style` attribute. In your templates, prefer a class. The complete configuration is in the documentation of [http-bundle](../../http-bundle/en/securite.md).

> After a loading in AJAX, the browser keeps the CSP and the nonce of the **first** page.

## Escape the texts

The components escape the texts, except a few properties that accept HTML:

| Component | Property |
|-----------|-----------|
| `Austral:Title` | `value`, `text` |
| `Austral:Text` | `value` |
| `Austral:Form:Row` | `beforeValue`, `afterValue` |
| `Austral:Picto` | `value` |

> The automatic escaping of Twig does not protect these properties. A title typed by a visitor can contain a script.

```twig
{# Dangereux #}
<twig:Austral:Title value="{{ recipe.title }}"/>

{# Safe #}
<twig:Austral:Title value="{{ recipe.title|e }}"/>

{# HTML wanted: cleaned first #}
<twig:Austral:Text value="{{ recipe.content|sanitize_html }}"/>
```

`sanitize_html` comes from `symfony/html-sanitizer`.

`Austral:Headband`, `Austral:Card`, `Austral:Button`, `Austral:Tag`, `Austral:Status`, `Austral:Details` and `Austral:Tiles` escape their texts: do not add `|e`.

`Austral:Form:Label` also escapes its text, like the choices of `ChoiceList` and `Switcher`. A text that already went through `|e` is not escaped twice.

## Accessibility

### What the bundle does

- Dialogs and panels: the focus goes in, then comes back to the button. In a dialog, Tab does not leave it. Escape closes it.
- Tabs, menus and popovers: keyboard and `aria-*` attributes.
- Messages: announced by screen readers. An error does not disappear by itself.
- Fields: errors and help linked to the field.
- Buttons without visible text: the text of `entitled` is still read. The icons are not read.
- The size of the text follows the setting of the browser.

### What is up to you

**Name the buttons without text.** Always give `entitled`, even with `hideEntitled`: it is the name read by screen readers.

```twig
<twig:Austral:Button entitled="Modifier" hideEntitled="{{ true }}" href="{{ url }}">
  <twig:block name="picto"><twig:Austral:Picto name="austral-picto/edit"/></twig:block>
</twig:Austral:Button>
```

**Name an icon that has a meaning on its own.** `Austral:Picto` is decorative: it has `aria-hidden="true"`. For it to be read, give it a name:

```twig
<twig:Austral:Picto name="austral-picto/lock" role="img" aria-label="Protected recipe"/>
```

**Name the dialogs.** Give `aria-label` or `aria-labelledby` to `Austral:Modal`.

**Write real titles.** `Austral:Title` is a `span` by default. Specify `htmlTag="h2"`. `Austral:Headband` already writes the `h1`.

**Describe the images.** `alt` for `Austral:Picture`, empty (`alt=""`) if the image is only decorative.

**Choose between link and button.** With `href`, `Austral:Button` is announced as a link, and Enter opens it. For an action, write `htmlTag="button"`: Enter and Space activate it.

> Without `href`, an `a` or a `span` receives `role="button"`, unless it is the current item. To target every button in CSS or in JavaScript, use the `.button` class, not `[role="button"]`.
