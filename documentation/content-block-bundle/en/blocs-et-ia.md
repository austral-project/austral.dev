# Blocks and AI

[Contents](README.md)

With admin-bundle and [mcp-bundle](../../mcp-bundle/en/README.md), a connected AI composes the pages: it adds a block, changes a text, moves a section. It goes through the editor of the back office, with the same rules and the rights of its user.

## Enable it

There is nothing to write. Open a module whose form has a [block editor](editeur.md):

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    modules:
        recipes:
            admin_module: recipes
```

Three tools are added to those of the module:

| Tool | What it does | Right needed |
|-------|---------------|------------------|
| `content_block_components` | Gives the components: what they are for, their fields, their variants | Access to the back office |
| `recipes_blocks_get` | Reads the blocks of an area, and what can be added in each place | Open the module |
| `recipes_blocks_update` | Changes the blocks of an area | Edit |

> **Fill in the description of your [components](composants.md#the-record).** It is what tells the AI when to use "Quote" rather than "Callout".

## What the AI can do

`recipes_blocks_update` receives a list of operations, applied in order:

| Operation | Effect |
|-----------|-------|
| `add` | Adds a block or a library, with its values and its child blocks |
| `update` | Changes the values, the variant, the styles, the anchor, or disables the block |
| `move` | Moves a block and its content |
| `duplicate` | Copies a block and its content, files included |
| `remove` | Deletes a block and its content |

```json
{
  "id": "0193…",
  "area": "master",
  "operations": [
    {"op": "add", "component": "text", "parent": "0193…a1", "values": {"title": {"tag": "h2", "content": "Ingredients"}}},
    {"op": "update", "id": "0193…c3", "enabled": false}
  ]
}
```

- **All or nothing.** A single error, and nothing is saved. The AI receives the error of each operation.
- An image or a document is given by its `https` address. The file is [imported and checked](../../entity-file-bundle/en/fichiers-en-php.md#import-a-file-from-an-address). A new image needs an alternative text.
- A link to a content that the user cannot choose is refused.
- The HTML of the rich texts is cleaned.

A call is limited to 50 operations, 256 KB of text and 20 files. An area contains 300 blocks at most.

## Create components

As an option, the AI can also create and change the [components](composants.md) themselves: their fields, their variants, their styles and where they are allowed.

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    mcp:
        models: true       # false by default
```

| Tool | What it does | Right on the module of the components |
|-------|---------------|------------------------------------|
| `content_block_model_get` | Reads a component, and says how many blocks use it | Open |
| `content_block_model_create` | Creates a complete component | Create |
| `content_block_model_update` | Adds, changes, moves or removes fields | Edit |

The AI saves through the same form as you. **An existing content is not lost**: removing a filled-in field, a variant in use or a slot that contains blocks is refused.

- The AI does not write the template. It is told if it does not exist yet: it is up to you to add it to the project.
- A technical name that changes gives a warning, because your templates may use it.
- The image and the icon of the component are set in the back office.

> These tools change the structure of the site. Open them on a development environment, rather than in production.

## Close an area or a tool

```yaml
austral_mcp:
    modules:
        recipes:
            admin_module: recipes
            fields:
                exclude: [ contentBlocks_footer ]   # the "footer" area
        news:
            admin_module: news
            extra_actions:
                blocks_update: false                # lecture seule
```

`blocks_get: false` also removes the reading. `actions: { update: false }` only concerns `news_update`: the blocks are closed separately.

> The changes are visible on the site as soon as they are saved, if the page is published. To proofread first, have the AI work on a draft page.
