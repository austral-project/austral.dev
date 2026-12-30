# Le temps réel

[Sommaire](README.md)

L'administration ouvre une connexion au hub sur chaque page. Vous publiez un message sur un **sujet**, et toutes les pages abonnées le reçoivent.

## Publier

```php
use Austral\NotifyBundle\Mercure\Mercure;

public function __construct(private readonly Mercure $mercure)
{
}

$this->mercure->publish('admin', ['type' => 'hook', 'message' => 'Le site sera en pause à 18 h.']);
```

| Argument | Par défaut | Rôle |
|----------|------------|------|
| `$topics` | | Un sujet, ou une liste |
| `$data` | | Les données, envoyées en JSON |
| `$private` | `true` | Réservé aux abonnés autorisés |
| `$type` | `null` | Type de l'événement. L'administration n'écoute que les messages sans type |

`publish()` envoie tout de suite et ne lève jamais d'erreur. Il renvoie `false` si le message n'est pas parti, avec la cause dans les logs. Pour passer par le worker, utilisez [`Push`](notifications.md) avec un `Update`.

## Les sujets

| Sujet | Pages abonnées |
|-------|----------------|
| `admin` | Toute l'administration |
| `admin/user/<id>` | Toutes les pages d'un administrateur |
| `admin/user/<id>/tab/<onglet>` | Un seul onglet |
| `admin/<module>/<id>` | Le formulaire d'une entité, par exemple `admin/cooking/recipes/12` |

Le bundle ajoute le domaine : `admin` devient `https://www.example.com/admin`. Une adresse complète est gardée telle quelle.

Pour écrire à une personne :

```php
$this->mercure->publish(
  $this->mercure->userTopic(Mercure::CONTEXT_ADMIN, $user->getId()),
  ['type' => 'hook', 'message' => 'Votre export est prêt.'],
);
```

### Abonner une page à votre sujet

Personne n'écoute un sujet que vous inventez. Abonnez d'abord les pages :

```php
<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Austral\HttpBundle\Event\Interfaces\HttpEventInterface;
use Austral\NotifyBundle\EventSubscriber\MercureHttpSubscriber;
use Austral\NotifyBundle\Mercure\Mercure;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

final class RecipeTopicSubscriber implements EventSubscriberInterface
{
  public function __construct(private readonly Mercure $mercure)
  {
  }

  public static function getSubscribedEvents(): array
  {
    return [
      HttpEventInterface::EVENT_AUSTRAL_HTTP_REQUEST => ['onRequest', MercureHttpSubscriber::PRIORITY_REQUEST - 1],
    ];
  }

  public function onRequest(HttpEventInterface $httpEvent): void
  {
    $route = $httpEvent->getKernelEvent()?->getRequest()->attributes->get('_route');
    if (Mercure::CONTEXT_ADMIN === $this->mercure->getContext() && 'austral_admin.module.recipes.list' === $route)
    {
      $this->mercure->subscribe('admin/recipes/list');
    }
  }
}
```

La priorité compte : l'abonnement se fait après le démarrage de Mercure, et avant le contrôleur. Dans un contrôleur, il est trop tard.

Pour une page du site public, écoutez `MercureHttpSubscriber::EVENT_WEBSITE_REQUEST`.

Quand une recette est créée, la liste se met à jour chez tout le monde :

```php
$this->mercure->publish('admin/recipes/list', [
  'type' => 'refresh',
  'url' => 'current',
]);
```

## Ce que l'administration sait faire

