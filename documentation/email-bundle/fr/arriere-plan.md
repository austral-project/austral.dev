# Envoyer en arrière-plan

[Sommaire](README.md)

Un serveur d'emails peut mettre plusieurs secondes à répondre. Avec Messenger, la page n'attend pas : l'email est mis en file, un worker l'envoie.

## Mettre en place

### 1. Installer Messenger

```bash
composer require symfony/messenger symfony/doctrine-messenger
```

`symfony/doctrine-messenger` range la file dans la base de données. Tout autre transport de Symfony convient.

### 2. Diriger les emails vers la file

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
        routing:
            'Austral\EmailBundle\Message\EmailSenderMessage': async
```

Sans cette ligne de `routing`, le message est traité tout de suite, dans la page.

### 3. Lancer le worker

```bash
php bin/console messenger:consume async
```

En production, gardez cette commande active avec Supervisor, systemd ou un conteneur dédié.

> **Le site et le worker sont dans deux conteneurs ?** Le site ne voit pas le worker tant qu'ils ne partagent pas un cache, et tous les envois restent immédiats. Le réglage est dans [Le worker Messenger](../../tools-bundle/fr/worker-messenger.md#le-worker-et-le-site-dans-deux-conteneurs) de tools-bundle.

## Quand un email passe par la file

Il faut les quatre conditions :

| Condition | Sinon |
|-----------|-------|
| L'envoi est asynchrone : argument `async`, ou `austral_email.async` (`true` par défaut) | Envoi immédiat |
| Messenger est installé | Envoi immédiat |
| Un worker `messenger:consume` tourne | Envoi immédiat |
| L'email n'a pas de [valeur secrète](envoyer.md#un-mot-de-passe-un-jeton-un-lien-secret) | Envoi immédiat |

Si la mise en file échoue, l'email est aussi envoyé tout de suite, avec une ligne `warning` dans les logs. Aucun email n'attend donc un worker arrêté, sauf ceux mis en file juste avant son arrêt.

## Ce que fait le worker

La file contient la clé du modèle, la langue, les valeurs, la classe et l'identifiant de l'entité, et le chemin des pièces jointes. Le worker relit le modèle et l'entité **au moment de l'envoi** :

- un modèle modifié entre-temps est envoyé dans sa nouvelle version ;
- un modèle désactivé ou supprimé entre-temps n'est pas envoyé, et l'historique le dit ;
- une entité supprimée ne donne plus de variables.

> Les valeurs de `vars()` et `htmlVars()` sont écrites en clair dans la file jusqu'à l'envoi, même quand l'historique est anonymisé.

## Quand l'envoi échoue

L'erreur est écrite dans l'historique et dans les logs. La suite dépend de l'erreur :

| Erreur | Suite |
|--------|-------|
| Serveur d'emails en panne, connexion coupée, refus temporaire (code 4xx) | Messenger relance l'envoi |
| Modèle absent ou désactivé, adresse incorrecte, pièce jointe absente, refus du serveur (code 5xx) | Erreur définitive, pas de relance |

Réglez les relances selon la durée d'une panne, et gardez les échecs :

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        failure_transport: failed
        transports:
            async:
                dsn: '%env(MESSENGER_TRANSPORT_DSN)%'
                retry_strategy: { max_retries: 5, delay: 60000, multiplier: 3 }
            failed: 'doctrine://default?queue_name=failed'
```

Ici, les cinq relances s'étalent sur environ deux heures. L'email va ensuite dans la file `failed` : `php bin/console messenger:failed:retry` le relance.

Chaque essai ajoute une ligne au journal de l'email. Après une relance réussie, son statut est « Envoyé ».

Un message reçu deux fois, par exemple après l'arrêt brutal du worker, n'est pas envoyé deux fois : l'historique dit que l'email est parti. Sans historique (`enabled: false`), cette protection n'existe pas.

> Si la connexion coupe juste après l'envoi, avant la réponse du serveur, personne ne peut savoir si l'email est parti. Il est relancé, et peut arriver en double.

## Et la file de Symfony Mailer ?

Symfony peut aussi mettre lui-même les emails en file, avec cette ligne :

```yaml
routing:
    Symfony\Component\Mailer\Messenger\SendEmailMessage: async
```

Avec email-bundle, retirez-la, sauf si d'autres emails du projet en ont besoin :

- l'historique indique « Envoyé » alors que l'email attend encore ;
- un échec du serveur n'arrive pas dans l'historique ;
- le contenu final est écrit dans la file, sauf pour les emails avec `secretVars()`, qui partent tout de suite.

## Vérifier

- `php bin/console debug:messenger` liste `Austral\EmailBundle\Message\EmailSenderMessage`.
- Dans l'administration, la page de configuration indique si l'envoi asynchrone est actif et si le worker est vu.
- Dans l'historique, un email en file a le statut « Créé », puis « Envoyé ».
