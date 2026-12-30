# Reference

[Contents](README.md)

## Configuration

All the keys are optional. Here are the default values:

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    channels:
        web: { format: html, label: content_block.channels.web }
    template_root: content-block/
    template_namespaces: [AustralContentBlock]
    breakpoints:
        lg: { label: content_block.breakpoints.lg }
    categories:
        container: { label: content_block.categories.container }
        text: { label: content_block.categories.text }
        media: { label: content_block.categories.media }
        layout: { label: content_block.categories.layout }
        other: { label: content_block.categories.other }
    title_tags: [h1, h2, h3, h4, h5, h6, p, span]
    areas: {}
    style_axes: {}              # added to the axes provided
    layout_max_depth: 2
    cache:
        enabled: false          # true in the recipe
    preview:
        build: ~
        entries: []
        scripts: false
    embed:
        allowed_hosts:
            - www.youtube.com
            - youtube.com
            - youtu.be
            - www.youtube-nocookie.com
            - youtube-nocookie.com
            - vimeo.com
            - player.vimeo.com
            - www.google.com
            - www.openstreetmap.org
    wysiwyg:
        sanitizer: ~
    mcp:
        models: false           # the AI creates and changes the components
    entities:
        component: App\Entity\Austral\ContentBlockBundle\Component
        component_value: App\Entity\Austral\ContentBlockBundle\ComponentValue
        editor_component: App\Entity\Austral\ContentBlockBundle\EditorComponent
        editor_component_type: App\Entity\Austral\ContentBlockBundle\EditorComponentType
        library: App\Entity\Austral\ContentBlockBundle\Library
        library_translate: App\Entity\Austral\ContentBlockBundle\LibraryTranslate
        navigation: App\Entity\Austral\ContentBlockBundle\Navigation
        navigation_translate: App\Entity\Austral\ContentBlockBundle\NavigationTranslate
```

| Key | Your value | Details |
|-----|--------------|--------|
| `channels` | Is added | [The channels](templates.md#the-channels) |
| `template_root` | Replaces | Folder in `templates/`, without `..` |
| `template_namespaces` | Is added | Without `@`. `AustralContentBlock` stays allowed |
| `breakpoints` | Is added | From the smallest to the largest. `base` is forbidden. [Widths](composants.md#add-an-axis-a-value-or-a-width) |
| `categories` | Is added | [The categories](composants.md#the-categories) |
| `title_tags` | Replaces | Also allowed: `div`, `strong` |
| `areas` | Is added | [Several areas](editeur.md#several-areas) |
| `style_axes` | Is added, key by key | [The styles](composants.md#the-styles) |
| `layout_max_depth` | Replaces | 1 at least |
| `cache.enabled` | Replaces | Also needs `austral_cache.enabled` |
| `preview` | Replaces | [The preview](administration.md#the-preview) |
| `embed.allowed_hosts` | Replaces | Hosts alone, without `https://` nor `*` |
| `wysiwyg.sanitizer` | Replaces | `HtmlSanitizerInterface` service. Empty: the [`html` rule](../../entity-bundle/en/nettoyage-des-textes.md) of entity-bundle |

The names of channels, widths, categories and axes start with a lowercase letter and contain lowercase letters, digits, `_` and `-`.

### Files

Two upload rules, to change in `austral_entity_file.uploads`:

