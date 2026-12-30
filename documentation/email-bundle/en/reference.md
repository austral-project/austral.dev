# Reference

[Contents](README.md)

## Configuration

Everything is optional. Default values of the bundle:

```yaml
# config/packages/austral_email.yaml
austral_email:
    async: true                    # in the background if a worker is running
    create_not_exist: true         # creates, disabled, an unknown template
    history:
        enabled: true
        anonymize: true
    defaults:                      # addresses of the templates created by themselves
        from: null
        to: null
        to_cc: null                # copie
        to_cci: null               # blind copy
        vars: { }                  # values given to all the emails
    template_paths: [ 'email/' ]   # folders allowed for the Twig templates
    entities:
        template: App\Entity\Austral\EmailBundle\EmailTemplate
        template_translate: App\Entity\Austral\EmailBundle\EmailTemplateTranslate
        history: App\Entity\Austral\EmailBundle\EmailHistory
```

- `from`, `to`, `to_cc` and `to_cci` accept an address or the name of a variable of `vars`, without the `%`.
- In `template_paths`, end each folder with `/`: `email` would also allow `emails-private/…`. Your list replaces the default one.

The recipe adds `defaults.from`, `defaults.to` and two example addresses to change.

## Services

| Public alias | Class (`Austral\EmailBundle\…`) |
|--------------|----------------------------------|
| `austral.email.sender` | `Services\EmailSender` |
| `austral.entity_manager.email_template` | `EntityManager\EmailTemplateEntityManager` |
| `austral.entity_manager.email_history` | `EntityManager\EmailHistoryEntityManager` |

The classes can also be injected in a constructor. The bundle has no command, and no Twig function or filter.

### EmailSender

| Method | Role |
|---------|------|
| `send($email, $async, $ignoreDisabled)` | Send: `true` if the email is sent or queued |
| `canResend($history)` | The email can be sent again |
| `resend($history, $language, $async)` | Send again, in the original language by default |
| `isMessengerEnabled()` | Messenger is installed |
| `isWorkerRunning()` | A worker is running |

### EmailTemplateEntityManager

| Method | Role |
|---------|------|
| `createByLanguage($language, $values)` | New template, with a translation |
| `create($values)` | Same, in the current language |
| `retrieveByKeyname($keyname)` | The template of a keyname, already formatted |
| `isKeynameUsed($keyname, $exceptId)` | A template already has this keyname, already formatted |
| `duplicate($template)` | Disabled copy, with a free keyname |
| `update($template)`, `delete($template)` | See [entity-bundle](../../entity-bundle/en/entity-manager.md) |

### EmailHistoryEntityManager

| Method | Role |
|---------|------|
| `retrieveHistoryById($id)` | An email of the history |
| `retrieveByEmailTemplateAndObject($template, $entity)` | The last email of a template for an entity |
| `log($history, $status, $message)` | Add a step |

## Events

| Constant | Name | When | Methods |
|-----------|-----|-------|----------|
| `EmailRenderedEvent::NAME` | `austral.email.rendered` | The HTML is ready: sending or preview | `getHtml()`, `setHtml()`, `getKeyname()`, `getVars()`, `isPreview()` |
| `EmailPreviewVarsEvent::NAME` | `austral.email.preview_vars` | Before the preview of a template | `getTemplate()`, `addVars()`, `addHtmlVars()`, `getVars()`, `getHtmlVars()` |
| `EmailHistoryEvent::CREATED` | `austral.email.history_created` | Email recorded, before the sending | `getHistory()` |
| `EmailHistoryEvent::UPDATED` | `austral.email.history_updated` | Step added | `getHistory()` |

The classes are in `Austral\EmailBundle\Event`. Examples: [complete addresses](modeles.md#links-and-images-with-complete-addresses), [preview](administration.md#the-preview), [failure](historique.md#be-told-about-a-failure).

## Tables

| Table | Base class (`Austral\EmailBundle\Entity\…`) | Content |
|-------|-------------------------------------------------|---------|
| `austral_email_template` | `EmailTemplate` | Templates, with their layout (`layout`) |
| `austral_email_template_translate` | `EmailTemplateTranslate` | Texts and addresses by language |
| `austral_email_history` | `EmailHistory` | History |

Your three classes extend these classes. You can add fields to them.

## Routes of the back office

Prefix: `/austral-admin/email`, depending on `austral_admin.path`.

| Address | Page | Method |
|---------|------|---------|
| `/template` | List of the templates | GET |
| `/template/{id}/preview` | Preview | GET |
| `/template/{id}/send-email` | Test page, sending of the test | GET, POST |
| `/system` | List of the [system emails](emails-systeme.md) | GET |
| `/history` | List of the emails | GET |
| `/history/{id}/show` | An email | GET |
| `/history/{id}/preview` | Its content | GET |
| `/history/{id}/send-email` | Send again | POST |

The preview and the test page of a template accept `?language=fr`: a language of `austral_admin.languages.content` or of the template, otherwise 404.

Names: `austral_admin.module.email.template.<action>` and `austral_admin.module.email.history.<action>`. The sendings in POST need the CSRF token of the back office.

## Texts to translate

French and English are provided. To change a text, use its key in `translations/austral.en.yaml` of your project.

| Keys | Domain | Texts |
|------|---------|--------|
| `pages.names.email`, `.emailTemplate`, `.emailHistory` | `austral` | Names of the pages |
| `fields.<field>.entitled` | `austral` | Fields and columns |
| `email.status.<status>` | `austral` | Statuses |
| `email.send.*`, `email.actions.*`, `email.flash.*` | `austral` | Test sending, sending again |
| `email.history.*`, `email.preview.*` | `austral` | Page of an email, preview |
| `email.configuration.*` | `austral` | Configuration page |
| `choices.status.yes`, `choices.status.no` | `austral` | "Enabled" switch |
| `email.system.*` | `austral` | System emails |
| `email.system.*` | `validators` | Check of the link and the code |
| `email.template_path.*` | `validators` | Errors of the Twig path |
| `email.keyname.used` | `validators` | Keyname already taken |

## Migrate from 3.1

The addresses and the log change format in the database, and the templates must be enabled again. Follow `vendor/austral/email-bundle/UPGRADE-4.0.md`, which gives the SQL queries.
