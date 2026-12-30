# Les données structurées

[Sommaire](README.md)

Les données structurées (JSON-LD) décrivent une page aux moteurs de recherche et aux IA : une recette, un article, une entreprise. `<twig:Austral:SeoHead />` les écrit avec les autres balises.

Elles se règlent de deux façons :

| Où | Pour |
|----|------|
| `#[JsonLd]` sur l'entité | La valeur de départ, donnée par le développeur |
| Module **Données structurées** de l'administration | Le reste, sans code. Remplace l'attribut |

## Décrire une entité

```php
use Austral\SeoBundle\Attribute\JsonLd;

#[UrlParameterObject(methodGenerateLastPath: 'getTitle', methodUrlName: 'getTitle')]
#[JsonLd('Recipe', [
  'description' => '%object.intro%',
  'datePublished' => '%object.created%',
  'recipeYield' => '%object.servings% personnes',
  'recipeInstructions' => '%object.steps%',
  'recipeInstructions.text' => '%item.text%',
])]
#[JsonLd('breadcrumb_list')]
class Recipe extends Entity implements UrlParameterAwareInterface, TreePageInterface
```

Résultat, sur `/desserts/tarte-aux-pommes` :

```json
{"@context": "https://schema.org", "@graph": [
  {
    "@type": "Recipe",
    "@id": "https://www.recettes.fr/desserts/tarte-aux-pommes#recipe",
    "name": "Tarte aux pommes",
    "description": "Une tarte simple.",
    "datePublished": "2026-12-24T16:59:39+00:00",
    "recipeYield": "4 personnes",
    "recipeInstructions": [
      {"@type": "HowToStep", "text": "Éplucher."},
      {"@type": "HowToStep", "text": "Cuire."}
    ]
  },
  {"@type": "BreadcrumbList", "itemListElement": ["…"]}
]}
```

