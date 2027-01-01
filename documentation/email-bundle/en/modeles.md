# Templates

[Contents](README.md)

A template contains everything that does not come from the code:

| Field | By language | Content |
|-------|------------|---------|
| Name | No | Shown in the back office |
| Keyname | No | The link with the code |
| Enabled | No | A disabled template is not sent |
| Type of content | No | `wysiwyg` or `template` |
| Layout | No | The [layout](#the-layout), with design-bundle |
| Sender | Yes | One address |
| Recipients, copies, blind copies | Yes | Lists of addresses |
| Reply address | Yes | One address |
| Subject | Yes | Text, 255 characters at most |
| Content, or path of the Twig template | Yes | Depending on the type |

## The keyname

`TemplateEmail::create('recipe-published')` looks for the template that has this keyname. It is formatted on both sides: lowercase, without accents, hyphens instead of spaces. `New recipe` becomes `new-recipe`. The `_` character is kept: `recipe_published` and `recipe-published` are two keynames.

A keyname is used by a single template. The form refuses a keyname already taken, even written differently: `Contact` and `contact` are the same keyname. A duplicated template receives a free keyname, such as `contact-2`, and it is disabled.

> **The database does not check it.** Two templates created by your code can have the same keyname. **No** email of this keyname is then sent: the only trace is an error in the logs. Before you create a template in PHP, use `isKeynameUsed()`.

The keynames that start with `system-` are reserved for the [system emails](emails-systeme.md).

## The variables

A variable is written `%name%` in the subject, the addresses and the content. Its name contains letters without accents, digits, `_`, `.` and `-`, and starts with a letter, a digit or `_`.

```
Recipient:      %email%
Subject:        Your recipe %title% is online
Content:        Hello %name%, …
```

The values come, from the strongest to the weakest:

1. from the code: [`vars()`, `htmlVars()`, `secretVars()`](envoyer.md#the-values);
2. from the entity of the email: [`%object.…%`](envoyer.md#the-entity-of-the-email);
3. from your variable providers, and from the configuration: `defaults.vars`.

- A variable without a value is **removed** from the email. In a preview, it stays shown as `%name%`.
- A value is never read again: if a visitor is called `%email_to%`, this text is shown as it is.
- In the content, the text values are escaped: `<b>` is shown, it does not make the text bold.

> **Do not use a value typed by a visitor in the address of a link**, nor in `href`, `src` or `style`. Escaping does not prevent a `javascript:` link or a link to another site. Build the complete address in the code, and give it as a variable: `<a href="%recipe_url%">`.

An encoded character in an address, such as `%20` or `%C3%A9`, is not a variable: `https://example.com/?q=apple%20pie&name=%name%` only contains `%name%`. Do not start the name of a variable with two digits: `%20years%` looks like an encoded character.

### A variable for all the emails

For a value that depends on the request, such as the name of the current site, write a provider:

```php
<?php

declare(strict_types=1);

namespace App\Email;

use Austral\EmailBundle\Vars\EmailVarsProviderInterface;

final class SeasonVars implements EmailVarsProviderInterface
{
  public function vars(): array
  {
    return ['season' => 'automne'];
  }
}
```

The variable is written `%season%` in all the templates. It is read at the sending: an email sent in the background keeps the value of the request.

With domain-bundle, [the contact details of the site](../../domain-bundle/en/domaines.md#the-contact-details) are given in this way, such as `%domain.contact_email%`.

## The addresses

| Written | Result |
|----------|----------|
| `contact@example.com` | The address |
| `The recipes <contact@example.com>` | With a name |
| `%email%` | The value of the variable |

One entry of the list gives **one** address. A variable whose value is `a@example.com, b@example.com` makes the sending fail. An entry whose variable is empty is ignored; if no recipient remains, the email is in error.

## The languages

The language of the email is, in this order:

1. the one given by the code: `->language('en')`;
2. the one of the current request;
3. `framework.default_locale`.

When the template does not have this language, its reference language is used, normally the first one created. The email is therefore always sent, without a warning.

> In a command or a worker, there is no request: always give the language.

In the back office, the languages are set with `austral_admin.languages.content`. See [write in several languages](administration.md#several-languages).

## The layout

With design-bundle, a text of type `wysiwyg` is placed in a layout: logo and name of the site, frame, footer. Three are provided, `framed`, `centered` and `letter`, and you can [add your own](../../design-bundle/en/emails.md#add-a-layout).

- A new template has the default layout. "No layout" sends your text alone.
- With the framed and the centered ones, the subject becomes the title of the email: do not repeat it.
- The logo is the one of the site, read at the sending. An email sent in the background keeps the one of the site it comes from.
- For a button, write `<a href="%recipe_url%" data-button="">`, or use the "Button" button of the editor.

> **Are you updating a project?** Create the migration of the `layout` column. Your existing templates stay without a layout and are sent as before. When you choose one for them, remove the logo and the footer from their text.

## A content in Twig

For loops, conditions or an HTML entirely of your own, choose the type `template` and give the path of a template of the project. It writes the **whole** email: no layout is added.

```twig
{# templates/email/recipe-published.html.twig #}
{% extends 'email/layout.html.twig' %}

{% block content %}
  <p>Hello {{ vars.name }},</p>
  <p>Your recipe "{{ vars['object.title'] }}" is online.</p>
  {% if vars.comment|default %}
    <p>{{ vars.comment }}</p>
  {% endif %}
  {{ html_vars.ingredients|default('')|raw }}
{% endblock %}
```

| Twig variable | Content |
|---------------|---------|
| `vars` | The text values: code, entity, configuration, secrets |
| `html_vars` | The values of `htmlVars()` |

- The path ends with `.html.twig` and starts with a folder of `template_paths`, `email/` by default. It does not contain `..`.
- A name with a dot is read with brackets: `vars['object.title']`.
- `%name%` is **not** replaced in the Twig rendering. It always is in the subject and the addresses.
- The path is specific to each language. The `trans` filter uses the language of the request or of the process, not the one of the email: give it, `{{ 'hello'|trans({}, 'email', 'en') }}`, or write one template per language.

> In strict mode (`strict_variables`, active with `debug`), a missing variable puts the email in error. Use `|default` for the optional values.

## Links and images with complete addresses

An email has no site: `/recipes/12` leads nowhere there. The bundle does not change the addresses. A listener can complete them:

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\EmailBundle\Event\EmailRenderedEvent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class EmailAbsoluteUrlListener
{
  public function __construct(#[Autowire('%env(SITE_URL)%')] private readonly string $siteUrl)
  {
  }

  #[AsEventListener(EmailRenderedEvent::NAME)]
  public function __invoke(EmailRenderedEvent $event): void
  {
    $event->setHtml(str_replace(
      ['href="/', 'src="/'],
      ["href=\"{$this->siteUrl}/", "src=\"{$this->siteUrl}/"],
      $event->getHtml(),
    ));
  }
}
```

`SITE_URL` is an environment variable of your project, such as `https://example.com`.

The event is dispatched for each email sent and each preview. `getKeyname()` gives the keyname of the template, `getVars()` the text values without the secrets, `isPreview()` says whether it is a preview.

## Create a template in PHP

Useful to deliver the templates with the project, from a command or a fixture:

```php
<?php

declare(strict_types=1);

namespace App\Email;

use Austral\EmailBundle\Entity\Interfaces\EmailTemplateTranslateInterface;
use Austral\EmailBundle\EntityManager\EmailTemplateEntityManager;

final class EmailTemplateInstaller
{
  public function __construct(private readonly EmailTemplateEntityManager $templates)
  {
  }

  public function install(): void
  {
    if (null !== $this->templates->retrieveByKeyname('recipe-published'))
    {
      return;
    }

    $template = $this->templates->createByLanguage('fr');
    $template->setName('Recipe published')
      ->setKeyname('recipe-published')
      ->setIsEnabled(true);
    $this->write($template->getTranslateCurrent(), 'Your recipe is online', '<p>Hello %name%,</p><p>%title% is online.</p>');

    $template->setCurrentLanguage('en');
    $this->write($template->createNewTranslateByLanguage(), 'Your recipe is online', '<p>Hello %name%,</p><p>%title% is online.</p>');

    $this->templates->update($template);
  }

  private function write(?object $translate, string $subject, string $html): void
  {
    if ($translate instanceof EmailTemplateTranslateInterface)
    {
      $translate->setEmailFrom('%email_from%')
        ->setEmailsTo(['%email%'])
        ->setEntitledEmail($subject)
        ->setContentEmail($html);
    }
  }
}
```

For a content in Twig: `$template->setType(EmailTemplateInterface::TYPE_TEMPLATE)` and `$translate->setTemplatePath('email/recipe-published.html.twig')`. For a layout: `$template->setLayout('framed')`.

The translations follow the rules of [entity-translate-bundle](../../entity-translate-bundle/en/modifier.md).

## The templates created by themselves

With `create_not_exist: true`, an unknown keyname creates its template at the first sending: disabled, with the keyname as name and as subject, without content, and with the addresses of `defaults`. `defaults.from` is needed, otherwise nothing is created.

Once all your templates are delivered, `create_not_exist: false` avoids creating a template because of a typo.
