# Fields

[Contents](README.md)

A field has a **key**, a **label** and a **type**. Its value is in `values.<key>` of the template.

```twig
{{ values.title.text }}
{{ values['sub-title'] }}   {# key with a hyphen #}
```

An empty field is `null`, unless stated otherwise. All the keys always exist.

## Text

| Type | Value | Options |
|------|--------|---------|
| `title` | `text`, `tag` | `tags`: tags to choose from, the first one by default |
| `text` | Text | |
| `textarea` | Text on several lines | |
| `wysiwyg` | Rich text | |

```twig
<{{ values.title.tag }}>{{ values.title.text }}</{{ values.title.tag }}>
{{ values.notes|nl2br }}
{{ values.text|austral_content_block_wysiwyg }}
```

Without a ticked tag, `title` offers `h2` to `h6`, `p` and `span`. `title_tags` chooses the tags offered in the back office.

> Never use `|raw` on a value. Only the rich text contains HTML: its filter cleans it and replaces its internal links.

## Links and contact

| Type | Value |
|------|--------|
| `button` | A link to choose: internal, external, file, phone or email |
| `url` | An external link |
| `email` | A `mailto:` link, `null` if the address is incorrect |
| `phone` | A `tel:` link with the international number |
| `address` | `street`, `complement`, `postcode`, `city`, `country`, `latitude`, `longitude`, `lines` |

The first four give the same object:

| Property | Content |
|-----------|---------|
| `href` | Address, with the anchor |
| `label` | Text typed in. For an internal link without a text in a navigation, the name of the object |
| `target`, `rel` | `_blank` and `noopener noreferrer`, or `null` |
| `title`, `anchor`, `picto` | Settings of the button |
| `type` | `internal`, `external`, `file`, `phone`, `email` |
| `isCurrent` | Current page, in a [navigation](bibliotheques-et-navigations.md#the-link-of-the-current-page) |

```twig
{% if values.link and values.link.href %}
  <a href="{{ values.link.href }}"{% if values.link.target %} target="{{ values.link.target }}" rel="{{ values.link.rel }}"{% endif %}>{{ values.link.label }}</a>
{% endif %}
```

`www.example.com` becomes `https://www.example.com`. A `javascript:` or `data:` address is refused.

```twig
<address>{{ values.address.lines|join(', ') }}</address>
```

## Images, files and videos

| Type | Value | Options |
|------|--------|---------|
| `image` | `url`, `alt`, `name`, `extension`, `isSvg` | |
| `file` | `url`, `name`, `extension` | |
| `video` | `provider`, `url`, `embedUrl`, `thumbnail`, `title`, `ratio`, `isEmbedded` | `ratio` |
| `embed` | `url`, `host`, `title`, `ratio` | `ratio` |
| `graphicItem` | `keyname` of the icon, with graphic-items-bundle | |

### An image

```twig
{% if values.photo %}
  <img src="{{ austral_content_block_image_url(values.photo, 'original', 'resize', 800) }}" alt="{{ values.photo.alt }}">
{% endif %}
```

The arguments are those of [entity-file-bundle](../../entity-file-bundle/en/images.md#choose-the-size). Instead of `'original'`, the crops `desktop`, `tablet` and `mobile` exist.

### A video

```twig
{% if values.video and values.video.isEmbedded %}
  <iframe src="{{ values.video.embedUrl }}" title="{{ values.video.title }}" loading="lazy" allowfullscreen></iframe>
{% elseif values.video %}
  <video src="{{ values.video.url }}" controls></video>
{% endif %}
```

Accepted: YouTube, Vimeo, and a video file or an HLS stream (`.mp4`, `.webm`, `.ogv`, `.ogg`, `.mov`, `.m3u8`) of the site or of an allowed host. The title and the thumbnail of YouTube and Vimeo are read when saving.

### An icon

```twig
{% if values.picto %}<twig:Austral:GraphicItem keyname="{{ values.picto.keyname }}" />{% endif %}
```

### An embedded page

`embed` receives an `https` address, never HTML code. For Google Maps, take the one that starts with `https://www.google.com/maps/embed`.

The hosts allowed for `video` and `embed` are those of `embed.allowed_hosts`. Your list **replaces** the one of the bundle:

```yaml
austral_content_block:
    embed:
        allowed_hosts: [www.youtube.com, youtu.be, www.youtube-nocookie.com, medias.example.com]
```

### The files are private

The file of a block (`file`, or a button to a file) is not in the public folder.

| Case | Who can open it |
|-----|-------------------|
| With seo-bundle, published and public page | Everyone |
| With seo-bundle, protected page | Those who see the page |
| With seo-bundle, draft | The role of the management of private files |
| Library or navigation | Everyone |
| Without seo-bundle | Only this role, unless you add an [access](../../entity-file-bundle/en/fichiers-prives.md#open-the-access-to-other-people) |

Without seo-bundle, the simplest way is to make them public:

```yaml
# config/packages/austral_entity_file.yaml
austral_entity_file:
    uploads:
        content_block_file: { visibility: public }
```

Then move those that exist with `php bin/console austral:entity-file:visibility`. The images are always public.

## Choices and numbers

| Type | Value | Options |
|------|--------|---------|
| `choice` | `value`, `label`, `values`, `labels`, `has()` | `choices`, `multiple`, `expanded` |
| `switch` | `true` or `false`, `false` if empty | |
| `number` | Number, `null` outside the limits | `min`, `max`, `step` |
| `color` | Hexadecimal code | `palette`: colors offered first |

The choices are written one per line: `easy: Easy`.

```twig
<span class="level-{{ values.level.value }}">{{ values.level.label }}</span>
{% if values.tags and values.tags.has('vegan') %}…{% endif %}
<div style="background: {{ values.color }}"></div>
```

> A choice removed from the list also disappears from the blocks that used it.

## Dates

| Type | Value |
|------|--------|
| `date`, `time`, `datetime` | PHP date |
| `period` | `start` and `end`, each one can be `null` |

```twig
{{ values.date|date('d/m/Y') }}
```

## Objects

| Type | Value | Options |
|------|--------|---------|
| `object` | A reference | `entityClass`: a single kind of object |
| `objects` | A list of references, `[]` if empty | `entityClass`, `max` |

See [Choose objects](donnees-et-liens.md#choose-objects).

## Structure

| Type | Value | Options |
|------|--------|---------|
| `list` | Rows, `[]` if empty | `min`, `max` |
| `group` | The fields of the group | `direction` (`row` or `col`), `slot`, `accepts` |
| `separate` | Nothing: a title in the editor | |

```twig
<ol>
  {% for step in values.steps %}
    <li>{{ step.text }}</li>
  {% endfor %}
</ol>
{% if values.author %}{{ values.author.name }}{% endif %}
```

- Three levels of fields at most.
- `direction` arranges the fields in the editor, not on the site.
- With `slot`, the group becomes a [slot](composants.md#columns-the-layout-blocks).

## Common settings

| Setting | Role |
|---------|------|
| Required | [Checked](editeur.md#checks-of-the-server) at the first level of the block |
| Hide the label | In the editor only, it is still read by screen readers |
| Variants | [Variants](composants.md#the-variants) that show the field |
| Role in the structured data | With seo-bundle, see [FAQ](donnees-et-liens.md#structured-data) |

The type of a saved field no longer changes. Its key can change: then think of the template.

A value that cannot be read gives `null` and a message in the log.
