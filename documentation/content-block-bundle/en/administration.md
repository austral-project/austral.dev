# The back office

[Contents](README.md)

## The modules

They are added without any configuration:

| Module | Address | Base role |
|--------|---------|--------------|
| Navigations | `/austral-admin/navigation` | `ROLE_NAVIGATION` |
| Component editors | `/austral-admin/content-block/editor` | `ROLE_CONTENT_BLOCK_EDITOR` |
| Libraries | `/austral-admin/content-block/library` | `ROLE_CONTENT_BLOCK_LIBRARY` |

Each one also has the usual roles: `_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE`, `_CHANGE`.

Four other roles give access to a tool of the editor, without a page in the menu:

| Role | Without it |
|------|----------|
| `ROLE_CONTENT_BLOCK_PREVIEW` | No preview |
| `ROLE_CONTENT_BLOCK_LINK_SELECTOR` | Impossible to choose an internal link |
| `ROLE_CONTENT_BLOCK_RESTRICTION_CHOICES` | The lists of a restriction do not fill up when a class is chosen |
| `ROLE_CONTENT_BLOCK_CACHE` | No "Clear the cache of the blocks" button. The one of the dashboard also needs `ROLE_CONTENT_BLOCK_EDITOR_EDIT` |

```bash
php bin/console austral:admin:roles
```

creates these roles in the database. Then give them to the groups:

| Person | Roles |
|----------|-------|
| Editor | Those of your modules, preview, link selector |
| In charge of the menu | In addition, `ROLE_NAVIGATION` and `ROLE_NAVIGATION_EDIT` |
| Front-end developer | In addition, components, libraries, choices of the restrictions, cache |

Editing a block only needs the right to edit its entity.

### Disable a module

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        navigation: { enabled: false }
        content-block:
            children:
                library: { enabled: false }
```

### Duplicate

| Element | The copy |
|---------|----------|
| Component | All its fields, a free keyname (`intro-2`), disabled |
| Library, navigation | All its languages and their blocks, a free keyname (`header-2`), disabled in each language |
| Your entities with blocks | The entity and its blocks |

The images and the documents of the blocks are copied: deleting the original changes nothing in the copy. A library placed in the content is not copied, the copy shows the same one.

## Use the editor

| Action | How |
|--------|---------|
| Add | "Add a container" or "Add a block", then click or drag. The `+` between two blocks inserts at this place |
| Move | Drag and drop, or "Move up" and "Move down" |
| Duplicate, disable, delete | Toolbar of the block. On a phone, "⋮" button |
| Styles, anchor, CSS class | "Settings" |
| See the result | "Preview" |

- The panel only shows what is [allowed in this place](composants.md#where-to-place-a-component).
- Nothing is saved before the "Save" button of the page.
- A disabled block stays in the editor, but not on the site.
- A library placed in the page is edited in its module, with the "Edit the library" button.
- An editor [limited to some sites](../../domain-bundle/en/administration.md#one-team-per-site) only chooses their content in the fields and the links.
- Everything can also be done with the keyboard. `Esc` closes a panel.

The anchor starts with a letter. It gives an address such as `/recipes/pancakes#ingredients`, if the template shows `anchor`.

## The preview

It shows the **saved** block, in an isolated frame. A change in progress does not appear there. You choose the width: mobile (375 px), tablet (768 px) or desktop (1280 px). If your screen is narrower, the preview is reduced, without changing the layout of the block.

By default, it has no style. Give it those of your site, built with Webpack Encore:

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    preview:
        build: '%kernel.project_dir%/public/build/site/entrypoints.json'
        entries: [site]
        scripts: false
```

| Option | Default | Role |
|--------|------------|------|
| `build` | `null` | `entrypoints.json` file of the site. Without it, the one of the back office |
| `entries` | `[]` | Entries to load |
| `scripts` | `false` | Also loads the scripts |

With `scripts: true`, the frame is isolated from the back office. The fonts of the site must then be served with `Access-Control-Allow-Origin: *`.

The block is placed as on the site: in `<main>`, then in the wrapper of its area, `content-block-area--<area>`. Your styles written for these elements therefore apply.

To add a class to the `<body>` or a wrapper, replace `templates/bundles/AustralContentBlockBundle/admin/preview/preview.html.twig`. It receives `content`, `block`, `area`, `stylesheets` and `javascripts`.

> After an update of the bundle, run `php bin/console assets:install`: the preview has its own CSS file.

## The texts of the components

The name of a component, its variants, its fields and their choices are typed in the **first** language of `austral_admin.languages.interface`. Fields let you translate them into the others. Without a translation, the original text is shown.

These texts only concern the back office. The label of a choice on the site is always the original one.

## The state of the configuration

The "Configuration status" page lists the areas declared by entity. It reports an area that has blocks but is no longer declared: declare it again, or move its blocks.
