# notify-bundle

`austral/notify-bundle` prévient les personnes : par email, SMS ou message de chat, et en direct dans les pages déjà ouvertes de l'administration.

Il rassemble deux outils :

| Outil | Rôle | Service |
|-------|------|---------|
| **Push** | Envoyer des notifications, tout de suite ou en arrière-plan | `Notification\Push` |
| **Mercure** | Envoyer un message aux pages ouvertes, sans recharger | `Mercure\Mercure` |

[Mercure](https://mercure.rocks) est un petit serveur, le **hub**. Le navigateur s'y connecte et reçoit les messages que votre application publie.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, première notification |
| [Envoyer des notifications](notifications.md) | Tous | Email, SMS, chat, arrière-plan, nouveau canal |
| [Le temps réel](temps-reel.md) | Développeurs | Publier dans les pages ouvertes, sujets, JavaScript |
| [Administration et déploiements](administration.md) | Projets avec admin-bundle | Plusieurs personnes sur une fiche, suppression, bandeau de déploiement |
| [Référence](reference.md) | Tous | Configuration, services, routes, textes |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Un hub Mercure, sauf avec `mercure.enabled: false`
- Selon les besoins :

| Paquet | Pour |
|--------|------|
| Un transport de symfony/notifier | Les SMS et les messages de chat |
| [email-bundle](../../email-bundle/fr/README.md) | Les emails d'Austral |
| symfony/messenger | L'envoi en arrière-plan |
| [admin-bundle](../../admin-bundle/fr/README.md) | Le temps réel de l'administration |
| symfony/http-client | Le hub, et la liste des personnes présentes |

## Installation

```bash
composer require austral/notify-bundle
```

La recette Symfony Flex d'Austral enregistre le bundle, copie sa configuration et ses routes, et ajoute `AUSTRAL_NOTIFY_DEPLOYMENT_KEY` à `.env`.

Sans Symfony Flex, déclarez les bundles dans `config/bundles.php` :

```php
return [
    // ...
    Symfony\Bundle\MercureBundle\MercureBundle::class => ['all' => true],
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
    Austral\HttpBundle\AustralHttpBundle::class => ['all' => true],
    Austral\NotifyBundle\AustralNotifyBundle::class => ['all' => true],
];
```

et importez les routes :

```yaml
# config/routes/austral_notify.yaml
austral_notify:
    resource: '@AustralNotifyBundle/config/routes.yaml'
```

### Déclarer le hub

```yaml
# config/packages/mercure.yaml
mercure:
    hubs:
        default:
            url: '%env(MERCURE_URL)%'                 # adresse vue par PHP
            public_url: '%env(MERCURE_PUBLIC_URL)%'   # adresse vue par le navigateur
            protocol_version: '0.x'
            jwt:
                secret: '%env(MERCURE_JWT_SECRET)%'
                publish: ['*']
```

`protocol_version` doit correspondre à votre hub. La valeur par défaut est `1.0`. Elle demande une adresse publique en HTTPS, et trois valeurs en plus :

```yaml
            protocol_version: '1.0'
            jwt:
                secret: '%env(MERCURE_JWT_SECRET)%'
                publish: ['*']
                claims:
                    iss: https://www.example.com   # le site qui signe
                    sub: mon-site                  # l'application
                    client_id: mon-site
```

> L'adresse publique du hub doit être sur le domaine du site, ou un de ses sous-domaines. Sinon le navigateur refuse le cookie d'accès, et la page n'a pas de temps réel.

### Fixer le domaine

```yaml
# config/packages/austral_notify.yaml
austral_notify:
    mercure:
        domain: www.example.com
```

Ce nom, sans `https://`, sert à construire les [sujets](temps-reel.md#les-sujets). Sans lui, le bundle prend le domaine de la requête : une commande ou un worker ne peut alors rien publier.

### Avec admin-bundle

Reconstruisez l'administration, le bundle y ajoute ses scripts :

```bash
npm run build
```

Il n'y a rien à changer dans `webpack.config.mjs`.

## Première notification

Prévenir l'équipe et l'auteur quand une recette est publiée.

### 1. Choisir les transports

```yaml
# config/packages/notifier.yaml
framework:
    notifier:
        chatter_transports:
            slack: '%env(SLACK_DSN)%'
        texter_transports:
            sms: '%env(SMS_DSN)%'
```

Chaque service (Slack, Teams, OVH…) a son paquet, à installer : voir la documentation de Symfony Notifier.

### 2. Envoyer

```php
<?php

declare(strict_types=1);

namespace App\Recipe;

use App\Entity\Recipe;
use Austral\NotifyBundle\Notification\Push;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Message\SmsMessage;

final class RecipePublisher
{
  public function __construct(private readonly Push $push)
  {
  }

  public function notify(Recipe $recipe, string $phone): bool
  {
    return $this->push
      ->add(new ChatMessage("Nouvelle recette : {$recipe->getTitle()}"))
      ->add(new SmsMessage($phone, 'Votre recette est en ligne.'))
      ->push();
  }
}
```

`add()` prépare, `push()` envoie tout.

## Place dans Austral

```
http-bundle, tools-bundle  ←  notify-bundle  →  email-bundle, admin-bundle (facultatifs)
```
