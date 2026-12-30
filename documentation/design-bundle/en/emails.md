# Emails

[Contents](README.md)

design-bundle lays out your emails: your text is placed in a **layout**, with the logo and the name of the site. The emails of the back office and those of [email-bundle](../../email-bundle/en/README.md) already use it.

| Layout | Look |
|---------|--------|
| `framed` | Logo at the top, text in a frame. Default |
| `centered` | Logo in a band, centered text |
| `letter` | Text only, logo as a signature |

`framed` and `centered` show the subject as a title. So do not add a title, a logo or a footer in your text.

## Configure

```yaml
# config/packages/austral_design.yaml
austral_design:
    email:
        default_layout: framed
        brand:
            name: My recipes
            logo: images/email-logo.png
```

The logo is a file of `public/`, or a complete address. Use a PNG, a JPEG or a GIF: most email clients do not show SVG.

> A logo is a complete address. For the emails sent by a command or a worker, set `framework.router.default_uri`.

With domain-bundle, each site has its name and [its email logo](../../domain-bundle/en/administration.md#the-logo-of-the-emails). The configuration is used when a site has no logo.

## Write the text

The HTML stays simple. The styles are added on each element, because many email clients ignore style sheets. An attribute gives the elements specific to emails:

| HTML | Result |
|------|----------|
| `<p><a href="…" data-button="">See the recipe</a></p>` | A button |
| `<p data-code="">482 913</p>` | A code to copy |
| `<p data-notice="">…</p>`, `data-notice="warning"` | A box, or a warning |
| `<p data-muted="">…</p>` | A secondary text |

In the back office, the "Button" button of the editor writes `data-button` for you. It is enabled with the [`buttonLink`](../../form-bundle/en/champs.md) option of the field.

## Add a layout

```twig
{# templates/email/layout/newsletter.html.twig #}
{% extends '@AustralDesign/email/base.html.twig' %}

{% block layout %}
  {{ block('logo') }}
  <h1>{{ subject }}</h1>
  {{ content|austral_email_styles({p: 'margin:0 0 20px;', a: 'color:#0f766e;'}) }}
  {{ block('footer') }}
{% endblock %}
```

```yaml
# config/packages/austral_design.yaml
austral_design:
    email:
        layouts:
            newsletter:
                template: email/layout/newsletter.html.twig
                label: Lettre d'information
                description: Logo and text, without a frame
                image: images/newsletter.svg      # square thumbnail
```

| Variable | Content |
|----------|---------|
| `content` | Your text, in HTML |
| `subject` | The subject |
| `brand` | `name`, `logo`, `logoAlt`, `url` |
| `locale` | Language of the email |

- `austral_email_styles` adds the styles and draws the buttons, the codes and the boxes. Its array replaces the styles of the elements named: `p`, `h1`, `a`, `button`, `code`, `notice`…
- To change the color of the button, give `button` **and** `button-cell`: Outlook reads the second one.
- A layout named `framed`, `centered` or `letter` replaces the one of the bundle. `enabled: false` removes one.

## Lay out an email in PHP

```php
use Austral\DesignBundle\Email\EmailBrands;
use Austral\DesignBundle\Email\EmailHtml;
use Austral\DesignBundle\Email\EmailLayouts;

public function __construct(
  private readonly EmailLayouts $layouts,
  private readonly EmailBrands $brands,
  private readonly EmailHtml $emailHtml,
) {
}

$html = $this->layouts->render('framed', $content, 'Your recipe is online', $this->brands->current(), 'en');
$text = $this->emailHtml->toText($content);     // text version, with the address of the links
```

## Give the logo with code

A class that implements `EmailBrandProviderInterface` chooses the name and the logo, for example depending on the client:

```php
<?php

declare(strict_types=1);

namespace App\Email;

use Austral\DesignBundle\Email\EmailBrand;
use Austral\DesignBundle\Email\EmailBrandProviderInterface;

final class SeasonEmailBrand implements EmailBrandProviderInterface
{
  public function emailBrand(): ?EmailBrand
  {
    return new EmailBrand('My autumn recipes', 'https://www.example.com/images/autumn.png');
  }
}
```

The class is enough. The first provider that answers is used. `null` leaves it to the next one, then to the configuration.