- Un attribut par type.
- Le premier argument est un [type](#les-types), par sa clé (`recipe`), son nom schema.org (`Recipe`) ou un sous-type (`NewsArticle`).
- Une propriété absente garde sa valeur par défaut : ici, `name` prend le nom de la page.
- `'liste.propriété'` remplit chaque élément d'une liste, avec les variables `%item.…%`.
- `enabled: false` retire un type déclaré par une classe parente.

> Une propriété sans valeur n'est pas écrite, même si elle est obligatoire pour Google. Dans l'exemple, `image` manque : ajoutez une image de partage, ou `'image' => '%object.photo%'`. Un type, une propriété ou une variable inconnus sont ignorés, avec un avertissement dans les logs. Contrôlez le résultat avec le [test de Google](https://search.google.com/test/rich-results).

## Les variables

| Groupe | Variables |
|--------|-----------|
| Page | `%page.url%`, `%page.title%`, `%page.description%`, `%page.name%`, `%page.language%`, `%page.homepageUrl%`, `%page.image%` |
| Entité | `%object.title%`, et les relations directes : `%object.author.name%` |
| Élément d'une liste | `%item.text%` |
| Site | `%site.name%`, `%site.url%`, `%site.logo%`, `%site.sameAs%` |

- Ce n'est pas du Twig : la variable est seulement remplacée. `%%` écrit un `%`.
- Le HTML est retiré des textes.
- `%page.title%` est le titre SEO sans suffixe.
- Une relation vers une page non publiée ou protégée ne donne rien.
- Une liste donne 100 éléments au plus.

Les variables viennent des champs Doctrine de l'entité, de ses traductions et de ses fichiers. Un fichier devient une adresse complète.

### Ce qui n'est jamais proposé

Les identifiants, les fichiers privés, les relations vers un compte utilisateur, et les champs dont le nom évoque :

- un secret : `password`, `token`, `secret`, `apiKey`, `code`…
- une donnée personnelle : `email`, `phone`, `username`, adresse IP…

Pour publier l'un d'eux volontairement, ou une valeur calculée, écoutez [`JsonLdVariablesEvent`](json-ld-en-php.md#ajouter-une-variable).

### Les variables du site

| Source | Variables |
|--------|-----------|
| Suffixe du titre, sans ses séparateurs | `%site.name%` |
| Page d'accueil | `%site.url%` |
| domain-bundle | Nom, logo, coordonnées du domaine |
| website-bundle | Réseaux sociaux, nom |

Pour les remplir vous-même, écrivez un [fournisseur](balises.md#les-réseaux-sociaux).

## Le module de l'administration

Une ligne associe une **cible**, un **type** et la **source** de chaque propriété.

| Cible | Pages concernées |
|-------|------------------|
| Tout le site | Toutes, même celles sans entité |
| Type de page | Toutes les recettes, ou seulement celles choisies |
| URL | Une page, dans une langue |

Pour commencer, créez une ligne « Tout le site » de type **Organization**, puis une autre de type **WebSite**.

La création se fait en deux temps : choisissez la cible et le type, enregistrez, puis remplissez les propriétés. La cible et le type ne changent plus ensuite.

| Source d'une propriété | Valeur |
|------------------------|--------|
| Par défaut | Celle du type |
| Variable | Une variable, choisie dans une liste |
| Texte ou valeur fixe | Votre texte, avec des variables et une version par langue. Une adresse, une date ou un nombre est le même partout |
| Vide | Rien n'est écrit |

Le formulaire montre un aperçu sur une vraie page, et signale les propriétés obligatoires vides.

Les `#[JsonLd]` du code apparaissent dans la liste avec le badge « Par défaut ». **Personnaliser** en fait une copie modifiable, qui remplace l'attribut.

> Une ligne « Tout le site » n'a que les variables `%page.…%` et `%site.…%`.

### Quelle ligne gagne

Une page a au plus un élément de chaque type. Du moins fort au plus fort :

1. l'attribut `#[JsonLd]` ;
2. une ligne « Tout le site » ;
3. une ligne de toutes les pages du type ;
4. une ligne qui a choisi cette page ;
5. une ligne de cette URL.

Les lignes 1 à 3 se remplacent entièrement. Les lignes 4 et 5 changent seulement leurs propriétés. Une ligne d'un domaine passe avant une ligne de tous les domaines. Une ligne désactivée retire le type.

> Une ligne « Tout le site » de type Article remplace donc l'Article de chaque entité.

## Les listes

Pour une page qui liste des recettes, activez le type `item_list` (ItemList), puis donnez la liste dans le contrôleur :

```php
use Austral\SeoBundle\JsonLd\Mapping\JsonLdItemList;

#[Route('/recettes', name: 'app_recipe_list', methods: ['GET'])]
public function list(EntityManagerInterface $entityManager, JsonLdItemList $jsonLdItemList): Response
{
  $recipes = $entityManager->getRepository(Recipe::class)->findBy([], ['title' => 'ASC'], 20);
  $jsonLdItemList->setItems($recipes);

  return $this->render('recipe/list.html.twig', ['recipes' => $recipes]);
}
```

- Seules les pages publiées et publiques sont gardées.
- Sans liste donnée par le contrôleur, le module peut la construire : classe, filtre par relation, tri, nombre maximum.

## Les types

| Groupe | Clés |
|--------|------|
| Résultats enrichis de Google | `aggregate_rating`, `article`, `breadcrumb_list`, `course`, `dataset`, `discussion_forum_posting`, `employer_aggregate_rating`, `event`, `image_object`, `item_list`, `job_posting`, `local_business`, `math_solver`, `movie`, `organization`, `product`, `profile_page`, `qa_page`, `quiz`, `recipe`, `review`, `software_application`, `vacation_rental`, `video_object` |
| Types de base | `brand`, `offer`, `person`, `place`, `service`, `web_page`, `website` |
| Lus par Bing et les IA | `book`, `claim_review`, `faq_page`, `how_to` |

`breadcrumb_list` (fil d'Ariane) se construit seul, à partir des pages parentes.

Pour retirer un type de l'administration et des pages :

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    json_ld:
        types:
            faq_page: false
```

Ses réglages restent en base.

## Si rien ne s'affiche

- La page est protégée : elle n'a jamais de JSON-LD.
- Aucune ligne ni attribut ne concerne la page.
- Une erreur est survenue : la page s'affiche quand même, l'erreur est dans les logs, canal `austral_seo`.
