# Le worker Messenger

[Sommaire](README.md)

email-bundle et notify-bundle peuvent envoyer leurs messages en arrière-plan, pour ne pas faire attendre la page. Il faut pour cela qu'un worker Symfony tourne :

```bash
php bin/console messenger:consume async
```

Si le worker est arrêté, les messages resteraient bloqués. Ces bundles demandent donc d'abord à tools-bundle **si le worker est actif** : si oui, l'envoi passe par lui ; sinon, il est immédiat.

## Fonctionnement

1. Le worker enregistre un signal dans un cache à son démarrage, puis toutes les 5 secondes environ.
2. Quand il s'arrête normalement, il efface ce signal.
3. S'il est tué brutalement, son signal expire après `ttl` secondes (30 par défaut).

Il n'y a **rien à lancer en plus** du worker. Le suivi s'active dès que `symfony/messenger` est installé.

## Le worker et le site dans deux conteneurs

C'est le cas courant avec Docker. Le cache par défaut, `cache.app`, est un dossier local à chaque conteneur : le site **ne voit jamais** le signal du worker, et tous les envois sont immédiats, sans message d'erreur.

Utilisez un cache partagé par les deux, dans la base de données :

```yaml
# config/packages/austral_tools.yaml
framework:
    cache:
        pools:
            austral.status.cache:
                adapter: cache.adapter.doctrine_dbal

austral_tools:
    status:
        cache_pool: austral.status.cache
```

ou dans Redis :

```yaml
framework:
    cache:
        pools:
            austral.status.cache:
                adapter: cache.adapter.redis
                provider: '%env(REDIS_URL)%'
```

Avec la base de données, la table `cache_items` est créée à la première utilisation, ou ajoutée à vos migrations par `doctrine:migrations:diff`.

## Vérifier que tout fonctionne

```php
use Austral\ToolsBundle\Services\ServicesStatusChecker;

public function __construct(private readonly ServicesStatusChecker $statusChecker)
{
}

// true si le worker est actif
$this->statusChecker->getServiceIsRunByCommand(ServicesStatusChecker::MESSENGER_WORKER);
```

La méthode ne lève jamais d'exception. Si le cache est inaccessible, elle renvoie `false` et l'erreur est écrite dans les logs.

## Cas particuliers

| Situation | Effet | Que faire |
|-----------|-------|-----------|
| Un message dure plus longtemps que `ttl` | Le worker paraît arrêté jusqu'à la fin du message | Augmenter `ttl` |
| Plusieurs workers, l'un s'arrête | Le signal disparaît, puis revient en 5 secondes environ | Rien |
| Le cache est vidé | Le signal revient en 5 secondes environ | Rien |

## Suivre une autre commande

Une commande longue du projet peut signaler sa présence de la même façon :

```php
$this->statusChecker->beat('app:sync');   // à répéter plus souvent que ttl
$this->statusChecker->stop('app:sync');   // à la fin

$this->statusChecker->getServiceIsRunByCommand('app:sync');
```
