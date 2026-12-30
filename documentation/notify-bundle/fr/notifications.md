# Envoyer des notifications

[Sommaire](README.md)

`Push` reçoit des objets et trouve seul le bon canal :

| Objet | Canal | Envoyé par |
|-------|-------|------------|
| `TemplateEmail` | `email` | email-bundle |
| `SmsMessage` | `sms` | `texter_transports` |
| `ChatMessage` | `chat` | `chatter_transports` |
| `Notification` | `notification` | Le notifier de Symfony, sur un ou plusieurs canaux |
| `Update` | `mercure` | Le hub Mercure |

`TemplateEmail` vient d'email-bundle, `Update` de `Symfony\Component\Mercure`, les autres de `Symfony\Component\Notifier`.

## Les exemples

```php
use Austral\EmailBundle\Model\TemplateEmail;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\Recipient;

$this->push
  ->add(TemplateEmail::create('recipe-published')->object($recipe))
  ->add(new SmsMessage('+33600000000', 'Votre recette est en ligne.'))
  ->add((new ChatMessage('Nouvelle recette'))->transport('slack'))
  ->add(new Notification('Nouvelle recette', ['email', 'sms']), new Recipient('chef@example.com', '+33600000000'))
  ->add(new Update('admin/recipes/list', json_encode(['type' => 'hook', 'recipe' => 12], \JSON_THROW_ON_ERROR)))
  ->push();
```

- Seule une `Notification` a des destinataires, donnés après elle. Pour les autres objets, ils sont ignorés.
- Un `Update` est **toujours privé** : voir [qui reçoit un message](temps-reel.md#qui-reçoit).
- Les emails ont leur propre page : [Envoyer un email](../../email-bundle/fr/envoyer.md).

## Les erreurs

| Moment | Ce qui se passe |
|--------|-----------------|
| `add()` sans canal possible (pas de transport, Mercure coupé, email-bundle absent) | `InvalidArgumentException` |
| `push()` n'arrive pas à envoyer | Ne lève rien, renvoie `false`, écrit dans les logs. Les autres notifications partent |
| Rien à envoyer | `push()` renvoie `true` |

Les logs contiennent le canal et la classe de l'erreur. Ils ne contiennent pas son message, qui peut révéler une adresse ou un numéro.

`push()` oublie les notifications, même en cas d'échec. Celles qui sont ajoutées sans `push()` sont perdues à la fin de la requête.

## Envoyer en arrière-plan

Un SMS peut prendre plusieurs secondes. Avec Messenger, la page n'attend pas.

### 1. Diriger le message

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
        routing:
            'Austral\NotifyBundle\Message\PushMessage': async
            'Austral\EmailBundle\Message\EmailSenderMessage': async   # avec email-bundle
```

Sans la première ligne de `routing`, l'envoi se fait dans la page. La seconde permet les [nouveaux essais d'un email](#si-lenvoi-échoue).

### 2. Lancer le worker

```bash
php bin/console messenger:consume async
```

### Quand l'envoi est-il immédiat ?

| Condition | Envoi |
|-----------|-------|
| `push(async: false)` | Immédiat |
| `austral_notify.async: false` et `push()` sans argument | Immédiat |
| Aucun worker actif | Immédiat |
| La mise en file échoue | Immédiat, avec un `warning` dans les logs |
| Sinon | En file, dans un seul message |

> **Le site et le worker sont dans deux conteneurs ?** Le site ne voit pas le worker tant qu'ils ne partagent pas un cache : tout part immédiatement, sans erreur. Voir [le réglage](../../tools-bundle/fr/worker-messenger.md#le-worker-et-le-site-dans-deux-conteneurs).

Certains objets partent toujours immédiatement, car ils ne se mettent pas en file :

- un email avec `secretVars()` ;
- un SMS ou un message de chat avec des options, ou créé depuis une `Notification` ;
- une `Notification` avec une exception, ou avec des destinataires d'une autre classe que `Recipient` ;
- un objet d'une classe qui étend `SmsMessage`, `ChatMessage` ou `Notification`.

### Si l'envoi échoue

Pour un envoi en file, `push()` renvoie `true` dès la mise en file. Ensuite :

| Objet | Échec dans le worker |
|-------|----------------------|
| `TemplateEmail` | Messenger réessaie cet email seul, selon votre `retry_strategy`. Il n'est envoyé qu'une fois |
| Les autres | Écrit dans les logs, **sans nouvel essai** : le message n'est pas gardé |

Un email n'est réessayé que si le serveur d'envoi est en panne, et si `EmailSenderMessage` est dirigé vers une file. Une adresse fausse ou un template en erreur ne sont pas réessayés.

## Ajouter un canal

> Section destinée aux auteurs de bundles et aux projets qui utilisent un autre service d'envoi.

L'objet à envoyer :

```php
<?php

declare(strict_types=1);

namespace App\Notify;

final readonly class WebhookCall
{
  public function __construct(public string $url, public string $body)
  {
  }
}
```

Son canal :

```php
<?php

declare(strict_types=1);

namespace App\Notify;

use Austral\NotifyBundle\Channel\PushChannelInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[AutoconfigureTag('austral.notify.channel')]
final class WebhookChannel implements PushChannelInterface
{
  public function __construct(private readonly HttpClientInterface $httpClient)
  {
  }

  public function getName(): string
  {
    return 'webhook';
  }

  public function supports(object $notification): bool
  {
    return $notification instanceof WebhookCall;
  }

  public function send(object $notification, array $recipients): bool
  {
    if (!$notification instanceof WebhookCall)
    {
      return false;
    }
    $response = $this->httpClient->request('POST', $notification->url, ['body' => $notification->body]);

    return 300 > $response->getStatusCode();
  }

  public function normalize(object $notification, array $recipients): ?array
  {
    return $notification instanceof WebhookCall ? ['url' => $notification->url, 'body' => $notification->body] : null;
  }

  public function denormalize(array $payload): array
  {
    if (!\is_string($payload['url'] ?? null) || !\is_string($payload['body'] ?? null))
    {
      throw new \InvalidArgumentException('Un webhook a besoin de "url" et de "body".');
    }

    return [new WebhookCall($payload['url'], $payload['body']), []];
  }
}
```

| Méthode | Rôle |
|---------|------|
| `getName()` | Nom unique, écrit dans la file |
| `supports()` | Le premier canal qui répond `true` est choisi |
| `send()` | Envoie. Peut lever une exception, `Push` l'écrit dans les logs |
| `normalize()` | Données pour la file : textes, nombres et tableaux seulement. `null` : envoi immédiat |
| `denormalize()` | Recrée l'objet et ses destinataires dans le worker |

N'écrivez jamais une entité dans `normalize()` : gardez son identifiant.
