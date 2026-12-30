# Référence

[Sommaire](README.md)

## Configuration

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    path:               /austral-admin      # "/" seulement avec host
    host:               ~                   # admin.example.com ; vide : tous les domaines
    name:               Austral             # nom du projet dans l'administration
    build:              '%kernel.project_dir%/public/build/entrypoints.json'
    languages:
        interface:      [ en, fr ]          # la première par défaut
        content:        [ ]                 # langues des entités traduites
    reload_trigger:
        enabled:        true                # chargement partiel des pages
    list:
        per_page:       30                  # 0 : pas de pagination
    export:
        csv_delimiter:  ','
    batch_actions:      false               # actions en masse, pour tous les modules
    object_rights:      false               # droits par objet, pour tous les modules
    mail:
        from:           ~                   # vide : aucun email envoyé
        from_name:      ~
        layout:         ~                   # gabarit de design-bundle, celui par défaut si vide
    security:
        password_reset: false
        login_link:     false               # demande login_link dans le firewall
        two_factor:     false               # demande two_factor dans le firewall
        passkey:        false               # demande passkey dans le firewall
        passkey_phone:  false               # demande passkey, et passkey_phone dans le firewall
        background:     /bundles/australdesign/images/austral.jpg
        website_url:    /
        credits:
            label:          Powered by
            link_entitled:  Austral
            link_url:       https://austral.dev
    modules:            { }
