# Référence

[Sommaire](README.md)

## Configuration

Toutes les clés, avec leurs valeurs par défaut :

```yaml
# config/packages/austral_website.yaml
austral_website:
    handler: Austral\WebsiteBundle\Handler\WebsiteHandler   # App\Handler\WebsiteHandler avec Flex
    draft_role: ROLE_ADMIN_ACCESS                           # null : personne ne voit les brouillons
    templates:
        default:
            path: '@AustralWebsite/page/page.html.twig'     # vide : donnez le vôtre
            isChoice: true
    page_areas: []                                          # nom: { label, containers, max, auto }
```

Une zone de `page_areas` a un nom fait de lettres, chiffres, `_` et `-`, différent de `master`. Ses options sont dans [Les zones d'une page](blocs-et-menus.md#les-zones-dune-page).

### Fichiers

| Règle d'envoi | Limite | Types |
|---------------|--------|-------|
| `page_image` | 10 Mo | JPEG, PNG, GIF, SVG |
| `social_network_picto` | 2 Mo | JPEG, PNG, GIF, SVG |

`social_network_picto` est aussi un recadrage carré. Changez ces règles dans [entity-file-bundle](../../entity-file-bundle/fr/reference.md), sous `austral_entity_file.uploads` et `austral_entity_file.cropper`.

### Vos propres classes d'entités

Les entités sont cherchées dans `App\Entity\Austral\WebsiteBundle`. Pour d'autres classes, changez ces paramètres du conteneur :

| Paramètre | Classe |
|-----------|--------|
| `austral.entity.page.class` | `Page` |
| `austral.entity.page_translate.class` | `PageTranslate` |
| `austral.entity.config.class` | `Config` |
| `austral.entity.config_translate.class` | `ConfigTranslate` |
| `austral.entity.config_value_by_domain.class` | `ConfigValueByDomain` |
| `austral.entity.social_network.class` | `SocialNetwork` |
| `austral.entity.social_network_translate.class` | `SocialNetworkTranslate` |

## Commande

```bash
php bin/console austral:website:hero-banner
```

Crée le composant de la bannière s'il n'existe pas. Elle existe seulement si une zone accepte `hero-banner`. Lancez aussi `austral:seo:generate` pour [recréer les adresses](../../seo-bundle/fr/reference.md#commande).

## Routes

| Route | Adresse |
|-------|---------|
| `austral_website_homepage` | `/` |
| `austral_website_page` | `/{slug}`, sauf les chemins qui commencent par `_` |

Attributs à donner à [vos routes](affichage.md#une-page-de-plus--imprimer-étape-résultat) :

| Attribut | Rôle |
|----------|------|
| `_austral_http_event` | `Austral\WebsiteBundle\Event\WebsiteHttpEvent` : la route fait partie du site |
| `_austral_page` | `true` : chercher la page de `slug` |
| `_handler` | Alias ou classe du handler |
| `_handler_method` | Méthode du handler. `page` par défaut pour une page |

## Twig

| Fonction | Rôle |
|----------|------|
| `austral_social_networks(contexte = null)` | [Réseaux sociaux](reglages-du-site.md#les-réseaux-sociaux) du site. Le contexte est un `UrlContext` de seo-bundle |

`austral_path()` et `<twig:Austral:SeoHead />` viennent de seo-bundle, `austral_content_block()` et `austral_navigation()` de content-block-bundle.

## Services

Les classes sont dans `Austral\WebsiteBundle` et s'injectent dans un constructeur.

| Classe | Alias public | Rôle |
|--------|--------------|------|
| `EntityManager\PageEntityManager` | `austral.entity_manager.page` | Pages |
| `EntityManager\ConfigEntityManager` | `austral.entity_manager.config` | Variables |
| `EntityManager\SocialNetworkEntityManager` | `austral.entity_manager.social_network` | Réseaux sociaux |
| `Config\ConfigVariable` | `austral.website.config_variable` | Valeurs des variables |
| `Config\ConfigVariableReplacer` | | Remplacer les variables d'un texte |
| `SocialNetwork\SocialNetworks` | `austral.website.social_networks` | Réseaux sociaux d'un site : `links()` |
| `Configuration\WebsiteConfiguration` | `austral.website.config` | Configuration |
| `Template\TemplateParameters` | `austral.website.template` | Données du template de la requête |
| `Page\PageDomainIds` | | Domaines dont les pages appartiennent à un site |
| `Page\PageKeynames` | | Clé de page libre dans un site |
| `Config\ConfigKeynames` | | Clé de variable libre |
| `Bridge\Admin\HeroBannerFields` | | [Partie « Bannière »](etendre.md#la-bannière-dune-recette) d'un formulaire |
| Le handler par défaut | `austral.website.handler` | |

### Repository des pages

| Méthode de `PageRepository` | Résultat |
|-----------------------------|----------|
| `retrieveByKeyname($keyname)` | Une page. Erreur si plusieurs sites ont cette clé |
| `retrieveHomepage($domainIds)` | L'accueil. `null` : quel que soit le domaine |
| `selectByKeynames($keynames, $domainIds)` | Les pages de ces clés |
| `selectByEntityExtends()` | Les pages avec une liaison d'entité |

## Événements

| Nom | Moment |
|-----|--------|
| `austral.event.http.website.request` | La page est préparée (priorité 1024) |
| `austral.event.http.website.controller` | Avant le contrôleur |
| `austral.event.http.website.response` | La réponse est prête. Les variables sont remplacées à la priorité 0 |
| `austral.event.http.website.exception` | Erreur. La page d'erreur est affichée à la priorité 0 |
| `austral.event.config.variable.function.<nom>` | [Valeur calculée](reglages-du-site.md#une-valeur-calculée) d'une variable |

Les quatre premiers sont des `WebsiteHttpEvent`, le dernier un `ConfigVariableFunctionEvent`.

## Tag de service

| Tag | Interface | Automatique |
|-----|-----------|-------------|
| `austral_website.handler` | `Handler\WebsiteHandlerInterface` | Oui. Attribut facultatif : `alias` |

## Templates

À copier dans `templates/bundles/AustralWebsiteBundle/` :

| Template | Contenu |
|----------|---------|
| `content-block/hero-banner/hero-banner.html.twig` | Bannière |
| `error/error.html.twig` | Page d'erreur simple. Variables : `status_code`, `status_text`, `language` |
| `admin/page-picto/`, `admin/page-title/`, `admin/page-children/` | Colonnes de la liste des pages |

## Textes à traduire

Le bundle fournit ses textes en français et en anglais, dans le domaine `austral`. Les seuls que voit un visiteur :

| Clé | Texte |
|-----|-------|
| `error.fallback.title` | Une erreur est survenue |
| `error.fallback.message` | La page ne peut pas être affichée (%code% %text%). Merci de réessayer plus tard. |

À vous d'écrire `choices.templates.<nom>` pour chacun de [vos modèles](pages.md#les-modèles-daffichage).

Le domaine `messages` contient aussi les mois et les jours : `month.full.jan`, `month.min.jan`, `day.full.monday`.

## Journal

Les erreurs affichées par une page d'erreur sont écrites dans le canal `austral_website` : niveau `error` pour un code 4xx, `critical` pour les autres.

## Erreurs fréquentes

| Problème | Cause |
|----------|-------|
| La page est blanche | `templates.default` n'est pas rempli : le template fourni est vide |
| Une de vos routes répond 404, ou affiche une page | Elle est déclarée [après l'import](README.md#2-les-routes) des routes du bundle |
| « The request has no template » | La route utilise `WebsiteController` sans `_austral_http_event` |
| La bannière affiche du code HTML | [`{% set %}`](blocs-et-menus.md#la-bannière) écrit avec `=` |
| Aucune bannière n'est proposée dans la zone `hero` | La commande `austral:website:hero-banner` n'a pas été lancée |
| Une page existe et répond 404 | Brouillon, [sans traduction](langues-et-domaines.md#traduire-une-page), ou adresse à recréer avec `austral:seo:generate` |
| Un brouillon répond 404 malgré le bon rôle | Le site ne [partage pas la connexion](pages.md#brouillons) de l'administration |
| Une redirection ne marche pas | Son adresse commence par [un `_`](affichage.md#les-adresses-qui-commencent-par-_) |
| `%telephone%` reste écrit | Clé inconnue, ou route sans `_austral_http_event` |
| `%telephone%` est vide | [Valeur par domaine](langues-et-domaines.md#les-variables-par-domaine) non remplie |
| Une page ne se supprime pas | Elle a [des sous-pages](pages.md#supprimer-une-page) |

## Migrer depuis la 3.1

Lisez `UPGRADE-4.0.md`, à la racine du bundle, avant de créer la migration. À retenir :

- le contrôleur du projet n'est plus appelé : son code va dans le handler ;
- `social-network-bundle` est remplacé par ce bundle, avec les mêmes tables ;
- le suivi (`Tracking`), la page de charte et `/translation.js` sont supprimés.
