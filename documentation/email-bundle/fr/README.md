# email-bundle

`austral/email-bundle` envoie les emails de votre site à partir de modèles enregistrés en base. Le code donne les valeurs ; les textes, l'objet et les adresses se modifient sans toucher au code.

- Un modèle par email, avec un texte par langue et un gabarit : logo, cadre, bouton.
- Des variables, écrites `%nom%` dans le modèle.
- Un envoi immédiat, ou en arrière-plan avec Messenger.
- Un historique de chaque email.
- Avec admin-bundle : l'écriture des modèles, un aperçu pendant la saisie, un envoi de test, la lecture de l'historique et les textes des emails de l'administration.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier email |
| [Les modèles](modeles.md) | Tous | Adresses, variables, langues, template Twig, création en PHP |
| [Envoyer un email](envoyer.md) | Développeurs | Valeurs, entité, HTML, secrets, pièces jointes, résultat |
| [Envoyer en arrière-plan](arriere-plan.md) | Développeurs | Messenger, worker, échecs |
| [L'historique](historique.md) | Tous | Statuts, anonymisation, renvoi, purge |
| [Dans l'administration](administration.md) | Tous | Écrire, voir et tester un modèle, droits |
| [Les emails système](emails-systeme.md) | Tous | Changer les emails de sécurité de l'administration |
| [Référence](reference.md) | Tous | Configuration, services, événements, tables, textes |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4, avec `symfony/mailer` et une variable `MAILER_DSN`
- Doctrine ORM 3, avec [entity-bundle](../../entity-bundle/fr/README.md) et [entity-translate-bundle](../../entity-translate-bundle/fr/README.md)
- Au choix : `symfony/messenger` pour l'envoi en arrière-plan, admin-bundle pour l'administration, design-bundle pour les [gabarits](modeles.md#le-gabarit)

## Installation

```bash
composer require austral/email-bundle
```

Avec Symfony Flex et les recipes d'Austral, le bundle est déclaré, `config/packages/austral_email.yaml` et les trois entités sont copiés. Créez ensuite les tables :

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

<details>
<summary>Sans les recipes</summary>

Déclarez les bundles dans `config/bundles.php` :

```php
return [
    // ...
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
    Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
    Austral\EntityTranslateBundle\AustralEntityTranslateBundle::class => ['all' => true],
    Austral\EmailBundle\AustralEmailBundle::class => ['all' => true],
];
```

Copiez les trois fichiers de `vendor/austral/email-bundle/src/Skeleton/Entity/` dans `src/Entity/Austral/EmailBundle/` : `EmailTemplate.php`, `EmailTemplateTranslate.php` et `EmailHistory.php`. Leur namespace est déjà `App\Entity\Austral\EmailBundle`.

Pour les ranger ailleurs, indiquez leurs classes dans [`entities`](reference.md#configuration).

</details>

## Premier email

Prévenir l'auteur d'une recette quand elle est publiée.

### 1. L'adresse d'envoi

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

Les valeurs de `vars` sont données à **tous** les emails. `from: email_from` désigne la variable `%email_from%`. Vous pouvez aussi écrire une adresse directement.

### 2. L'envoi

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

`recipe-published` est la **clé** du modèle.

### 3. Le modèle

Appelez `published()` une première fois. Le modèle n'existe pas encore : le bundle le crée, **désactivé**, et n'envoie rien. `send()` retourne `false`.

Dans l'administration, ouvrez ce modèle, puis :

1. mettez `%email%` comme destinataire ;
2. écrivez l'objet : `Votre recette est en ligne` ;
3. écrivez le contenu : `Bonjour %name%, votre recette %title% est publiée.` ;
4. activez le modèle.

Les emails suivants partent. Les variables données par le code sont déjà listées à droite du formulaire.

Sans administration, ou pour livrer les modèles avec le projet, [créez-les en PHP](modeles.md#créer-un-modèle-en-php).

## Un email ne part pas

`send()` ne lève pas d'exception. Regardez, dans l'ordre :

1. l'[historique](historique.md#les-statuts) de l'email ;
2. les logs de Symfony.

| Cause | Trace |
|-------|-------|
| Modèle désactivé | Historique : `disabled` |
| Modèle inconnu, sans `defaults.from` ou avec `create_not_exist: false` | Log `warning`, rien dans l'historique |
| Deux modèles ont la même clé | Log `error`, rien dans l'historique : voir [la clé](modeles.md#la-clé) |
| Pas d'expéditeur, pas de destinataire, adresse incorrecte, pièce jointe absente, serveur en panne | Historique et log : `error`, avec le message |

## Place dans Austral

```
entity-bundle, entity-translate-bundle, tools-bundle  ←  email-bundle  ←  notify-bundle
```

admin-bundle et design-bundle sont facultatifs : avec le premier, email-bundle ajoute ses pages ; avec le second, les emails ont un gabarit.
