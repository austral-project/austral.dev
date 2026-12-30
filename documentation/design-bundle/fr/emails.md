# Les emails

[Sommaire](README.md)

design-bundle met vos emails en page : votre texte est placé dans un **gabarit**, avec le logo et le nom du site. Les emails de l'administration et ceux d'[email-bundle](../../email-bundle/fr/README.md) s'en servent déjà.

| Gabarit | Aspect |
|---------|--------|
| `framed` | Logo en haut, texte dans un cadre. Par défaut |
| `centered` | Logo dans un bandeau, texte centré |
| `letter` | Texte seul, logo en signature |

`framed` et `centered` affichent l'objet comme titre. N'ajoutez donc ni titre, ni logo, ni pied de page dans votre texte.

## Configurer

```yaml
# config/packages/austral_design.yaml
austral_design:
    email:
        default_layout: framed
        brand:
            name: Mes recettes
            logo: images/email-logo.png
```

Le logo est un fichier de `public/`, ou une adresse complète. Prenez un PNG, un JPEG ou un GIF : la plupart des messageries n'affichent pas le SVG.

> Un logo est une adresse complète. Pour les emails envoyés par une commande ou un worker, réglez `framework.router.default_uri`.

Avec domain-bundle, chaque site a son nom et [son logo des emails](../../domain-bundle/fr/administration.md#le-logo-des-emails). La configuration sert quand un site n'a pas de logo.

## Écrire le texte

Le HTML reste simple. Les styles sont ajoutés sur chaque élément, car beaucoup de messageries ignorent les feuilles de style. Un attribut donne les éléments propres aux emails :

| HTML | Résultat |
|------|----------|
| `<p><a href="…" data-button="">Voir la recette</a></p>` | Un bouton |
| `<p data-code="">482 913</p>` | Un code à recopier |
| `<p data-notice="">…</p>`, `data-notice="warning"` | Un encadré, ou un avertissement |
| `<p data-muted="">…</p>` | Un texte secondaire |

Dans l'administration, le bouton « Bouton » de l'éditeur écrit `data-button` pour vous. Il s'active avec l'option [`buttonLink`](../../form-bundle/fr/champs.md) du champ.

## Ajouter un gabarit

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
                description: Logo et texte, sans cadre
                image: images/newsletter.svg      # vignette carrée
```

| Variable | Contenu |
|----------|---------|
| `content` | Votre texte, en HTML |
| `subject` | L'objet |
| `brand` | `name`, `logo`, `logoAlt`, `url` |
| `locale` | Langue de l'email |

- `austral_email_styles` ajoute les styles et dessine les boutons, les codes et les encadrés. Son tableau remplace les styles des éléments cités : `p`, `h1`, `a`, `button`, `code`, `notice`…
- Pour changer la couleur du bouton, donnez `button` **et** `button-cell` : Outlook lit le second.
- Un gabarit nommé `framed`, `centered` ou `letter` remplace celui du bundle. `enabled: false` en retire un.

## Mettre en page un email en PHP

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

$html = $this->layouts->render('framed', $content, 'Votre recette est en ligne', $this->brands->current(), 'fr');
$text = $this->emailHtml->toText($content);     // version texte, avec l'adresse des liens
```

## Donner le logo par le code

Une classe qui implémente `EmailBrandProviderInterface` choisit le nom et le logo, par exemple selon le client :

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
    return new EmailBrand('Mes recettes d\'automne', 'https://www.example.com/images/automne.png');
  }
}
```

La classe suffit. Le premier fournisseur qui répond est utilisé. `null` laisse la place au suivant, puis à la configuration.