| Données | Effet |
|---------|-------|
| `{"type": "refresh", "url": "current"}` | Relit la page et remplace son contenu |
| `{"type": "refresh", "url": "current", "reloadElements": ["#zone"]}` | Remplace seulement les éléments donnés |
| `{"type": "reload", …}` | Pareil, et met à jour le titre et les classes de la page |
| `{"type": "hook", …}` | Appelle [votre JavaScript](#réagir-en-javascript) |
| `{"event": {"name": "recipe::published", "query": "#recipes"}}` | Envoie un événement du DOM aux éléments trouvés |
| `{"events": [{"name": "…", "query": "…", "vars": {}}]}` | Pareil, pour plusieurs |
| `{"type": "deployment", "status": "start"}` ou `"stop"` | [Bandeau de déploiement](administration.md#annoncer-un-déploiement) |
| `{"type": "remove", "tabId": "…", "url": "…"}` | Bandeau « élément supprimé » |

`url` vaut `current` pour la page affichée, ou une adresse du même site. Une autre adresse est ignorée.

Sans `reloadElements`, une saisie en cours est protégée : si la personne a tapé quelque chose dans la page, rien n'est rechargé.

> Avec `reloadElements`, la zone est toujours remplacée, et ce qui y est saisi est perdu. Ne visez pas un formulaire.

### Réagir en JavaScript

Dans [votre script de l'administration](../../admin-bundle/fr/personnaliser.md#ajouter-votre-css-et-votre-javascript) :

```js
import { Hook } from "@austral/design";
import { notify } from "@austral/design/utils/notification";

Hook.register("mercure.event", ({ data }) => {
  if (data.message)
  {
    notify({ text: data.message, status: "success" });
  }
});
```

`mercure.initialise` est appelé avant chaque connexion au hub. Pour couper tout le module, écrivez `Config.disableModule("Mercure")` dans ce même script : il est chargé avant celui de l'administration.

## Qui reçoit

| Message | Reçu par |
|---------|----------|
| Privé (par défaut) | Les pages dont le cookie autorise le sujet |
| Public, `private: false` | Toute personne connectée au hub et abonnée au sujet, même anonyme |

Dans l'administration, le bundle pose ce cookie à chaque page, pour un utilisateur connecté qui a `ROLE_ADMIN_ACCESS`. Il l'efface sur la page de connexion. MercureBundle l'efface à la déconnexion.

> Un sujet comme `admin` est lu par **tous** les administrateurs, quels que soient leurs droits. N'y mettez pas de données réservées : envoyez un identifiant, et laissez la page demander le reste.

### Durée de la connexion

Le cookie dure `mercure.default_cookie_lifetime` secondes, sinon le temps de la session du navigateur. Dans ce second cas, l'autorisation expire après une heure.

Un navigateur n'a qu'un cookie pour tous ses onglets, avec les sujets de la dernière page ouverte. Si la connexion d'un ancien onglet est coupée, il peut perdre ses sujets jusqu'à son rechargement.

## Sur le site public

Deux solutions :

| Besoin | Solution |
|--------|----------|
| Des pages de website-bundle, avec des messages privés ou un visiteur connecté | [Le contexte `website`](#avec-le-contexte-website) |
| Une autre page, ou un message public | [Mercure sans contexte](#sans-contexte) |

### Avec le contexte `website`

```yaml
# config/packages/austral_notify.yaml
austral_notify:
    mercure:
        contexts: [admin, website]
```

Chaque page de website-bundle est alors abonnée au sujet `website`, et reçoit le cookie qui l'autorise. Un visiteur connecté a aussi `website/user/<id>`.

Le bundle ne fournit pas de JavaScript pour le site. Il donne la variable `mercure` à vos templates :

```twig
{% if mercure is defined %}
  <div id="live" data-url="{{ mercure.url }}" hidden></div>
{% endif %}
```

```js
const live = document.querySelector("#live");
if (live)
{
  const source = new EventSource(live.dataset.url, { withCredentials: true });
  source.onmessage = (event) => {
    live.textContent = JSON.parse(event.data).message;
    live.hidden = false;
  };
}
```

```php
$this->mercure->publish(Mercure::CONTEXT_WEBSITE, ['message' => 'Nouvelle recette en ligne !']);
```

> Le cookie est propre à chaque visiteur. Ne mettez jamais ces pages dans un cache partagé (CDN, `s-maxage`).

> Le site et l'administration ont le même cookie sur le même hub. Un administrateur qui visite le site peut perdre les messages de l'administration, si sa connexion est coupée, jusqu'au rechargement de la page.

### Sans contexte

Utilisez directement Mercure, avec des messages publics. Le hub doit accepter les abonnés anonymes.

```php
$this->mercure->publish('https://www.example.com/recettes/12', ['views' => 420], private: false);
```

```twig
<p data-stream="{{ mercure('https://www.example.com/recettes/12') }}"><span data-views></span> vues</p>
```

```js
document.querySelectorAll("[data-stream]").forEach((element) => {
  const source = new EventSource(element.dataset.stream);
  source.onmessage = (event) => {
    element.querySelector("[data-views]").textContent = JSON.parse(event.data).views;
  };
});
```

`mercure()` est une fonction Twig de MercureBundle.

## En cas de problème

| Symptôme | Cause |
|----------|-------|
| Pas de `data-mercure` sur `<body>` | Mercure coupé, contexte absent, ou utilisateur sans `ROLE_ADMIN_ACCESS` |
| `data-mercure` sans `url` | Cookie refusé : hub sur un autre domaine, ou protocole 1.0 sans HTTPS. Voir les logs |
| `publish()` renvoie `false` dans une commande | `austral_notify.mercure.domain` est vide |
| `publish()` renvoie `true`, rien n'arrive | Aucune page n'est abonnée à ce sujet, ou les domaines sont différents |
| Rien ne change après une mise à jour | L'administration n'a pas été reconstruite (`npm run build`) |
