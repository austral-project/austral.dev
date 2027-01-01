# In the back office

[Contents](README.md)

With admin-bundle, the **Emails** menu appears by itself, with three pages: the templates, the [system emails](emails-systeme.md) and the history.

First create the roles:

```bash
php bin/console austral:admin:roles
```

## Write a template

| Part | Content |
|--------|---------|
| General information | Name and [keyname](modeles.md#the-keyname). An empty keyname is created from the name, one already taken is refused |
| Layout | The [layout](modeles.md#the-layout), to choose from thumbnails |
| Content | Type, subject, then the editor or the path of the [Twig template](modeles.md#a-content-in-twig) |
| Addresses | Sender and recipients. Copies, blind copies and reply address are in a collapsed part |
| On the right | The "Enabled" switch, the [preview](#the-preview) and the variables available |

In the editor, a button inserts a variable, and "Button" turns a link into a button.

The list of the variables fills up by itself, with the names found in the texts and those given by the code at each sending. A variable added by the code therefore appears after the first sending. A name is never removed from the list.

The form does not check the addresses: test the template before you enable it.

> Whoever edits a template also chooses its sender, its recipients and its blind copies. They can therefore receive a copy of all the emails, including the password links. Give `ROLE_EMAIL_TEMPLATE_EDIT` to people you trust.

## The preview

In the form, it follows what you write, with the chosen layout, before anything is saved. The "Preview" action opens in a tab the **saved** template, in the language of the form. A Twig template can only be seen in this way.

The variables without a value stay shown as `%name%`.

To give example values:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\EmailBundle\Event\EmailPreviewVarsEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class EmailPreviewListener
{
  #[AsEventListener(EmailPreviewVarsEvent::NAME)]
  public function __invoke(EmailPreviewVarsEvent $event): void
  {
    if ('recipe-published' === $event->getTemplate()->getKeyname())
    {
      $event->addVars(['name' => 'Jane', 'object.title' => 'Apple pie'])
        ->addHtmlVars(['ingredients' => '<ul><li>3 apples</li></ul>']);
    }
  }
}
```

An array with keys is not flattened here: write the complete name, `object.title`.

If the preview shows "The email cannot be rendered", the Twig template is missing, forbidden or in error. Only the name of the error is shown.

The preview is isolated: no script, no cache, and images only in `https:` or `data:`. An image served in `http:` on your computer is therefore not shown.

## Send a test

The "Send" button opens a page with one field per variable. Fill them in, then "Send the test".

- The email goes **to the addresses of the template**, copies included. If the recipient is `%email%`, put your address in this field. If it is written directly in the template, that person receives the test.
- It is sent right away, even if the template is disabled, in the language of the form you come from.
- It is recorded in the history.
- Everything is sent as text: a variable meant for HTML is shown with its tags, and `html_vars` is empty in a Twig template.
- The entity is not loaded, but its variables, such as `object.title`, have their field as soon as they are known.

## Several languages

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    languages:
        content: [fr, en]
```

The form then has one link per language. The name, the keyname, the type and the enabled state are shared; the rest is specific to each language.

The preview and the test sending follow the language of the form. Opened from the list of the templates, they use the language of the interface: to test the English version, go through its form.

## The history

The list shows the latest emails first. A row opens the email: addresses, log, content.

The "Send" button [sends it again](historique.md#send-an-email-again). It is missing from the list, and inactive on the page of the email, when it cannot be sent again: this is the case by default, because the history is anonymized.

"Delete all" empties the history.

## The rights

| Action | Role |
|--------|------|
| See the menu and the templates | `ROLE_EMAIL_TEMPLATE` |
| Create, edit, duplicate, delete a template | `ROLE_EMAIL_TEMPLATE_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE` |
| Enable from the list | `ROLE_EMAIL_TEMPLATE_CHANGE` |
| Preview of a template | `ROLE_EMAIL_TEMPLATE_PREVIEW` |
| Send a test | `ROLE_EMAIL_TEMPLATE_SEND_EMAIL` |
| See the list of the history | `ROLE_EMAIL_HISTORY` |
| Open an email, see its content | `ROLE_EMAIL_HISTORY_SHOW`, `ROLE_EMAIL_HISTORY_PREVIEW` |
| Send again | `ROLE_EMAIL_HISTORY_SEND_EMAIL` |
| Delete, delete all | `ROLE_EMAIL_HISTORY_DELETE`, `ROLE_EMAIL_HISTORY_TRUNCATE` |

Each action also needs the role of its list: `ROLE_EMAIL_TEMPLATE` or `ROLE_EMAIL_HISTORY`.

The roles of the [system emails](emails-systeme.md#the-rights) are separate.

## Change the pages

Remove the duplication and the history:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        email:
            children:
                template:
                    disabledActions: [duplicate]
                history: { enabled: false }
```

Removing the page of the history does not stop its recording: see [`history.enabled`](historique.md#what-is-kept).

To change a template, copy it to `templates/bundles/AustralEmailBundle/admin/`:

| Template | Page |
|----------|------|
| `email-send/email-send.html.twig` | Test sending |
| `email-history/email-history.html.twig` | An email of the history |
| `email-preview/email-preview.html.twig` | Frame of the preview |
| `email-vars/email-vars.html.twig` | List of the variables |

> After an update of the bundle, run `npm run build` again: the form of a template has its own scripts.

## The configuration page

It shows the asynchronous sending, the state of the worker, the creation of unknown templates, the history, its anonymization and the default sender.
