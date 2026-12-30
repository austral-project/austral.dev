# Templates

[Contents](README.md)

## Where to write them

The path typed in the record of the component starts from `templates/content-block/`:

| Typed in the record | File |
|---------------------|---------|
| `intro/intro.html.twig` | `templates/content-block/intro/intro.html.twig` |
| `@App/blocks/intro.html.twig` | The Twig namespace `App`, if it is allowed |

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    template_root: content-block/
    template_namespaces: [App]
```

Refused: a namespace that is not allowed, `..`, an absolute path and a file that does not end with `.twig`.

A missing or refused template shows nothing, and an error goes to the log. For a container, all its blocks disappear too.

## The variables

| Variable | Content |
|----------|---------|
| `values` | The values, by [field](champs.md) key |
| `classes` | The classes of the styles and the CSS class of the block |
| `anchor` | The anchor, or `null` |
| `content` | The HTML of the blocks inside: container, library, navigation |
| `slots` | The HTML of each slot |
| `data` | The result of the [data provider](donnees-et-liens.md#a-dynamic-block), `[]` without it |
| `styles` | The values of the styles, by axis then by width |
| `block` | The block: `id`, `type`, `keyname`, `name`, `category`, `variant`, `style()` |
| `channel` | The channel |
| `context` | `locale`, `owner`, `request`, `extra`, `format`, `debug` |

```twig
{% if block.style('align') == 'center' %}…{% endif %}
{{ block.style('align', 'lg') }}   {# value on a large screen #}
```

`context.owner` is the entity that carries the blocks. It is `null` in a library called by the layout and in a navigation. `context.request` is `null` in a command.

> `content` and `slots` are already safe HTML. Everything else is escaped by Twig. In an address, keep the normal escaping: `|url_encode` or the `js` escaping break the internal links.

## The wrappers

The bundle surrounds the blocks with a little HTML:

| Template | Surrounds |
|----------|---------|
| `area/area.html.twig` | An area |
| `slot/slot.html.twig` | A filled slot |
| `library/library.html.twig` | A library |
| `navigation/navigation.html.twig` | A navigation |

To change the wrapper of an area:

```twig
{# templates/bundles/AustralContentBlockBundle/area/area.html.twig #}
<div id="zone-{{ area }}">{{ content }}</div>
```

Nothing is shown around an empty area.

## The display options

```twig
{{ austral_content_block(recipe, 'master', {locale: 'fr', extra: {highlight: true}}) }}
```

| Option | Default | Role |
|--------|------------|------|
| `channel` | The one of the entity, otherwise `web` | Channel |
| `locale` | Language of the request, otherwise `default_locale` | Language |
| `extra` | `[]` | Your values, read with `context.extra.highlight` |
| `cache` | `true` | `false` not to use the cache |

`austral_library()` and `austral_navigation()` have the same ones.

In PHP:

```php
use Austral\ContentBlockBundle\Render\ContentBlockRenderer;

$html = $this->renderer->renderObject($recipe, 'master', ['locale' => 'fr']);
```

## The channels

A channel is a way to show the same blocks: the site, an email, an application. `web` always exists.

```yaml
austral_content_block:
    channels:
        email: { format: html, label: Email }
        app: { format: json, label: Application }
```

Each component has one setting per channel: a template for `html`, a switch for `json`. A block without this setting is ignored, with everything it contains. So also think of the containers.

```twig
{{ austral_content_block(message, 'master', {channel: 'email', extra: {recipient: user}}) }}
```

`context.recipient` reads `extra.recipient`. An unknown channel throws an `UnknownChannelException`.

A wrapper can change for a channel: add its name to the file, such as `area/area.email.html.twig`.

### In JSON

The result is a JSON text:

```json
{"area":"master","blocks":[{"id":"…","type":"container","keyname":"section","variant":null,"values":[],"data":[],"styles":[],"classes":[],"anchor":null,"cssClass":null,"blocks":[],"slots":[]}]}
```

To give these blocks to a Next.js or Nuxt site, [api-bundle](../../api-bundle/en/README.md) creates the channel and the addresses.

- The rich texts are cleaned, and the internal links are replaced.
- A chosen object gives its class and its identifier, not its content.
- All the dates are in the ISO 8601 format, such as `2026-05-01T00:00:00+00:00`, including in `data`.

## The cache

Two settings must be active. The recipe enables both:

```yaml
# config/packages/austral_cache.yaml
austral_cache:
    enabled: true
```

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    cache:
        enabled: true      # false by default, without the recipe
```

| Level | What is kept | When |
|--------|------------------|-------|
| 1 | The blocks and their values: no SQL query at the next visit | Always |
| 2 | The HTML of a block | "Keep the render in cache" is ticked |

Saving a block, a component, a library, a navigation or a shown object clears what depends on it. The data providers and the link of the current page are calculated again each time.

### Before you tick "Keep the render in cache"

The HTML is the same for all the visitors and all the pages. The template must therefore not use:

- `app.user`, `app.request`, `app.session` nor a CSRF token;
- `context.owner` and `context.request`, which are `null`;
- `austral_content_block()`, `austral_library()` and `austral_navigation()`, which show nothing;
- other entities than those chosen in its fields.

> **Security.** Ticking this setting on a block that shows the data of a visitor would show them to the others.

The box has no effect on a dynamic block, nor on a display that has `extra` values.

### Clear the cache

After a change made directly in SQL or in DQL, or of an icon:

```bash
php bin/console austral:cache:rebuild --render
```

The back office has the same button in two places: in the list of the components, and on the dashboard with the number of entries. The [page of the cache](../../cache-bundle/en/administration.md) lists them by type.
