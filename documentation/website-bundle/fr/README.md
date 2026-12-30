# website-bundle

`austral/website-bundle` affiche le site public d'un projet Austral.

Il fournit les pages, en arbre, leur adresse et leur affichage. Il ajoute une bannière, des variables utilisables dans tous les textes, les réseaux sociaux du site et les pages d'erreur.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, première page |
| [Les pages](pages.md) | Tous | Arbre, accueil, modèles, création en PHP, brouillons, copie, suppression |
| [Afficher une page](affichage.md) | Tous | Templates, handler, routes du projet, pages d'erreur |
| [Blocs, bannière et menus](blocs-et-menus.md) | Tous | Zones de contenu, bannière, navigation, sous-pages |
| [Les réglages du site](reglages-du-site.md) | Tous | Variables `%telephone%`, réseaux sociaux |
| [Langues et domaines](langues-et-domaines.md) | Tous | Site en plusieurs langues, plusieurs sites |
| [L'administration](administration.md) | Utilisateurs de l'administration | Modules, formulaires, droits |
| [Étendre](etendre.md) | Développeurs, auteurs de bundles | Vos entités sous une page, leur bannière, plusieurs handlers |
| [Référence](reference.md) | Tous | Configuration, services, routes, événements, erreurs fréquentes |

## Les bundles qui travaillent ensemble

website-bundle assemble plusieurs bundles. Chacun a sa documentation :

| Besoin | Bundle |
|--------|--------|
| Adresses, liens, balises du `<head>`, sitemap, redirections, pages protégées | [seo-bundle](../../seo-bundle/fr/README.md) |
| Contenu des pages, menus, fragments réutilisables | [content-block-bundle](../../content-block-bundle/fr/README.md) |
| Plusieurs sites, un domaine par langue | [domain-bundle](../../domain-bundle/fr/README.md) |
| Interface de gestion | [admin-bundle](../../admin-bundle/fr/README.md) |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4, Doctrine ORM 3

Composer installe les autres bundles Austral, administration comprise. Installez d'abord l'administration en suivant [sa documentation](../../admin-bundle/fr/README.md#installation).

## Installation

### 1. Le bundle

```bash
composer require austral/website-bundle
```

Avec les recettes Austral, Symfony Flex :

- déclare le bundle ;
- crée `config/packages/austral_website.yaml`, avec une bannière sur chaque page ;
- crée sept entités dans `src/Entity/Austral/WebsiteBundle/` et un handler dans `src/Handler/WebsiteHandler.php` ;
- ajoute l'import des routes à la fin de `config/routes.yaml`.

Sans Flex, déclarez le bundle après [ceux dont il dépend](../../seo-bundle/fr/README.md#installation) :

```php
// config/bundles.php
return [
    // ...
    Austral\SeoBundle\AustralSeoBundle::class => ['all' => true],
    Austral\DomainBundle\AustralDomainBundle::class => ['all' => true],
    Austral\ContentBlockBundle\AustralContentBlockBundle::class => ['all' => true],
    Austral\WebsiteBundle\AustralWebsiteBundle::class => ['all' => true],
];
```

Puis écrivez [les entités](#les-entités-sans-flex).

### 2. Les routes

```yaml
# config/routes.yaml, tout à la fin
austral_website:
    resource: '@AustralWebsiteBundle/config/routes.yaml'
```

> **Laissez cet import en dernier**, après toutes vos routes, et jamais dans `config/routes/`. La route `/{slug}` prend tous les chemins restants : une route déclarée après elle ne serait jamais appelée.

### 3. La base de données

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
php bin/console austral:website:hero-banner
php bin/console austral:admin:roles
```

La troisième commande crée le composant de la [bannière](blocs-et-menus.md#la-bannière). La dernière crée les rôles de l'administration.

> Vous venez d'Austral 3.1 ? Lisez d'abord `UPGRADE-4.0.md`, à la racine du bundle.

## Première page

### 1. Donner un template

Le template fourni est vide. Indiquez le vôtre :

```yaml
# config/packages/austral_website.yaml
austral_website:
    templates:
        default: { path: 'website/page.html.twig' }
```

Gardez le reste du fichier créé par Flex.

### 2. L'écrire

```twig
{# templates/base.html.twig #}
<!DOCTYPE html>
<html lang="{{ app.request.locale }}">
  <head>
    <meta charset="UTF-8">
    <twig:Austral:SeoHead />
  </head>
  <body>
    <main>{% block body %}{% endblock %}</main>
  </body>
</html>
```

```twig
{# templates/website/page.html.twig #}
{% extends 'base.html.twig' %}

{% block body %}
  {% set hero %}{{ austral_content_block(currentPage, 'hero') }}{% endset %}
  {{ hero }}
  {% if hero is empty %}<h1>{{ currentPage.refH1OrDefault }}</h1>{% endif %}
  {{ austral_content_block(currentPage) }}
{% endblock %}
```

- `currentPage` est la page demandée.
- La bannière affiche déjà le titre. Le `<h1>` ne sert qu'aux pages sans bannière.
- `austral_content_block()` affiche les blocs saisis dans l'administration.

### 3. Créer les pages

Dans l'administration, ouvrez **Pages**, avec un utilisateur `ROLE_ROOT` :

1. Ajoutez une page « Accueil » et cochez « Est une homepage ».
2. Ajoutez une page « Recettes ». L'accueil est son parent.

Ouvrez `/`, puis `/recettes`.

> La première page est toujours l'accueil, et seul `ROLE_ROOT` peut la créer. Avant elle, toute autre page est refusée, car il lui manque un parent.

Vous pouvez aussi les [créer avec une commande](pages.md#créer-des-pages-en-php).

## Les entités, sans Flex

Les classes du bundle sont abstraites. Écrivez les sept vôtres dans `src/Entity/Austral/WebsiteBundle/` :

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\WebsiteBundle;

use Austral\ContentBlockBundle\Attribute\ContentBlockTarget;
use Austral\WebsiteBundle\Entity\Page as BasePage;
use Austral\WebsiteBundle\Repository\PageRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * @extends BasePage<object>
 */
#[ORM\Table(name: 'austral_website_page')]
#[ORM\Entity(repositoryClass: PageRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ContentBlockTarget(label: 'pages.names.pagesManage.singular', object: true, link: true, orderBy: 'position')]
class Page extends BasePage
{
  public function getTranslateClassname(): string
  {
    return PageTranslate::class;
  }
}
```

Les autres suivent la même forme, sans `#[ContentBlockTarget]` :

| Classe | Table | Repository du bundle | `getTranslateClassname()` |
|--------|-------|----------------------|---------------------------|
| `Page` | `austral_website_page` | `PageRepository` | `PageTranslate` |
| `PageTranslate` | `austral_website_page_translate` | `PageTranslateRepository` | |
| `Config` | `austral_website_config` | `ConfigRepository` | `ConfigTranslate` |
| `ConfigTranslate` | `austral_website_config_translate` | `ConfigTranslateRepository` | |
| `ConfigValueByDomain` | `austral_website_config_value_by_domain` | `ConfigValueByDomainRepository` | |
| `SocialNetwork` | `austral_social_network` | `SocialNetworkRepository` | `SocialNetworkTranslate` |
| `SocialNetworkTranslate` | `austral_social_network_translate` | `SocialNetworkTranslateRepository` | |

Pour d'autres noms de classes, voir la [référence](reference.md#vos-propres-classes-dentités).

## Avant la mise en production

- [ ] Une page de clé `error-404` et une page de clé `error` : [Les pages d'erreur](affichage.md#les-pages-derreur).
- [ ] La liste de contrôle de [seo-bundle](../../seo-bundle/fr/README.md#avant-la-mise-en-production) : environnement, hôtes et proxys de confiance.
- [ ] La politique de sécurité du site, dans [http-bundle](../../http-bundle/fr/securite.md#la-content-security-policy).

## Place dans Austral

```
seo-bundle, domain-bundle, content-block-bundle  ←  website-bundle
```

graphic-items-bundle est facultatif : il ajoute les pictos de sa bibliothèque aux réseaux sociaux.
