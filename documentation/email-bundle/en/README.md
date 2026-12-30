# email-bundle

`austral/email-bundle` sends the emails of your site from templates saved in the database. The code gives the values; the texts, the subject and the addresses are changed without touching the code.

- One template per email, with one text per language and a layout: logo, frame, button.
- Variables, written `%name%` in the template.
- An immediate sending, or in the background with Messenger.
- A history of each email.
- With admin-bundle: writing the templates, a preview while typing, a test sending, reading the history, and the texts of the emails of the back office.

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, first email |
| [Templates](modeles.md) | Everyone | Addresses, variables, languages, Twig template, creation in PHP |
| [Send an email](envoyer.md) | Developers | Values, entity, HTML, secrets, attachments, result |
| [Send in the background](arriere-plan.md) | Developers | Messenger, worker, failures |
| [History](historique.md) | Everyone | Statuses, anonymization, sending again, purge |
| [In the back office](administration.md) | Everyone | Write, see and test a template, rights |
| [System emails](emails-systeme.md) | Everyone | Change the security emails of the back office |
| [Reference](reference.md) | Everyone | Configuration, services, events, tables, texts |

## Requirements

- PHP 8.4 or later
- Symfony 7.4, with `symfony/mailer` and a `MAILER_DSN` variable
- Doctrine ORM 3, with [entity-bundle](../../entity-bundle/en/README.md) and [entity-translate-bundle](../../entity-translate-bundle/en/README.md)
- Optional: `symfony/messenger` for sending in the background, admin-bundle for the back office, design-bundle for the [layouts](modeles.md#the-layout)

## Installation

```bash
composer require austral/email-bundle
```

With Symfony Flex and the Austral recipes, the bundle is declared, and `config/packages/austral_email.yaml` and the three entities are copied. Then create the tables:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

<details>
<summary>Without the recipes</summary>

Declare the bundles in `config/bundles.php`:

```php
return [
    // ...
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
    Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
    Austral\EntityTranslateBundle\AustralEntityTranslateBundle::class => ['all' => true],
    Austral\EmailBundle\AustralEmailBundle::class => ['all' => true],
];
```

Copy the three files of `vendor/austral/email-bundle/src/Skeleton/Entity/` to `src/Entity/Austral/EmailBundle/`: `EmailTemplate.php`, `EmailTemplateTranslate.php` and `EmailHistory.php`. Their namespace is already `App\Entity\Austral\EmailBundle`.

To store them elsewhere, give their classes in [`entities`](reference.md#configuration).

</details>

## First email

Tell the author of a recipe when it is published.

### 1. The sending address

```yaml
# config/packages/austral_email.yaml
austral_email:
    defaults:
        from: email_from
        to: email_to
        vars:
            email_from: no-reply@example.com
            email_to: contact@example.com
```

The values of `vars` are given to **all** the emails. `from: email_from` names the variable `%email_from%`. You can also write an address directly.

### 2. The sending

`src/Email/RecipeMailer.php`

```php
<?php

declare(strict_types=1);

namespace App\Email;

use App\Entity\Recipe;
use Austral\EmailBundle\Model\TemplateEmail;
use Austral\EmailBundle\Services\EmailSender;

final class RecipeMailer
{
  public function __construct(private readonly EmailSender $emailSender)
  {
  }

  public function published(Recipe $recipe, string $name, string $email): bool
  {
    return $this->emailSender->send(
      TemplateEmail::create('recipe-published')
        ->vars(['name' => $name, 'email' => $email, 'title' => $recipe->getTitle()]),
    );
  }
}
```

`recipe-published` is the **keyname** of the template.

### 3. The template

Call `published()` a first time. The template does not exist yet: the bundle creates it, **disabled**, and sends nothing. `send()` returns `false`.

In the back office, open this template, then:

1. set `%email%` as the recipient;
2. write the subject: `Your recipe is online`;
3. write the content: `Hello %name%, your recipe %title% is published.`;
4. enable the template.

The next emails are sent. The variables given by the code are already listed on the right of the form.

Without a back office, or to deliver the templates with the project, [create them in PHP](modeles.md#create-a-template-in-php).

## An email is not sent

`send()` does not throw an exception. Look, in this order, at:

1. the [history](historique.md#the-statuses) of the email;
2. the logs of Symfony.

| Cause | Trace |
|-------|-------|
| Disabled template | History: `disabled` |
| Unknown template, without `defaults.from` or with `create_not_exist: false` | `warning` log, nothing in the history |
| Two templates have the same keyname | `error` log, nothing in the history: see [the keyname](modeles.md#the-keyname) |
| No sender, no recipient, incorrect address, missing attachment, server down | History and log: `error`, with the message |

## Place in Austral

```
entity-bundle, entity-translate-bundle, tools-bundle  ←  email-bundle  ←  notify-bundle
```

admin-bundle and design-bundle are optional: with the first one, email-bundle adds its pages; with the second one, the emails have a layout.
