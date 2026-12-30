# http-bundle

`austral/http-bundle` s'occupe de ce qui entoure chaque page d'un site Austral : les en-têtes de sécurité, la langue de la requête, la compression et la page de maintenance.

Il sert aussi de base à admin-bundle et à website-bundle, qui préparent leurs pages avec ses événements.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, configuration générale |
| [La sécurité des pages](securite.md) | Tous, mise en production | En-têtes, Content Security Policy, scripts et styles dans la page |
| [La maintenance](maintenance.md) | Tous, mise en production | Fermer le site aux visiteurs ou à tous, page d'attente |
| [Les événements HTTP](evenements.md) | Développeurs avancés | Préparer une famille de pages comme le font l'admin et le site |
| [Référence](reference.md) | Tous | Configuration complète, services, événements |

**Pour créer un site**, lisez surtout la page sur la sécurité : un script écrit directement dans un template peut être bloqué par le navigateur.

## Prérequis

- PHP 8.4 ou plus, avec l'extension `zlib`
- Symfony 7.4
- `APP_SECRET` renseigné

## Installation

```bash
composer require austral/http-bundle
```

Avec les recettes Austral, Symfony Flex crée la configuration et la route. Sinon, déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\HttpBundle\AustralHttpBundle::class => ['all' => true],
];
```

## Ce qui est actif dès l'installation

| Fonction | Par défaut |
|----------|------------|
| En-têtes de sécurité | Actifs sur toutes les pages |
| Langue par défaut | Celle de Symfony |
| Compression des pages de l'admin et du site | Active |
| Content Security Policy | Éteinte. La recette Austral l'active en mode observation |
| Maintenance | Éteinte |

## La langue par défaut

```yaml
# config/packages/austral_http.yaml
austral_http:
    default_language: fr
    languages: [fr, en]
```

La langue d'une page est choisie ainsi :

1. `_locale` dans la route, par exemple `/{_locale}/contact` ;
2. sinon, `default_language` ;
3. sinon, la langue par défaut de Symfony (`framework.default_locale`).

Dans la plupart des projets, il n'y a donc rien à régler ici.

Les [entités traduites](../../entity-translate-bundle/fr/lire.md) et les traductions de Symfony suivent cette langue.

## L'environnement du site

La recette Austral ajoute une variable dans le fichier `.env` :

```bash
AUSTRAL_HTTP_ENV=prod
```

> **Changez-la partout ailleurs qu'en production**, dans `.env.local` : `preprod`, `local`… Avec `prod`, le fichier `robots.txt` de seo-bundle laisse les moteurs de recherche indexer le site.

Sans la recette :

```yaml
austral_http:
    env:
        current: '%env(AUSTRAL_HTTP_ENV)%'    # prod si la clé est absente
        list: [prod, preprod, local]
```

`list` donne les environnements proposés dans la fiche d'un domaine (domain-bundle).

Ce réglage est différent de `APP_ENV`, qui vaut souvent `prod` aussi en préproduction.

## La compression

Les pages de l'admin et du site sont compressées (gzip ou deflate) quand le navigateur l'accepte :

```yaml
austral_http:
    compression_gzip:
        default: true
        admin: true       # pages de l'administration ; default si absent
        website: true     # pages du site ; default si absent
```

- Seules les pages qui passent par les [événements HTTP](evenements.md) sont concernées. Vos autres routes ne sont pas compressées par le bundle.
- Si nginx, Apache ou un CDN compresse déjà, mettez `false` : c'est leur travail, et ils le font aussi pour le CSS et le JavaScript.

## Requêtes JSON

Quand une requête a le type `application/json` et contient un objet, ses valeurs sont lisibles comme celles d'un formulaire :

```php
// corps : {"email": "a@exemple.fr"}
$request->request->get('email');   // a@exemple.fr
```

Une liste, une simple valeur ou un JSON invalide sont ignorés, sans erreur.

## Place dans Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  http-bundle  ←  admin-bundle, website-bundle, seo-bundle, domain-bundle…
```

Les sites à plusieurs domaines sont gérés par domain-bundle.
