# Les adresses et le SEO

[Sommaire](README.md)

Avec seo-bundle, chaque objet a une adresse par site et par langue. domain-bundle lui donne la liste des sites et des langues, sans configuration.

> Après la création du **premier** domaine, recréez les adresses : `php bin/console austral:seo:generate`. Les anciennes ne sont liées à aucun domaine.

## Quelles adresses

Chaque couple site et langue s'appelle un **contexte**.

| Domaine | Contextes |
|---------|-----------|
| Site avec une `language` | Un, dans cette langue |
| Site sans `language` | Un par langue de `austral_seo.languages` |
| Domaine de langue | Un de plus pour son site, dans sa langue |
| Domaine virtuel | Ceux de son site |
| Redirection, ou domaine d'aucune sorte | Aucun |

Exemple, avec `austral_seo.languages: [fr, es]` :

| Contexte | Adresse |
|----------|---------|
| France (FR) | `https://www.recettes.fr` |
| France (ES) | `https://www.recettes.fr` |
| France (EN) | `https://www.french-recipes.com` |
| Cucina | `https://www.cucina.it` |

Ces noms apparaissent dans l'administration de seo-bundle. Avec un seul site, seule la langue est affichée.

> Un domaine activé qui n'est ni un site, ni virtuel, ni une langue n'a aucun contexte : les objets qui lui sont rattachés n'ont pas d'adresse.

## Les adresses d'un objet

| Objet | Adresses |
|-------|----------|
| Sans `#[DomainFilter]`, ou de tous les domaines | Sur tous les sites, dans toutes les langues |
| D'un site | Dans toutes les langues de ce site |
| D'un domaine de langue | Dans cette langue seulement |
| De plusieurs domaines | Celles de chacun |
| Sans domaine | Celles du site principal |

Le **parent** d'un objet doit avoir une adresse partout où l'objet en a une :

- une page de Cucina ne peut pas être sous une page de France ;
- une page d'un site peut être sous une page de tous les domaines ;
- l'inverse est refusé, avec une erreur dans le formulaire.

## L'hôte d'une adresse

L'hôte suit l'[environnement](domaines.md#les-environnements) :

1. le domaine lui-même, s'il est de l'environnement actuel ;
2. sinon, son domaine virtuel de cet environnement ;
3. sinon, le domaine lui-même.

Avec `AUSTRAL_HTTP_ENV=preprod`, les pages de France sont donc sur `preprod.recettes.fr`. Celles de Cucina restent sur `www.cucina.it` tant que ce site n'a pas de domaine de préproduction.

Un domaine de langue a besoin de son **propre** domaine virtuel, rattaché à lui et non au site.

## Les réglages SEO

| Réglage de la fiche | Clé | Par défaut dans seo-bundle |
|---------------------|-----|----------------------------|
| Indexé | `isIndex` | `austral_seo.defaults.index` |
| Suivi | `isFollow` | `austral_seo.defaults.follow` |
| Suffixe du titre des pages | `seoTitleSuffix` | `austral_seo.defaults.title_suffix` |
| Suffixe du titre de l'accueil | `seoTitleSuffixHomepage` | `austral_seo.defaults.title_suffix_homepage` |

Un domaine de langue utilise sa valeur, puis celle de son site, puis celle de seo-bundle. Pour « Indexé » et « Suivi », sa fiche propose « Comme le domaine maître ».

Un domaine de langue ne peut pas effacer le suffixe de son site : un champ vide reprend celui du site.

## Les données structurées

Le site remplit des variables utilisables dans le JSON-LD de seo-bundle :

| Variable | Champ du site |
|----------|---------------|
| `%site.name%` | `name` |
| `%site.logo%` | `logo`, en adresse complète |
| `%site.email%` | `contactEmail` |
| `%site.telephone%` | `contactPhone` |
| `%site.address%` | `contactAddress` |

- Un domaine de langue donne les valeurs de son site.
- Un champ vide laisse la place aux valeurs de website-bundle ou de seo-bundle.
- Les coordonnées ne sont pas dans la fiche d'un domaine : [ajoutez-les](administration.md#modifier-ou-désactiver-le-module), ou remplissez-les en PHP.

## Fournir ses propres contextes

> Section destinée aux auteurs de bundles et de thèmes.

`DomainUrlContextProvider` remplace le service de seo-bundle derrière `Austral\SeoBundle\Context\UrlContextProviderInterface`. Pour le vôtre, faites pointer l'interface vers votre classe :

```yaml
# config/services.yaml
services:
    Austral\SeoBundle\Context\UrlContextProviderInterface:
        alias: App\Seo\RecipeUrlContextProvider
```

Un alias direct vers `SingleSiteUrlContextProvider` est remplacé par celui de domain-bundle. Pour garder un seul domaine, pointez vers une classe à vous qui l'étend.
