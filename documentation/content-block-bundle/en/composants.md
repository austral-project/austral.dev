# Components

[Contents](README.md)

A component is created in "Content blocks", "Component editors".

## The record

| Setting | Role |
|---------|------|
| Name | Name shown to the editors |
| Keyname | Letters, digits, `_`, `-`. Left empty, it is created from the name |
| Description | What the component is for, in 500 characters at most. It helps the editors in the "Add a block" panel, and [the AI](blocs-et-ia.md) to choose the right one |
| Category | Group in the "Add a block" panel |
| Image, icon | Thumbnail of the panel. The icon needs graphic-items-bundle |
| Enabled | No: the component is no longer offered, and its blocks are no longer shown on the site |
| Container | The component is placed at the first level of an area |
| Keep the render in cache | See [The cache](templates.md#the-cache) |
| Templates | One per [channel](templates.md#the-channels) |
| Data provider | For a [dynamic block](donnees-et-liens.md#a-dynamic-block). Visible if there is one |
| Fields | What the editor fills in: [Fields](champs.md) |

A component without a template for a channel is neither offered nor shown on this channel.

### The categories

`container`, `text`, `media`, `layout` and `other` already exist. Add yours:

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    categories:
        slider: { label: Slideshows }
```

The `label` is a text or a key of the translation domain `austral`.

## The containers

An area only contains containers. All the other blocks go into a container, or into a slot.

The bundle provides a template to start with: `@AustralContentBlock/container/default.html.twig`.

In "Allowed content", you choose what the container accepts:

| Setting | Empty or by default |
|---------|--------------------|
| Accepts blocks | Yes. No for a banner that only has its own fields |
| Accepted categories, accepted components | All |
| Accepts the layout blocks | Yes |
| Accepts the libraries | Yes |

If you choose categories **and** components, a block passes as soon as it matches either of them.

## Columns: the layout blocks

A component becomes a layout block when one of its fields of type **group** has the option "Can receive blocks". Each group of this kind is a slot:

| Field | Type | Can receive blocks |
|-------|------|-------------------------|
| `left` | Group | Yes |
| `right` | Group | Yes |

```twig
{# templates/content-block/columns/columns.html.twig #}
<div class="columns {{ classes }}">
  <div>{{ slots.left }}</div>
  <div>{{ slots.right }}</div>
</div>
```

Each slot has its own settings: categories, blocks, libraries (yes by default), layout blocks (no by default).

- The key of a slot is unique in the component.
- A group placed in a list cannot be a slot.
- Two levels at most: `layout_max_depth: 3` allows three. A block that is too deep is not shown.

> Changing the key of a slot hides the blocks it contains: they stay linked to the old key.

## The variants

A variant shows more or fewer fields of the same component: `simple`, `full`…

1. Add the variants, with their key and their label. One of them is the default one.
2. Save.
3. In a field, write the keys of the "Variants showing the field", separated by commas. Empty: always shown.

In the template, a hidden field is `null`, even if it has kept an old value. The variant is in `block.variant`.

## The styles

A **style axis** is a presentation setting: alignment, color, spacing. In the record, tick the useful axes, their values and, if you want, a default value. The editor chooses in the settings of the block.

The bundle gives CSS classes. It is up to your style sheet to give them an effect:

| Choice | Classes in `classes` |
|-------|------------------------|
| Centered alignment | `align-center` |
| Centered, then on the left on a large screen | `align-center align-lg-left` |

Axes provided:

| Axis | Values | By screen width |
|-----|---------|---------------------|
| `appearance` | `solid`, `outline`, `link` | |
| `color` | `primary`, `secondary`, `tertiary` | |
| `size` | `xs`, `sm`, `md`, `lg`, `xl` | Yes |
| `align` | `left`, `center`, `right` | Yes |
| `spacing` | `none`, `xs`, `sm`, `md`, `lg`, `xl` | Yes |
| `width` | `content`, `full-content`, `full-screen` | Yes |
| `background` | `transparent`, `color`, `image` | |
| `ratio` | `square`, `landscape`, `widescreen`, `portrait`, `story` | Yes |
| `fit` | `cover`, `contain` | Yes |
| `orientation` | `horizontal`, `vertical` | Yes |
| `visibility` | `visible`, `hidden` | Yes |

### Add an axis, a value or a width

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    style_axes:
        theme: { responsive: false, values: [light, dark] }
        color: { values: [primary, secondary, accent] }   # replaces the values
        visibility: { enabled: false }                    # removes the axis
    breakpoints:
        md: { label: Tablet }
        lg: { label: Desktop }
        xl: { label: Very large screen }
```

```yaml
# translations/austral.en.yaml
content_block:
  style_axes:
    theme:
      label: Theme
      values:
        light: Light
        dark: Dark
```

`breakpoints` only gives names: the widths stay in your CSS. `lg` (Desktop) already exists.

> **Write the widths from the smallest to the largest, `lg` included.** The style of a width also applies to the next ones. If you do not write `lg`, it is placed after `xs`, `sm` and `md`, and before the other names.

## Where to place a component

The restrictions limit the places where a component is offered:

| Setting | Example |
|---------|---------|
| Condition | "Only there" or "Never there" |
| Owner object | `Recipe`, and if needed a precise recipe |
| Area | `sidebar` |
| Container | `section` |

- A single "Never there" restriction that matches is enough to refuse.
- If there are "Only there" restrictions, at least one must match.
- A translation class also answers to the name of its main entity.

The editor only shows the components allowed in each place, and the server checks again. The display of the site does not apply the restrictions: a block already placed remains visible.

## Delete a component or a field

A component used by blocks is not deleted: a message gives their number, and "Used by" in the record says where they are.

> Deleting a **field** deletes its values in all the blocks. The back office shows their number beforehand.

"Duplicate" copies a component with all its fields. The copy is disabled and receives a [free keyname](administration.md#duplicate): change its name and its template, then enable it.
