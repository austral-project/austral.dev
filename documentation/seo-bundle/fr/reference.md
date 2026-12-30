# Référence

[Sommaire](README.md)

## Configuration

Toutes les clés, avec leurs valeurs par défaut :

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    languages: []                           # framework.default_locale si vide
    defaults:
        index: true
        follow: true
        title_suffix: ~
        title_suffix_homepage: ~
    routes:
        page: austral_website_page          # doit avoir le paramètre slug
        homepage: austral_website_homepage
    redirection:
        auto: true
        allowed_domains: []
    protection:
        role: ROLE_SEO_PROTECTED_ACCESS
        session_ttl: 0                      # secondes, 0 : toute la session
    robots:
        rules: []                           # user_agent, allow, disallow
        ai_profile: open                    # open, cited ou closed
    json_ld:
        types: {}                           # clé d'un type : false pour le désactiver
    nb_characters:
        ref_title: 70
        ref_description: 150
```

Le bundle ajoute aussi `framework.rate_limiter.austral_seo_unlock` et `austral_seo_unlock_url` : voir [Les tentatives](protection.md#les-tentatives).

### Vos propres classes d'entités

Les entités sont cherchées dans `App\Entity\Austral\SeoBundle`. Pour d'autres classes, changez ces paramètres du conteneur :

| Paramètre | Table du modèle fourni |
|-----------|------------------------|
| `austral.entity.url_parameter.class` | `austral_seo_url_parameter` |
| `austral.entity.redirection.class` | `austral_seo_redirection` |
| `austral.entity.password_list.class` | `austral_seo_password_list` |
| `austral.entity.password.class` | `austral_seo_password` |
| `austral.entity.json_ld_mapping.class` | `austral_seo_json_ld_mapping` |
| `austral.entity.json_ld_mapping_translate.class` | `austral_seo_json_ld_mapping_translate` |
| `austral.entity.json_ld_mapping_object.class` | `austral_seo_json_ld_mapping_object` |

## Commande

```bash
php bin/console austral:seo:generate
php bin/console austral:seo:generate --context=default_fr
```

Crée les adresses manquantes et recalcule les autres, comme à l'enregistrement. Elle n'en supprime jamais.

`--context` (`-c`) limite à un contexte : `default_<langue>` sur un site simple, `domain-<identifiant>_<langue>` avec domain-bundle.

## Routes

| Route | Adresse | Méthode |
|-------|---------|---------|
| `austral_seo_sitemap` | `/sitemap.xml` | GET |
| `austral_seo_sitemap_context` | `/sitemap-{context}-{page}.xml` | GET |
| `austral_seo_robots` | `/robots.txt` | GET |
| `austral_seo_protection_unlock` | `/austral-seo/unlock` | POST |

## Twig

| Fonction ou composant | Rôle |
|-----------------------|------|
| `austral_path(cible, paramètres = {}, contexte = null)` | Lien. Complet si la page est sur un autre domaine |
| `austral_url(cible, paramètres = {}, contexte = null)` | Lien complet |
| `<twig:Austral:SeoHead />` | Balises du `<head>`. Propriété facultative : `urlParameter` |

## Services

Les classes sont dans `Austral\SeoBundle` et s'injectent dans un constructeur.

| Classe | Alias public | Rôle |
|--------|--------------|------|
| `Routing\UrlResolver` | `austral.seo.url_resolver` | Page d'un chemin |
| `Routing\UrlGenerator` | `austral.seo.url_generator` | Liens |
| `Seo\SeoMetadata` | `austral.seo.metadata` | Balises de la page |
| `JsonLd\Mapping\JsonLdItemList` | `austral.seo.json_ld_item_list` | Liste d'une page |
| `Configuration\SeoConfiguration` | `austral.seo.config` | Configuration |
| `EntityManager\UrlParameterEntityManager` | `austral.entity_manager.url_parameter` | Adresses |
| `EntityManager\RedirectionEntityManager` | `austral.entity_manager.redirection` | Redirections |
| `EntityManager\PasswordListEntityManager` | `austral.entity_manager.password_list` | Listes de mots de passe |
| `EntityManager\JsonLdMappingEntityManager` | `austral.entity_manager.json_ld_mapping` | Données structurées |
| `Index\UrlIndex` | | Lecture rapide des adresses d'un contexte |
| `Generator\UrlParameterGenerator` | | Adresses avant enregistrement : `prepare()` |
| `Seo\SocialProfiles` | | Réseaux sociaux du site |
| `Context\UrlContextProviderInterface` | | Contextes du site |

`Austral\Contracts\Link\LinkResolverInterface` donne le lien d'une classe et d'un identifiant.

## UrlParameter

| Champ | Type | Par défaut |
|-------|------|------------|
| `name`, `path`, `pathLast` | Texte | Calculés |
| `language`, `domainId` | Texte | Contexte de l'adresse |
| `objectClass`, `objectId` | Texte | Entité de l'adresse |
| `status` | `PublicationStatus` | `Published` |
| `seoTitle`, `seoDescription`, `seoCanonical` | Texte | `null` |
| `isIndex`, `isFollow`, `inSitemap` | Booléen | `true` |
| `socialTitle`, `socialDescription`, `socialImage` | Texte | `null` |
| `access` | `UrlAccess` : `Public`, `Protected` | `Public` |
| `passwordLists` | Collection | Vide |

Chaque champ a son accesseur : `getSeoTitle()`, `setSeoTitle()`.

## Événements

| Nom | Classe (`Austral\SeoBundle\Event\…`) | Moment |
|-----|--------------------------------------|--------|
| `austral.seo.tree_page_parent` | `TreePageParentEvent` | Une entité `TreePageInterface` n'a pas de parent |
| `austral.seo.json_ld_variables` | `JsonLdVariablesEvent` | [Variables](json-ld-en-php.md#ajouter-une-variable) d'une classe |

`TreePageParentEvent` permet de placer une entité sous une page qu'elle ne connaît pas :

```php
#[AsEventListener(event: TreePageParentEvent::NAME)]
public function onTreePageParent(TreePageParentEvent $event): void
{
  if ($event->getObject() instanceof Recipe)
  {
    $event->setParent($this->recipesPage());
  }
}
```

`getContext()` donne la langue et le domaine. Un parent refusé par les domaines lève une `InvalidTreePageParentException`.

L'entité peut utiliser `Entity\Traits\TreePageParentTrait`, qui garde le parent reçu, par domaine.

## Tags de service

| Tag | Interface (`Austral\SeoBundle\JsonLd\…`) | Automatique |
|-----|------------------------------------------|-------------|
| `austral_seo.json_ld_provider` | `JsonLdProviderInterface` | Oui |
| `austral_seo.json_ld_type` | `Catalog\JsonLdTypeInterface` | Non |
| `austral_seo.site_variable_provider` | `Variable\SiteVariableProviderInterface` | Non |
| `austral_seo.json_ld_item_list_resolver` | `Mapping\ItemListResolverInterface` | Non |

Tous acceptent une `priority`. Exemples : [Le JSON-LD en PHP](json-ld-en-php.md).

## Templates

À copier dans `templates/bundles/AustralSeoBundle/` :

| Template | Contenu |
|----------|---------|
| `components/seo-head/seo-head.html.twig` | Balises du `<head>` |
| `protection/unlock.html.twig` | Formulaire du mot de passe |
| `sitemap/sitemap.xml.twig`, `sitemap/sitemap-index.xml.twig` | Sitemap |

## Textes à traduire

Le bundle fournit ses textes en français et en anglais. Les seuls que voit un visiteur sont ceux du mot de passe, dans le domaine `austral` :

| Clé | Texte |
|-----|-------|
| `protection.title` | Page protégée |
| `protection.description` | Cette page est protégée par un mot de passe. |
| `protection.fields.password` | Mot de passe |
| `protection.actions.unlock` | Accéder à la page |
| `protection.errors.password` | Le mot de passe n'est pas valide. |
| `protection.errors.tooManyAttempts` | Trop de tentatives, veuillez réessayer dans quelques minutes. |

## Erreurs fréquentes

| Problème | Cause |
|----------|-------|
| `Unable to generate a URL for the named route "austral_website_page"` | `austral_seo.routes` n'est pas rempli |
| `austral_path()` est vide | L'entité n'a pas d'adresse dans cette langue : lancez `austral:seo:generate` |
| Pas de `<title>` | L'adresse n'est pas donnée à la requête, ou la page n'a pas d'entité |
| `robots.txt` interdit tout | `AUSTRAL_HTTP_ENV` ne vaut pas `prod` |
| `/robots.txt` ou `/sitemap.xml` ne change pas | Un fichier du même nom existe dans `public/` |
| Le bon mot de passe donne une erreur 404 | La page est sur [un autre hôte](protection.md#sur-un-site-en-plusieurs-langues) |
| Une nouvelle recette est visible aussitôt | [Statut de départ](adresses.md#le-statut) |

## Migrer depuis la 3.1

Lisez [UPGRADE-4.0](https://github.com/austral-project/seo-bundle/blob/4.x/UPGRADE-4.0.md) avant de créer la migration : la structure des tables change.
