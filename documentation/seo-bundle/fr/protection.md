# Pages protégées

[Sommaire](README.md)

Une adresse est **publique** ou **protégée**. La protection se règle par adresse : une page peut être protégée en français et publique en anglais.

## Qui ouvre une page protégée

| Réglage | Ouverte par |
|---------|-------------|
| Protégée, avec une liste de mots de passe | Les visiteurs qui ont un mot de passe de la liste, et les utilisateurs qui ont le rôle |
| Protégée, sans liste | Les utilisateurs qui ont le rôle seulement |

Le rôle est `ROLE_SEO_PROTECTED_ACCESS`, ou celui de `protection.role`. La commande `austral:admin:roles` le crée, et vous le donnez dans le formulaire d'un groupe. `ROLE_ROOT` ouvre tout.

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    protection:
        role: ROLE_SEO_PROTECTED_ACCESS
        session_ttl: 3600       # durée d'un mot de passe en secondes, 0 : toute la session
```

**Les pages en dessous sont protégées aussi**, avec les mêmes listes. Une page qui a sa propre protection garde ses propres listes. Protéger l'accueil ne protège que l'accueil.

Une page protégée est en `noindex`, sans JSON-LD, absente du sitemap et de la recherche. Sa réponse n'est jamais gardée par un cache partagé.

## Protéger une page

Dans l'administration :

1. **Seo > Liste de mots de passe** : créez une liste et ses mots de passe.
2. Dans le formulaire de la page, partie **Protection** : choisissez « Protégée », puis la liste.

En PHP :

```php
use App\Entity\Austral\SeoBundle\Password;
use App\Entity\Austral\SeoBundle\PasswordList;
use Austral\SeoBundle\Enum\UrlAccess;

$list = (new PasswordList())->setName('Presse');
$list->addPassword((new Password())->setLabel('Printemps')->setPlainPassword($plainPassword));
$entityManager->persist($list);

$urlParameter->setAccess(UrlAccess::Protected)->addPasswordList($list);
$entityManager->flush();
```

- Seule l'empreinte du mot de passe est enregistrée : il ne peut pas être relu.
- Chaque mot de passe se désactive, ou expire avec `setExpiresAt()`. Les visiteurs qui l'utilisaient perdent l'accès à la requête suivante.
- Un mot de passe ouvre toutes les pages qui utilisent sa liste.

## Ce qu'il faut dans l'application

| Besoin | Sans lui |
|--------|----------|
| L'adresse donnée à la requête [avant le contrôleur](pages-et-liens.md#la-page-dune-adresse) | La page s'ouvre à tous |
| `framework.session` | Aucun mot de passe n'est accepté |
| `framework.csrf_protection` | Le formulaire répond 400 |
| Un firewall qui couvre les pages du site | Le rôle n'est pas reconnu |

Le formulaire s'affiche à l'adresse de la page, avec le code 403. Une page sans liste lève une `AccessDeniedException` : le firewall envoie vers la connexion, ou répond 401 ou 403.

### Sur un site en plusieurs langues

Il n'y a rien à régler. La route `/austral-seo/unlock` sert à toutes les langues : après le mot de passe, le visiteur revient sur sa page, dans sa langue.

Une route du même nom avec la langue, `/{_locale}/austral-seo/unlock`, marche aussi.

> Le mot de passe est vérifié sur l'hôte de la page. Une page d'un autre domaine répond 404.

## Changer le formulaire

Copiez le template dans `templates/bundles/AustralSeoBundle/protection/unlock.html.twig` pour lui donner le style du site :

```twig
{% extends 'base.html.twig' %}
{% trans_default_domain 'austral' %}

{% block body %}
  <h1>{{ 'protection.title'|trans }}</h1>
  {% for error in errors %}
    <p role="alert">{{ error|trans }}</p>
  {% endfor %}
  <form method="post" action="{{ action }}">
    <input type="hidden" name="_token" value="{{ csrf_token }}">
    <input type="hidden" name="url_parameter" value="{{ url_parameter.id }}">
    <label for="password">{{ 'protection.fields.password'|trans }}</label>
    <input type="password" id="password" name="password" required>
    <button type="submit">{{ 'protection.actions.unlock'|trans }}</button>
  </form>
{% endblock %}
```

Gardez les noms des trois champs. N'affichez pas le titre de la page : elle est protégée.

## Les tentatives

| Limite | Par défaut | Compte |
|--------|------------|--------|
| `austral_seo_unlock` | 5 par minute | Toutes les tentatives d'une adresse IP |
| `austral_seo_unlock_url` | 20 par minute | Les mots de passe refusés d'une page |

```yaml
# config/packages/rate_limiter.yaml
framework:
    rate_limiter:
        austral_seo_unlock: { policy: sliding_window, limit: 10, interval: '5 minutes' }
```

> Derrière un proxy, remplissez `framework.trusted_proxies`. Sinon tous les visiteurs ont la même adresse IP, et se bloquent entre eux.

## Les fichiers privés

Un champ rendu [privé](../../entity-file-bundle/fr/fichiers-prives.md) suit la protection de la page :

| Fichier privé | Ouvert à |
|---------------|----------|
| D'une entité dont la page est protégée | Ceux qui ouvrent la page |
| D'une entité dont la page est publique | Personne de plus : le rôle d'entity-file-bundle reste nécessaire |
| D'un bloc de contenu, sur une page publique | Tout le monde |
| D'un bloc de contenu, sur une page protégée | Ceux qui ouvrent la page |

- Une page non publiée n'ouvre aucun fichier.
- Un fichier montré par plusieurs objets s'ouvre dès que l'un d'eux l'ouvre.
- Pour dire quel objet montre un fichier, écoutez [`FileOwnerEvent`](../../entity-file-bundle/fr/fichiers-prives.md#fichier-montré-par-un-autre-objet).

> Un champ **public** reste accessible par son adresse, même si la page est protégée.