| Rule | Used by | Size | Visibility |
|-------|--------------|--------|------------|
| `editor_component` | Image of a component or of a library | 8 MB | Public |
| `content_block_file` | Files of the blocks | 100 MB | [Private](champs.md#the-files-are-private) |

The images of the blocks follow the `default_image` rule.

## Commands

The bundle has no command. These ones are useful to its users:

| Command | Role |
|----------|------|
| `austral:admin:roles` | Creates the roles of the modules |
| `austral:cache:rebuild --render` | Clears the cache of the blocks, and the other renders |
| `austral:entity-file:visibility` | Moves the files after a change of visibility |

## Twig

| Function or filter | Result |
|--------------------|----------|
| `austral_content_block(object, area = 'master', options = {})` | The blocks of an area. Nothing if the object is `null` |
| `austral_library(keyname, options = {})` | A library |
| `austral_navigation(keyname, options = {})` | A navigation |
| `austral_content_block_image_url(image, type = 'original', mode = 'resize', width, height)` | [Signed](../../entity-file-bundle/en/images.md#signed-addresses) address of an image. Do not change its size by hand: call the function again |
| `austral_content_block_object(reference)` | The entity, or `null` |
| `austral_content_block_objects(references)` | The entities |
| `text\|austral_content_block_wysiwyg` | Rich text, cleaned |

The options are described in [The display options](templates.md#the-display-options).

Reserved for the templates of the back office: `austral_content_block_name`, `austral_content_block_preview_url`, `austral_content_block_preview_sandbox`, `austral_content_block_link_selector_url`, `austral_content_block_link_label`, `austral_content_block_library_url`.

## Services

| Public alias | Class (`Austral\ContentBlockBundle\…`) | Role |
|--------------|-----------------------------------------|------|
| `austral.content_block.renderer` | `Render\ContentBlockRenderer` | Show |
| `austral.content_block.loader` | `Loader\ComponentLoader` | Read the blocks |
| `austral.content_block.library_loader` | `Loader\LibraryLoader` | Read a library or a navigation |
| `austral.content_block.cache` | `Cache\ContentBlockCache` | `isEnabled()`, `clear()`. With cache-bundle |
| `austral.entity_manager.content_block.editor_component` | | Entity manager of the components |
| `austral.entity_manager.content_block.library` | | Entity manager of the libraries |
| `austral.entity_manager.content_block.navigation` | | Entity manager of the navigations |

The classes can also be injected in a constructor, such as `Placement\PlacementRules`, `Area\AreaRegistry` and `Render\RenderContextFactory`.

| `ContentBlockRenderer` | Role |
|------------------------|------|
| `renderObject($object, $area, $options)` | An area |
| `renderLibrary($keyname, $options)`, `renderNavigation($keyname, $options)` | A library, a navigation |
| `renderTree($tree, $context)`, `normalize($tree, $context)` | A tree already loaded, as text or as an array |

## Events

The bundle dispatches no event. It listens to these ones:

| Event | Action |
|-----------|--------|
| `austral.admin.form.save_before` | Saves the blocks of the editors |
| `austral.entity_file.file_owner` | Says which entity a private file belongs to |
| `austral.cache.rebuild` | Clears its cache |
| `austral.entity_manager.duplicate` | Copies the blocks of an entity, the fields of a component |
| Doctrine `preRemove`, `postRemove` | Protects the models in use, deletes the blocks |
| Doctrine `onFlush`, `postFlush` | Clears the cache of what has changed, erases the files of the deleted blocks |

To change the record of a component, of a library or of a navigation, use the events of admin-bundle.

## Exceptions

In `Austral\ContentBlockBundle\Exception`:

| Exception | When |
|-----------|-------|
| `EditorComponentInUseException`, `LibraryInUseException` | Deletion of a model in use. They extend `ContentBlockInUseException` |
| `InvalidFieldValueException` | Value refused by a field type |
| `UnknownChannelException` | Channel not configured |
| `UnknownFieldTypeException` | Unknown field type, requested in PHP |
| `InvalidTemplateException` | Template path refused, requested in PHP |

## Entities

| Entity | Table |
|--------|-------|
| `Component` | `austral_content_block_component` |
| `ComponentValue` | `austral_content_block_component_value` |
| `EditorComponent` | `austral_content_block_editor_component` |
| `EditorComponentType` | `austral_content_block_editor_component_type` |
| `Library`, `LibraryTranslate` | `austral_content_block_library`, `…_library_translate` |
| `Navigation`, `NavigationTranslate` | `austral_content_block_navigation`, `…_navigation_translate` |

A block is attached by the short name of the class, the identifier and the area of its entity. Renaming a class therefore leaves its blocks orphaned: update the `object_classname` column.

## Routes

Those of the modules, prefixed with `/austral-admin`:

| Address | Role |
|---------|------|
| `/navigation` | Navigations |
| `/content-block/editor` | Components |
| `/content-block/library` | Libraries |
| `/content-block/cache` | Clear the cache, in POST with a CSRF token |
| `/content-block-preview?block=…` | Preview of a block |
| `/content-block-link-selector` | Link selector, in JSON |
| `/content-block-restriction-choices` | Choices of the restrictions, in JSON |

With several domains, those of the navigations and the libraries contain the domain: `/navigation/{domain}`.

The bundle adds no route to the site.

## Texts to translate

Domain `austral`. French and English are provided. It is up to you to add:

| Key | When |
|-----|-------|
| `content_block.style_axes.<axis>.label` | Axis added |
| `content_block.style_axes.<axis>.values.<value>` | Value added |
| `content_block.field_types.<type>` | Field type added |
| The `label` of a channel, a width, a category or a target | If it is a key |
