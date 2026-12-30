# api-bundle

`austral/api-bundle` donne les contenus du site en JSON : les pages, leurs blocs, leur référencement et leurs images. Vous écrivez l'administration avec Austral, et le site avec Next.js, Nuxt ou un autre outil.

L'API est en lecture seule, et **fermée par défaut** : votre front la lit avec un jeton. Dans l'administration, une page montre ses entrées et permet de les [essayer](explorer.md).

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier appel |
| [Lire les contenus](lire-les-contenus.md) | Développeurs du front | Pages, blocs, menus, redirections, langues, cache, erreurs |
| [Explorer l'API](explorer.md) | Tous | Voir les entrées et les essayer depuis l'administration |
| [Prévisualisation et webhook](previsualisation-et-webhook.md) | Développeurs du front | Lire les brouillons, être prévenu d'un changement |
| [Étendre](etendre.md) | Développeurs PHP | Ajouter vos contenus à l'API |
| [Référence](reference.md) | Tous | Configuration, routes, commandes, services, erreurs fréquentes |

## Installation

```bash
composer require austral/api-bundle
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

La recette Flex écrit la configuration, les routes et l'entité `ApiToken`. La migration crée sa table, `austral_api_token`, qui garde les jetons.

Vous n'avez pas de firewall à ajouter.

## Premier appel

Créez un jeton dans l'administration, module **API > Jetons de l'API**, ou en ligne de commande :

```bash
php bin/console austral:api:token:create "Site" --days=365
```

Il est affiché **une seule fois**. Envoyez-le dans un en-tête :

```bash
curl -H "Authorization: Bearer austral_api_0123…" https://www.example.com/api/v1/pages?url=/recettes
```

```json
{
  "data": {
    "id": "0193…",
    "name": "Recettes",
    "title": "Nos recettes",
    "status": "published",
    "path": "/recettes",
    "url": "https://www.example.com/recettes",
    "seo": {"title": "Recettes - Mon site"}
  }
}
```

Sans jeton, l'API répond 401.

> **Gardez le jeton sur le serveur de votre front**, dans une variable d'environnement, jamais dans le navigateur.

La description complète est à `/api/v1/openapi.json`, au format OpenAPI 3.1, avec le même jeton. Elle peut servir à générer un client TypeScript.

> Les blocs ne sont pas là au départ. C'est normal : [choisissez les composants](lire-les-contenus.md#les-blocs) que l'API donne.

## Ce que chaque bundle ajoute

Le bundle fonctionne seul, avec [vos propres contenus](etendre.md). Les autres le complètent s'ils sont installés :

| Bundle | Ce qui s'ajoute |
|--------|-----------------|
| [website-bundle](../../website-bundle/fr/README.md) | Les pages, leur arbre, les variables du site « Visibles dans l'API » |
| [content-block-bundle](../../content-block-bundle/fr/README.md) | Les blocs d'une page |
| [seo-bundle](../../seo-bundle/fr/README.md) | Le référencement d'une page, les redirections |
| [entity-file-bundle](../../entity-file-bundle/fr/README.md) | Les images et leurs recadrages |
| [domain-bundle](../../domain-bundle/fr/README.md) | Les sites, et un webhook par site |
| [http-bundle](../../http-bundle/fr/README.md) | Une réponse JSON pendant la [maintenance](../../http-bundle/fr/maintenance.md) |
| [admin-bundle](../../admin-bundle/fr/README.md) | Les modules « Explorer l'API » et « Jetons de l'API » |
