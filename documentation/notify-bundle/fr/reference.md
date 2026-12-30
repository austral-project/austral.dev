# Référence

[Sommaire](README.md)

## Configuration complète

```yaml
# config/packages/austral_notify.yaml
austral_notify:
    async: true                 # file d'attente si un worker est actif
    mercure:
        enabled: true
        domain: ~               # domaine des sujets ; ~ : celui de la requête
        contexts: [ admin ]     # admin, website
        subscriptions: false    # true si le hub a l'option "subscriptions"
    deployment:
        cache_pool: cache.app
        max_duration: 3600      # secondes, 1 au moins
        contexts: [ admin ]     # pages qui reçoivent le bandeau
```

- Chaque contexte de `deployment.contexts` doit aussi être dans `mercure.contexts`. Sinon la configuration est refusée.
- `website` ajoute Mercure aux [pages du site public](temps-reel.md#sur-le-site-public).
- Avec `mercure.enabled: false`, aucun hub n'est nécessaire.
- Sans `domain`, limitez les domaines acceptés avec `framework.trusted_hosts`.

Chaque valeur est aussi un paramètre du conteneur, comme `austral_notify.mercure.domain`, sauf `deployment.cache_pool`.

| Variable d'environnement | Rôle |
|--------------------------|------|
| `AUSTRAL_NOTIFY_DEPLOYMENT_KEY` | Clé des routes de déploiement, 32 caractères au moins |

## Services

| Alias public | Classe (`Austral\NotifyBundle\…`) |
|--------------|-----------------------------------|
| `austral.notify.push` | `Notification\Push` |
| `austral.notify.mercure` | `Mercure\Mercure` |

Les classes s'injectent aussi dans un constructeur.

### Push

| Méthode | Rôle |
|---------|------|
| `add($notification, ...$recipients)` | Ajoute une notification |
| `push($async = null)` | Envoie tout ; `null` suit `austral_notify.async` |
| `count()` | Notifications en attente |
| `isMessengerEnabled()`, `isWorkerRunning()` | État de l'envoi en arrière-plan |

### Mercure

| Méthode | Rôle |
|---------|------|
| `publish($topics, $data, $private = true, $type = null)` | [Publie](temps-reel.md#publier) |
| `topic($topic)` | Adresse complète d'un sujet. Lève une `LogicException` sans domaine ni requête |
| `userTopic($context, $userId)`, `tabTopic($context, $userId, $tabId)` | Sujets d'un utilisateur, d'un onglet |
| `subscribe(...$topics)`, `getTopics()` | Sujets de la page en cours |
| `watchSubscriptions($topic)` | Suit aussi les arrivées et départs sur un sujet |
| `subscriptions($topic)` | Personnes présentes sur un sujet, liste vide en cas d'erreur |
| `getContext()`, `getTabId()` | Contexte et onglet de la requête, ou `null` |
| `isEnabled()`, `isContextEnabled($context)`, `isSubscriptionsEnabled()`, `getContexts()` | Lire la configuration |
| `getHub()` | Hub de Symfony. Lève une `LogicException` si l'application n'en a pas |

Contextes : `Mercure::CONTEXT_ADMIN`, `Mercure::CONTEXT_WEBSITE`. Le bundle utilise toujours le hub par défaut.

### Tag

| Tag | Rôle |
|-----|------|
| `austral.notify.channel` | [Un canal d'envoi](notifications.md#ajouter-un-canal), `Channel\PushChannelInterface` |

## Routes

| Route | Adresse |
|-------|---------|
| `austral_notify_deployment_start` | `POST /_austral/notify/deployment/start` |
| `austral_notify_deployment_stop` | `POST /_austral/notify/deployment/stop` |

En-tête : `X-Austral-Deployment-Key`. Voir [les déploiements](administration.md#annoncer-un-déploiement).

## Dans la page

Dans l'administration, `body[data-mercure]` contient, en JSON :

| Clé | Contenu |
|-----|---------|
| `url` | Adresse de connexion au hub, avec les sujets |
| `tabId` | Identifiant de l'onglet |
| `user` | Identifiant de l'utilisateur |
| `deployment` | `true` pendant un déploiement |
| `messages` | Textes des bandeaux |
| `presence`, `presenceTemplate` | Personnes présentes, avec `subscriptions: true` |

Sur le site public, la variable Twig `mercure` contient seulement `url`, `tabId` et `user`.

L'identifiant de l'onglet voyage dans l'en-tête `austral-tab-uuid`, à la requête et à la réponse.

### JavaScript

| Nom | Type | Moment |
|-----|------|--------|
| `mercure.initialise` | Hook, reçoit `{ module }` | Avant la connexion au hub |
| `mercure.event` | Hook, reçoit `{ module, data }` | Message de type `hook` |
| `mercure::initialise` | Événement du DOM à envoyer | Ouvre à nouveau la connexion |

### Événements du site public

Pour abonner une page du site à un sujet, `MercureHttpSubscriber` a la constante `EVENT_WEBSITE_REQUEST` (`austral.event.http.website.request`).

## Messenger

| Message | Handler |
|---------|---------|
| `Message\PushMessage` | `Message\PushMessageHandler` |

Le handler n'échoue jamais : une erreur est écrite dans les logs et la suite est envoyée. Un email passe par la file d'email-bundle (`EmailSenderMessage`), qui le [réessaie](notifications.md#si-lenvoi-échoue).

## Textes à traduire

Domaine `austral`, fournis en français et en anglais :

| Clé | Usage |
|-----|-------|
| `notify.deployment.start`, `notify.deployment.stop` | Bandeau de déploiement |
| `notify.remove.message`, `notify.remove.back` | Fiche supprimée |
| `notify.banner.close` | Bouton de fermeture |
| `notify.multi_user.title`, `.open`, `.close`, `.count`, `.unknown` | Personnes présentes |
| `notify.configuration.*`, `configuration.categories.notify`, `configuration.descriptions.notify` | Page de configuration |

Le bundle n'a ni commande, ni événement PHP, ni fonction Twig.