```

Deux paramètres sont utilisables dans `security.yaml` et dans vos routes : `%austral_admin.path%` (vide pour `/`) et `%austral_admin.host%` (vide sans domaine).

## Options d'un module

| Option | Par défaut | Rôle |
|--------|------------|------|
| `enabled` | `true` | `false` : retire le module et ses enfants |
| `name` | la clé | Nom dans les rôles |
| `picto`, `pictoTile` | | [Icône du menu, image de la tuile](menu-et-tableau-de-bord.md) |
| `route` | la clé | Segment de l'adresse : lettres, chiffres, `_` et `-` |
| `class` | | Classe Admin ou identifiant de service |
| `entity_manager` | | Service de l'entity manager |
| `entity` | | [Classe de l'entité](modules.md#la-classe-de-lentité) |
| `navigation.enabled`, `navigation.position` | `true`, `0` | Menu |
| `tile.enabled`, `tile.position` | `true`, `0` | Tuiles |
| `sortable` | `false` | `true` (champ `position`) ou nom du champ |
| `truncate` | `false` | Bouton « Tout supprimer » |
| `downloadFormats` | `[]` | `csv`, `json`, `xlsx` |
| `extendActions` | `[]` | [Actions sur une entité](pages-et-actions.md#une-action-sur-une-entité) |
| `actions` | `[]` | [Actions d'une page](pages-et-actions.md#une-page-propre-au-projet), `index` obligatoire |
| `batchActions` | `austral_admin.batch_actions` | [Actions en masse](actions-en-masse.md) |
| `batchConfirm` | | [Actions en masse à confirmer](actions-en-masse.md#demander-une-confirmation) |
| `objectRights` | `austral_admin.object_rights` | [Droits par objet](droits.md#les-droits-par-objet) |
| `objectRightsSharing` | `false` | [Le propriétaire partage](droits.md#partager-ses-éléments) avec ses groupes |
| `disabledActions` | `[]` | [Actions retirées](modules.md#retirer-des-actions) |
| `security_key` | le chemin | Base des rôles |
| `roles` | `{}` | [Rôles qui ne sont pas des actions](droits.md#ajouter-un-rôle-qui-nest-pas-une-action) : rôle et nom, `false` pour en retirer un |
| `translate` | | Genre du nom (`male_c`, `female_v`…), donné à la traduction `pages.form.create` dans `%module_gender%` |
| `children` | `[]` | Modules enfants |

## Commandes

| Commande | Rôle |
|----------|------|
| `austral:admin:roles` | Crée en base les rôles manquants, `--dry-run` pour les lister |

## Événements

Constantes de `Austral\AdminBundle\Event\AdminEvents` :

| Constante | Nom | Objet reçu |
|-----------|-----|------------|
| `QUERY` | `austral.admin.query` | `QueryAdminEvent` |
| `LIST_CONFIGURE` | `austral.admin.list.configure` | `ListAdminEvent` |
| `FILTER_CONFIGURE` | `austral.admin.filter.configure` | `FilterAdminEvent` |
| `FORM_CONFIGURE` | `austral.admin.form.configure` | `FormAdminEvent` |
| `FORM_QUICK_CONFIGURE` | `austral.admin.form.quick_configure` | `FormAdminEvent`, pour [modifier depuis le site](modifier-depuis-le-site.md) |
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
| `SYSTEM_EMAIL_RENDER` | `austral.admin.system_email.render` | `SystemEmailEvent`, avant un [email de l'administration](connexion.md#les-emails) |
| `SYSTEM_EMAIL_SENT` | `austral.admin.system_email.sent` | `SystemEmailEvent`, après l'envoi |
| `SYSTEM_EMAIL_FAILED` | `austral.admin.system_email.failed` | `SystemEmailEvent`, si l'envoi échoue |

Les six derniers ne passent pas par une classe Admin : écrivez un écouteur.

| Objet | Méthodes propres |
|-------|------------------|
| Tous ceux d'un module | `getModule()`, `getRequest()` |
| `QueryAdminEvent` | `getQueryBuilder()`, `getRootAlias()` (`root`), `getContext()`, `is()`, `getSection()` |
| `ListAdminEvent` | `getMapper()`, `toggle()`, `addBatchAction()`, `removeBatchAction()`, `getBatchActions()`, `addSection()`, `removeSection()`, `getSections()`, `setPerPage()` |
| `FilterAdminEvent` | `getMapper()` |
| `FormAdminEvent` | `getMapper()`, `getObject()`, `isCreate()`, `getForm()` (à l'enregistrement) |
| `ExportAdminEvent` | `getMapper()`, `getFormat()`, `getFilename()`, `setFilename()` (sans extension) |
| `ObjectAdminEvent` | `getObject()`, `getSource()`, `getField()`, `getValue()`, `getDeletion()` (`deleted`, ou l'état donné à `replace()`, pour `DELETE_AFTER`) |
| `DeleteAdminEvent` | `getObject()`, `refuse($message, $parameters)`, `replace($status)` |
| `DeleteMessagesEvent` | `setQuestion()`, `setText()`, `setFlash()`, les mêmes pour « Tout supprimer » (`setTruncateQuestion()`…) et pour la sélection (`setBatchQuestion()`…), `setParameters()` |
| `BatchAdminEvent` | `getObjects()`, `getValue()`, `refuse($object, $message, $parameters)` |
| `SortAdminEvent` | `getObjects()` (déplacés seulement), `getField()` |
| `PageRenderEvent` | `getPage()`, `getModule()`, `getTemplate()`, `setTemplate()`, `getVars()`, `addVars()` |
| `SystemEmailEvent` | `getEmail()`, `getFrom()`, `getContent()`, `setContent()`, `getException()` |
| `DashboardEvent` | `addTile()`, `addStatus()`, `addAction()`, `addBlock()`, `removeBlock()`, `getRequest()` |

## Module

| Méthode | Rôle |
|---------|------|
| `getPath()`, `getName()`, `getEntityClass()` | Chemin, nom, classe de l'entité |
| `isGranted($action, $entite)`, `getRole($action)` | Droit, avec les droits par objet si l'entité est donnée ; nom du rôle |
| `getEntityManager()` | Entity manager du module |
| `getVariant($niveau)`, `getVariants()` | Variante choisie |
| `getLanguage()` | Langue du contenu, `null` si l'adresse n'en a pas |
| `getDefinition()` | Configuration du module |

## Services

| Alias public | Classe (`Austral\AdminBundle\…`) | Rôle |
|--------------|----------------------------------|------|
| `austral.admin.url_generator` | `Routing\AdminUrlGenerator` | Adresses |
| `austral.admin.module_factory` | `Module\ModuleFactory` | Un module, par son chemin |
| `austral.admin.module_registry` | `Module\ModuleRegistry` | Configuration de tous les modules |
| `austral.admin.event_dispatcher` | `Event\AdminEventDispatcher` | Envoi des événements |
| `austral.admin.object_deleter` | `Deletion\ObjectDeleter` | Supprimer une entité comme l'administration, avec ses événements |
| `austral.admin.handler` | `Handler\AdminHandler` | Page en cours |
| `austral.admin.template` | `Template\TemplateParameters` | Template et variables de la page |

Les classes s'injectent aussi dans un constructeur, comme `Security\CsrfGuard`.

| `AdminUrlGenerator` | Exemple |
|---------------------|---------|
| `module($module, $action, $parameters)` | `$urls->module($module, 'create')` |
| `object($module, $action, $entite, $parameters)` | `$urls->object($module, 'edit', $recipe)` |
| `route($route, $parameters)` | `$urls->route('austral_admin_index')` |

Un dernier argument, `UrlGeneratorInterface::ABSOLUTE_URL`, donne une adresse complète.

## Twig

| Fonction | Rôle |
|----------|------|
| `austral_admin_module_url(module, action, parameters)` | Adresse d'un module |
| `austral_admin_object_url(module, action, object, parameters)` | Adresse d'une entité |
| `austral_admin_language_url(module, language, action, parameters)` | La même page dans une langue |
| `austral_admin_navigation()` | Entrées du menu |
| `austral_admin_csrf_token()` | Jeton CSRF de l'administration |
| `austral_admin_is_local_url(url)` | L'adresse est-elle sur ce site ? |
| `austral_admin_styles(entry)`, `austral_admin_scripts(entry)` | Balises de la construction |

Le composant `<twig:Austral:QuickEdit/>` se place [dans les pages du site](modifier-depuis-le-site.md).

Le filtre `austral_admin_action_attr` ne garde que les attributs sûrs d'une action. La variable `austral_admin` contient `name`, `path` et `languages`.

Chaque page reçoit aussi `module` (vide hors d'un module), `page`, `user`, `language`, `breadcrumb` et `navigation`.

## Routes

| Route | Adresse | Méthodes |
|-------|---------|----------|
| `austral_admin_index` | `/` | GET |
| `austral_admin_my_account` | `/me` | GET, POST |
| `austral_admin_security_login` | `/login` | GET, POST |
| `austral_admin_security_logout` | `/logout` | GET, POST |
| `austral_admin_security_login_link` | `/login/link` | GET, POST |
| `austral_admin_security_password_forgot` | `/password/forgot` | GET, POST |
| `austral_admin_security_password_reset` | `/password/reset/{token}` | GET, POST |
| `austral_admin_security_two_factor` | `/login/2fa` | GET |
| `austral_admin_security_passkey_check` | Connexion avec une [passkey](connexion.md#passkeys) | POST |
| `austral_admin_security_phone_login` | `/login/phone`, sur l'ordinateur | GET |
| `austral_admin_security_phone_login_status` | `/login/phone/status` | GET |
| `austral_admin_security_phone_login_check` | `/login/phone/check` | POST |
| `austral_admin_security_phone_login_answer` | `/login/phone/{token}`, sur le téléphone | GET, POST |
| `austral_admin_my_account_passkey_phone_status` | `/me/passkey/phone/status`, sur l'ordinateur | GET |
| `austral_admin_security_passkey_phone` | `/login/passkey/phone/{token}`, sur le téléphone. [Ajout d'une passkey](connexion.md#ajouter-la-passkey-de-son-téléphone) | GET, POST |
| `austral_admin_security_passkey_phone_status` | `/login/passkey/phone/{token}/status` | GET |
| `austral_admin_passkeys_reset` | `/passkeys/{id}/reset` | POST |

Celles d'un module s'appellent `austral_admin.module.<chemin avec des points>.<action>`, comme `austral_admin.module.cooking.recipes.edit` :

| Action | Adresse | Méthodes |
|--------|---------|----------|
| `list` | `/recipes` | GET, et POST pour une page |
| `create` | `/recipes/new` | GET, POST |
| `edit` | `/recipes/{id}/edit` | GET, POST |
| `quick-edit` | `/recipes/{id}/quick-edit` | GET, POST |
| `duplicate`, `delete` | `/recipes/{id}/duplicate`, `/recipes/{id}/delete` | POST |
| `toggle` | `/recipes/{id}/toggle/{field}?value=…` | POST |
| `truncate` | `/recipes/delete-all` | POST |
| `batch` | `/recipes/batch` | POST |
| `sort` | `/recipes/sort` | POST, champ `ids[]` |
| `export` | `/recipes/export.{format}` | GET |
| `translate` | `/recipes/{id}/translate/{language}` | POST |
| Action d'une entité | `/recipes/{id}/archive` | GET, POST ; POST seul avec `post: true` |
| Action d'une page | `/statistics/data` | GET, POST |

Avec `languages.content`, la liste, la création, l'édition, la duplication et la suppression acceptent la langue à la fin.

Les routes en POST seul demandent le jeton CSRF `austral_admin`, dans le champ `_token` ou l'en-tête `X-CSRF-Token`. Avec l'en-tête `X-Requested-With: XMLHttpRequest` ou `Accept: application/json`, elles répondent en JSON, sauf la duplication et la traduction, qui redirigent.

## Textes à traduire

Domaine `austral`. Les textes communs existent en français et en anglais. À vous d'ajouter :

| Clé | Utilisée par |
|-----|--------------|
| `pages.names.<module>.singular`, `.plural` | Nom d'un module |
| `fields.<nom>.entitled` | Colonne, filtre et champ |
| `actions.<nom>` | Bouton d'une action |
| `roles.<nom>` | Droit d'une action ou rôle déclaré, dans le formulaire des groupes |
| `configuration.categories.<nom>` | Catégorie de la page de configuration |
| `choices.language.<code>` | Nom d'une langue autre que `fr` et `en` |
| Vos titres de blocs, choix, sections et confirmations | La clé que vous donnez |

Pour changer un texte du bundle, reprenez sa clé dans `translations/austral.fr.yaml`.
