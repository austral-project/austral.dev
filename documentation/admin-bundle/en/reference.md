# Reference

[Contents](README.md)

## Configuration

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    path:               /austral-admin      # "/" only with host
    host:               ~                   # admin.example.com; empty: every domain
    name:               Austral             # name of the project in the back office
    build:              '%kernel.project_dir%/public/build/entrypoints.json'
    languages:
        interface:      [ en, fr ]          # the first one by default
        content:        [ ]                 # languages of the translated entities
    reload_trigger:
        enabled:        true                # partial loading of the pages
    list:
        per_page:       30                  # 0: no pagination
    export:
        csv_delimiter:  ','
    batch_actions:      false               # batch actions, for every module
    object_rights:      false               # rights by object, for every module
    mail:
        from:           ~                   # empty: no email sent
        from_name:      ~
        layout:         ~                   # layout of design-bundle, the default one when empty
    security:
        password_reset: false
        login_link:     false               # needs login_link in the firewall
        two_factor:     false               # needs two_factor in the firewall
        passkey:        false               # needs passkey in the firewall
        passkey_phone:  false               # needs passkey, and passkey_phone in the firewall
        background:     /bundles/australdesign/images/austral.jpg
        website_url:    /
        credits:
            label:          Powered by
            link_entitled:  Austral
            link_url:       https://austral.dev
    modules:            { }
