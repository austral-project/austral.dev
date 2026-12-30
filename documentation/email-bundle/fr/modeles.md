# Les modèles

[Sommaire](README.md)

Un modèle contient tout ce qui ne vient pas du code :

| Champ | Par langue | Contenu |
|-------|------------|---------|
| Nom | Non | Affiché dans l'administration |
| Clé | Non | Le lien avec le code |
| Activé | Non | Un modèle désactivé n'est pas envoyé |
| Type de contenu | Non | `wysiwyg` ou `template` |
| Gabarit | Non | La [mise en page](#le-gabarit), avec design-bundle |
| Expéditeur | Oui | Une adresse |
| Destinataires, copies, copies cachées | Oui | Des listes d'adresses |
| Adresse de réponse | Oui | Une adresse |
| Objet | Oui | Texte, 255 caractères au plus |
| Contenu, ou chemin du template Twig | Oui | Selon le type |

## La clé

`TemplateEmail::create('recipe-published')` cherche le modèle qui a cette clé. Elle est mise en forme des deux côtés : minuscules, sans accent, tirets à la place des espaces. `Nouvelle recette` devient `nouvelle-recette`. Le caractère `_` est gardé : `recipe_published` et `recipe-published` sont deux clés.

Une clé ne sert qu'à un modèle. Le formulaire refuse une clé déjà prise, même écrite autrement : `Contact` et `contact` sont la même clé. Un modèle dupliqué reçoit une clé libre, comme `contact-2`, et il est désactivé.

> **La base ne le vérifie pas.** Deux modèles créés par votre code peuvent avoir la même clé. **Aucun** email de cette clé ne part alors : la seule trace est une erreur dans les logs. Avant de créer un modèle en PHP, utilisez `isKeynameUsed()`.

Les clés qui commencent par `system-` sont réservées aux [emails système](emails-systeme.md).

## Les variables

Une variable s'écrit `%nom%` dans l'objet, les adresses et le contenu. Son nom contient des lettres sans accent, des chiffres, `_`, `.` et `-`, et commence par une lettre, un chiffre ou `_`.

```
Destinataire : %email%
Objet :        Votre recette %title% est en ligne
Contenu :      Bonjour %name%, …
```

Les valeurs viennent, de la plus forte à la plus faible :

1. du code : [`vars()`, `htmlVars()`, `secretVars()`](envoyer.md#les-valeurs) ;
2. de l'entité de l'email : [`%object.…%`](envoyer.md#lentité-de-lemail) ;
3. de vos fournisseurs de variables, et de la configuration : `defaults.vars`.

- Une variable sans valeur est **retirée** de l'email. Dans un aperçu, elle reste affichée `%nom%`.
- Une valeur n'est jamais relue : si un visiteur s'appelle `%email_to%`, ce texte est affiché tel quel.
- Dans le contenu, les valeurs de texte sont échappées : `<b>` s'affiche, il ne met pas en gras.

> **N'utilisez pas dans une adresse de lien une valeur saisie par un visiteur**, ni dans `href`, `src` ou `style`. L'échappement n'empêche pas un lien `javascript:` ou vers un autre site. Construisez l'adresse complète dans le code, et donnez-la comme variable : `<a href="%recipe_url%">`.

Un caractère encodé dans une adresse, comme `%20` ou `%C3%A9`, n'est pas une variable : `https://example.com/?q=tarte%20aux%20pommes&nom=%name%` ne contient que `%name%`. Ne commencez pas un nom de variable par deux chiffres : `%20ans%` ressemble à un caractère encodé.

### Une variable pour tous les emails

Pour une valeur qui dépend de la requête, comme le nom du site courant, écrivez un fournisseur :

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

La variable s'écrit `%season%` dans tous les modèles. Elle est lue à l'envoi : un email envoyé en arrière-plan garde la valeur de la requête.

Avec domain-bundle, [les coordonnées du site](../../domain-bundle/fr/domaines.md#les-coordonnées) sont données de cette façon, comme `%domain.contact_email%`.

## Les adresses

| Écriture | Résultat |
|----------|----------|
| `contact@example.com` | L'adresse |
| `Les recettes <contact@example.com>` | Avec un nom |
| `%email%` | La valeur de la variable |

Une entrée de la liste donne **une** adresse. Une variable qui vaut `a@example.com, b@example.com` fait échouer l'envoi. Une entrée dont la variable est vide est ignorée ; s'il ne reste aucun destinataire, l'email est en erreur.

## Les langues

La langue de l'email est, dans l'ordre :

1. celle donnée par le code : `->language('en')` ;
2. celle de la requête en cours ;
3. `framework.default_locale`.

Quand le modèle n'a pas cette langue, sa langue de référence est utilisée, normalement la première créée. L'email part donc toujours, sans avertissement.

> Dans une commande ou un worker, il n'y a pas de requête : donnez toujours la langue.

Dans l'administration, les langues se règlent avec `austral_admin.languages.content`. Voir [écrire dans plusieurs langues](administration.md#plusieurs-langues).

## Le gabarit

Avec design-bundle, un texte de type `wysiwyg` est placé dans un gabarit : logo et nom du site, cadre, pied de page. Trois sont fournis, `framed` (cadre), `centered` (centré) et `letter` (lettre), et vous pouvez [ajouter le vôtre](../../design-bundle/fr/emails.md#ajouter-un-gabarit).

- Un nouveau modèle a le gabarit par défaut. « Sans gabarit » envoie votre texte seul.
- Avec le cadre et le centré, l'objet devient le titre de l'email : ne le répétez pas.
- Le logo est celui du site, lu à l'envoi. Un email envoyé en arrière-plan garde celui du site d'où il vient.
- Pour un bouton, écrivez `<a href="%recipe_url%" data-button="">`, ou utilisez le bouton « Bouton » de l'éditeur.

> **Vous mettez à jour un projet ?** Créez la migration de la colonne `layout`. Vos modèles existants restent sans gabarit et partent comme avant. Quand vous en choisissez un, retirez de leur texte le logo et le pied de page.

## Un contenu en Twig

Pour des boucles, des conditions ou un HTML entièrement à vous, choisissez le type `template` et donnez le chemin d'un template du projet. Il écrit **tout** l'email : aucun gabarit n'est ajouté.

```twig
{# templates/email/recipe-published.html.twig #}
{% extends 'email/layout.html.twig' %}

{% block content %}
  <p>Bonjour {{ vars.name }},</p>
  <p>Votre recette « {{ vars['object.title'] }} » est en ligne.</p>
  {% if vars.comment|default %}
    <p>{{ vars.comment }}</p>
  {% endif %}
  {{ html_vars.ingredients|default('')|raw }}
{% endblock %}
```

| Variable Twig | Contenu |
|---------------|---------|
| `vars` | Les valeurs de texte : code, entité, configuration, secrets |
| `html_vars` | Les valeurs de `htmlVars()` |

- Le chemin finit par `.html.twig` et commence par un dossier de `template_paths`, `email/` par défaut. Il ne contient pas `..`.
- Un nom avec un point se lit avec des crochets : `vars['object.title']`.
- `%nom%` n'est **pas** remplacé dans le rendu de Twig. Il l'est toujours dans l'objet et les adresses.
- Le chemin est propre à chaque langue. Le filtre `trans` utilise la langue de la requête ou du processus, pas celle de l'email : précisez-la, `{{ 'hello'|trans({}, 'email', 'en') }}`, ou écrivez un template par langue.

> En mode strict (`strict_variables`, actif avec `debug`), une variable absente met l'email en erreur. Utilisez `|default` pour les valeurs facultatives.

## Des liens et des images en adresses complètes

Un email n'a pas de site : `/recettes/12` n'y mène nulle part. Le bundle ne change pas les adresses. Un listener peut les compléter :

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

`SITE_URL` est une variable d'environnement de votre projet, comme `https://example.com`.

L'événement passe pour chaque email envoyé et chaque aperçu. `getKeyname()` donne la clé du modèle, `getVars()` les valeurs de texte sans les secrets, `isPreview()` dit s'il s'agit d'un aperçu.

## Créer un modèle en PHP

Utile pour livrer les modèles avec le projet, depuis une commande ou une fixture :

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
    $template->setName('Recette publiée')
      ->setKeyname('recipe-published')
      ->setIsEnabled(true);
    $this->write($template->getTranslateCurrent(), 'Votre recette est en ligne', '<p>Bonjour %name%,</p><p>%title% est en ligne.</p>');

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

Pour un contenu en Twig : `$template->setType(EmailTemplateInterface::TYPE_TEMPLATE)` et `$translate->setTemplatePath('email/recipe-published.html.twig')`. Pour un gabarit : `$template->setLayout('framed')`.

Les traductions suivent les règles d'[entity-translate-bundle](../../entity-translate-bundle/fr/modifier.md).

## Les modèles créés tout seuls

Avec `create_not_exist: true`, une clé inconnue crée son modèle au premier envoi : désactivé, avec la clé comme nom et comme objet, sans contenu, et les adresses de `defaults`. Il faut `defaults.from`, sinon rien n'est créé.

Une fois tous vos modèles livrés, `create_not_exist: false` évite de créer un modèle pour une faute de frappe.