```

Two parameters can be used in `security.yaml` and in your routes: `%austral_admin.path%` (empty for `/`) and `%austral_admin.host%` (empty without a domain).

## Options of a module

| Option | Default | Role |
|--------|------------|------|
| `enabled` | `true` | `false`: removes the module and its children |
| `name` | the key | Name in the roles |
| `picto`, `pictoTile` | | [Icon of the menu, image of the tile](menu-et-tableau-de-bord.md) |
| `route` | the key | Segment of the address: letters, digits, `_` and `-` |
| `class` | | Admin class or service identifier |
| `entity_manager` | | Service of the entity manager |
| `entity` | | [Class of the entity](modules.md#the-class-of-the-entity) |
| `navigation.enabled`, `navigation.position` | `true`, `0` | Menu |
| `tile.enabled`, `tile.position` | `true`, `0` | Tiles |
| `sortable` | `false` | `true` (`position` field) or name of the field |
| `truncate` | `false` | "Delete all" button |
| `downloadFormats` | `[]` | `csv`, `json`, `xlsx` |
| `extendActions` | `[]` | [Actions on an entity](pages-et-actions.md#an-action-on-an-entity) |
| `actions` | `[]` | [Actions of a page](pages-et-actions.md#a-page-of-your-own), `index` required |
| `batchActions` | `austral_admin.batch_actions` | [Batch actions](actions-en-masse.md) |
| `batchConfirm` | | [Batch actions to confirm](actions-en-masse.md#ask-for-a-confirmation) |
| `objectRights` | `austral_admin.object_rights` | [Rights by object](droits.md#rights-by-object) |
| `objectRightsSharing` | `false` | [The owner shares](droits.md#share-your-items) with their groups |
| `disabledActions` | `[]` | [Removed actions](modules.md#remove-actions) |
| `security_key` | the path | Base of the roles |
| `roles` | `{}` | [Roles that are not actions](droits.md#add-a-role-that-is-not-an-action): role and name, `false` to remove one |
| `translate` | | Gender of the name (`male_c`, `female_v`…), given to the translation `pages.form.create` in `%module_gender%` |
| `children` | `[]` | Child modules |

## Commands

| Command | Role |
|----------|------|
| `austral:admin:roles` | Creates the missing roles in the database, `--dry-run` to list them |

## Events

Constants of `Austral\AdminBundle\Event\AdminEvents`:

| Constant | Name | Object received |
|-----------|-----|------------|
| `QUERY` | `austral.admin.query` | `QueryAdminEvent` |
| `LIST_CONFIGURE` | `austral.admin.list.configure` | `ListAdminEvent` |
| `FILTER_CONFIGURE` | `austral.admin.filter.configure` | `FilterAdminEvent` |
| `FORM_CONFIGURE` | `austral.admin.form.configure` | `FormAdminEvent` |
| `FORM_QUICK_CONFIGURE` | `austral.admin.form.quick_configure` | `FormAdminEvent`, to [edit from the site](modifier-depuis-le-site.md) |
| `FORM_SAVE_BEFORE` | `austral.admin.form.save_before` | `FormAdminEvent` |
| `FORM_SAVE_AFTER` | `austral.admin.form.save_after` | `FormAdminEvent` |
| `EXPORT_CONFIGURE` | `austral.admin.export.configure` | `ExportAdminEvent` |
| `DELETE` | `austral.admin.object.delete` | `DeleteAdminEvent` |
| `DELETE_MESSAGES` | `austral.admin.object.delete_messages` | `DeleteMessagesEvent` |
| `DELETE_BEFORE` | `austral.admin.object.delete_before` | `ObjectAdminEvent` |
| `DELETE_AFTER` | `austral.admin.object.delete_after` | `ObjectAdminEvent` |
| `DUPLICATE` | `austral.admin.object.duplicate` | `ObjectAdminEvent` |
| `TOGGLE` | `austral.admin.object.toggle` | `ObjectAdminEvent` |
| `SORT` | `austral.admin.object.sort` | `SortAdminEvent` |
| `BATCH` | `austral.admin.object.batch` | `BatchAdminEvent` |
| `PAGE_RENDER` | `austral.admin.page.render` | `PageRenderEvent` |
| `DASHBOARD` | `austral.admin.dashboard` | `DashboardEvent` |
| `CONFIGURATION_CHECK` | `austral.admin.configuration_check` | `ConfigurationCheckEvent` |
| `SYSTEM_EMAIL_RENDER` | `austral.admin.system_email.render` | `SystemEmailEvent`, before an [email of the back office](connexion.md#the-emails) |
| `SYSTEM_EMAIL_SENT` | `austral.admin.system_email.sent` | `SystemEmailEvent`, after it is sent |
| `SYSTEM_EMAIL_FAILED` | `austral.admin.system_email.failed` | `SystemEmailEvent`, if sending fails |

The last six do not go through an Admin class: write a listener.

| Object | Its own methods |
|-------|------------------|
| All those of a module | `getModule()`, `getRequest()` |
| `QueryAdminEvent` | `getQueryBuilder()`, `getRootAlias()` (`root`), `getContext()`, `is()`, `getSection()` |
| `ListAdminEvent` | `getMapper()`, `toggle()`, `addBatchAction()`, `removeBatchAction()`, `getBatchActions()`, `addSection()`, `removeSection()`, `getSections()`, `setPerPage()` |
| `FilterAdminEvent` | `getMapper()` |
| `FormAdminEvent` | `getMapper()`, `getObject()`, `isCreate()`, `getForm()` (when saving) |
| `ExportAdminEvent` | `getMapper()`, `getFormat()`, `getFilename()`, `setFilename()` (without extension) |
| `ObjectAdminEvent` | `getObject()`, `getSource()`, `getField()`, `getValue()`, `getDeletion()` (`deleted`, or the status given to `replace()`, for `DELETE_AFTER`) |
| `DeleteAdminEvent` | `getObject()`, `refuse($message, $parameters)`, `replace($status)` |
| `DeleteMessagesEvent` | `setQuestion()`, `setText()`, `setFlash()`, the same ones for "Delete all" (`setTruncateQuestion()`…) and for the selection (`setBatchQuestion()`…), `setParameters()` |
| `BatchAdminEvent` | `getObjects()`, `getValue()`, `refuse($object, $message, $parameters)` |
| `SortAdminEvent` | `getObjects()` (moved ones only), `getField()` |
| `PageRenderEvent` | `getPage()`, `getModule()`, `getTemplate()`, `setTemplate()`, `getVars()`, `addVars()` |
| `SystemEmailEvent` | `getEmail()`, `getFrom()`, `getContent()`, `setContent()`, `getException()` |
| `DashboardEvent` | `addTile()`, `addStatus()`, `addAction()`, `addBlock()`, `removeBlock()`, `getRequest()` |

## Module

| Method | Role |
|---------|------|
| `getPath()`, `getName()`, `getEntityClass()` | Path, name, class of the entity |
| `isGranted($action, $entity)`, `getRole($action)` | Right, with the rights by object if the entity is given; name of the role |
| `getEntityManager()` | Entity manager of the module |
| `getVariant($level)`, `getVariants()` | Chosen variant |
| `getLanguage()` | Language of the content, `null` if the address has none |
| `getDefinition()` | Configuration of the module |

## Services

| Public alias | Class (`Austral\AdminBundle\…`) | Role |
|--------------|----------------------------------|------|
| `austral.admin.url_generator` | `Routing\AdminUrlGenerator` | Addresses |
| `austral.admin.module_factory` | `Module\ModuleFactory` | A module, by its path |
| `austral.admin.module_registry` | `Module\ModuleRegistry` | Configuration of every module |
| `austral.admin.event_dispatcher` | `Event\AdminEventDispatcher` | Dispatching the events |
| `austral.admin.object_deleter` | `Deletion\ObjectDeleter` | Delete an entity like the back office, with its events |
| `austral.admin.handler` | `Handler\AdminHandler` | Current page |
| `austral.admin.template` | `Template\TemplateParameters` | Template and variables of the page |

The classes can also be injected in a constructor, such as `Security\CsrfGuard`.

| `AdminUrlGenerator` | Example |
|---------------------|---------|
| `module($module, $action, $parameters)` | `$urls->module($module, 'create')` |
| `object($module, $action, $entity, $parameters)` | `$urls->object($module, 'edit', $recipe)` |
| `route($route, $parameters)` | `$urls->route('austral_admin_index')` |

A last argument, `UrlGeneratorInterface::ABSOLUTE_URL`, gives a complete address.

## Twig

| Function | Role |
|----------|------|
| `austral_admin_module_url(module, action, parameters)` | Address of a module |
| `austral_admin_object_url(module, action, object, parameters)` | Address of an entity |
| `austral_admin_language_url(module, language, action, parameters)` | The same page in a language |
| `austral_admin_navigation()` | Entries of the menu |
| `austral_admin_csrf_token()` | CSRF token of the back office |
| `austral_admin_is_local_url(url)` | Is the address on this site? |
| `austral_admin_styles(entry)`, `austral_admin_scripts(entry)` | Tags of the build |

The component `<twig:Austral:QuickEdit/>` is placed [in the pages of the site](modifier-depuis-le-site.md).

The filter `austral_admin_action_attr` only keeps the safe attributes of an action. The variable `austral_admin` contains `name`, `path` and `languages`.

Each page also receives `module` (empty outside a module), `page`, `user`, `language`, `breadcrumb` and `navigation`.

## Routes

| Route | Address | Methods |
|-------|---------|----------|
| `austral_admin_index` | `/` | GET |
| `austral_admin_my_account` | `/me` | GET, POST |
| `austral_admin_security_login` | `/login` | GET, POST |
| `austral_admin_security_logout` | `/logout` | GET, POST |
| `austral_admin_security_login_link` | `/login/link` | GET, POST |
| `austral_admin_security_password_forgot` | `/password/forgot` | GET, POST |
| `austral_admin_security_password_reset` | `/password/reset/{token}` | GET, POST |
| `austral_admin_security_two_factor` | `/login/2fa` | GET |
| `austral_admin_security_passkey_check` | Login with a [passkey](connexion.md#passkeys) | POST |
| `austral_admin_security_phone_login` | `/login/phone`, on the computer | GET |
| `austral_admin_security_phone_login_status` | `/login/phone/status` | GET |
| `austral_admin_security_phone_login_check` | `/login/phone/check` | POST |
| `austral_admin_security_phone_login_answer` | `/login/phone/{token}`, on the phone | GET, POST |
| `austral_admin_my_account_passkey_phone_status` | `/me/passkey/phone/status`, on the computer | GET |
| `austral_admin_security_passkey_phone` | `/login/passkey/phone/{token}`, on the phone. [Adding a passkey](connexion.md#add-the-passkey-of-your-phone) | GET, POST |
| `austral_admin_security_passkey_phone_status` | `/login/passkey/phone/{token}/status` | GET |
| `austral_admin_passkeys_reset` | `/passkeys/{id}/reset` | POST |

Those of a module are named `austral_admin.module.<path with dots>.<action>`, such as `austral_admin.module.cooking.recipes.edit`:

| Action | Address | Methods |
|--------|---------|----------|
| `list` | `/recipes` | GET, and POST for a page |
| `create` | `/recipes/new` | GET, POST |
| `edit` | `/recipes/{id}/edit` | GET, POST |
| `quick-edit` | `/recipes/{id}/quick-edit` | GET, POST |
| `duplicate`, `delete` | `/recipes/{id}/duplicate`, `/recipes/{id}/delete` | POST |
| `toggle` | `/recipes/{id}/toggle/{field}?value=…` | POST |
| `truncate` | `/recipes/delete-all` | POST |
| `batch` | `/recipes/batch` | POST |
| `sort` | `/recipes/sort` | POST, field `ids[]` |
| `export` | `/recipes/export.{format}` | GET |
| `translate` | `/recipes/{id}/translate/{language}` | POST |
| Action of an entity | `/recipes/{id}/archive` | GET, POST; POST only with `post: true` |
| Action of a page | `/statistics/data` | GET, POST |

With `languages.content`, the list, creation, editing, duplication and deletion accept the language at the end.

The routes in POST only ask for the CSRF token `austral_admin`, in the `_token` field or the `X-CSRF-Token` header. With the header `X-Requested-With: XMLHttpRequest` or `Accept: application/json`, they answer in JSON, except duplication and translation, which redirect.

## Texts to translate

Domain `austral`. The common texts exist in French and in English. You have to add:

| Key | Used by |
|-----|--------------|
| `pages.names.<module>.singular`, `.plural` | Name of a module |
| `fields.<name>.entitled` | Column, filter and field |
| `actions.<name>` | Button of an action |
| `roles.<name>` | Right of an action or declared role, in the form of the groups |
| `configuration.categories.<name>` | Category of the configuration page |
| `choices.language.<code>` | Name of a language other than `fr` and `en` |
| Your titles of blocks, choices, sections and confirmations | The key you give |

To change a text of the bundle, use its key in `translations/austral.en.yaml`.
