# Référence

[Sommaire](README.md)

## Configuration complète

```yaml
# config/packages/austral_graphic_items.yaml
austral_graphic_items:
    extend_libraries_picto: []        # vos bibliothèques, par nom
    #   cuisine:
    #       path: assets/cuisine      # obligatoire, depuis le dossier du projet
    entities:
        item:           App\Entity\Austral\GraphicItemsBundle\Item
        item_category:  App\Entity\Austral\GraphicItemsBundle\ItemCategory
```

L'envoi des fichiers se règle avec `austral_entity_file.uploads.graphic_items_picto` : 10 Mo, `image/jpg`, `image/jpeg`, `image/png`, `image/gif`, `image/svg` et `image/svg+xml` par défaut.

Le bundle ajoute seul, sans action de votre part :

- l'adresse de chaque bibliothèque à `austral_design.picto.sources` ;
- son thème de formulaire à `twig.form_themes` ;
- le lien entre ses interfaces et vos entités à `doctrine.orm.resolve_target_entities` ;
- ses deux modules à l'administration.

## Routes

| Route | Adresse | Accès |
|-------|---------|-------|
| `austral_graphic_items_icon` | `/graphic-items/icons/{keyname}.svg` | Public |
| `austral_graphic_items_icons` | `/graphic-items/icons.svg` | Public |
| `austral_graphic_items_library` | `/graphic-items/libraries/{library}.json` | `ROLE_ADMIN_ACCESS` |

Un picto ou une bibliothèque inconnue donne une erreur 404. `austral-picto` n'a pas de JSON : design-bundle le fournit déjà.

Le fichier d'un picto est servi avec `X-Content-Type-Options: nosniff` et une politique de sécurité qui empêche tout script.

Un élément du JSON :

```json
{
  "cuisine/fouet": {
    "keyname": "cuisine/fouet",
    "category": "cuisine",
    "categoryEntitled": "cuisine",
    "entitled": "Fouet",
    "source": "<svg …>…</svg>"
  }
}
```

`url` remplace `source` pour une image.

## Composants et classes à utiliser

| Élément | Rôle |
|---------|------|
| `Austral:GraphicItem` | [Composant Twig](afficher.md#avec-twig) |
| `Bridge\Form\GraphicItemField` | Champ de form-bundle |
| `Bridge\Form\GraphicItemType` | Type de formulaire Symfony |
| `Bridge\List\GraphicItemColumn` | Colonne de list-bundle |

Les classes sont dans `Austral\GraphicItemsBundle\`.

| Template | Rôle |
|----------|------|
| `@AustralGraphicItems/components/graphic-item/graphic-item.html.twig` | Le composant |
| `@AustralGraphicItems/form/graphic-item-theme.html.twig` | Le champ, bloc `graphic_item_widget` |
| `@AustralGraphicItems/list/graphic-item-column/graphic-item-column.html.twig` | La cellule d'une liste |

## Services

| Alias public | Classe (`Austral\GraphicItemsBundle\…`) |
|--------------|-----------------------------------------|
| `austral.graphic_items.renderer` | `Services\GraphicItemRenderer` |
| `austral.graphic_items.management` | `Services\GraphicItemManagement` |
| `austral.entity_manager.graphic_items.item` | `EntityManager\ItemEntityManager` |
| `austral.entity_manager.graphic_items.item_category` | `EntityManager\ItemCategoryEntityManager` |

Les classes s'injectent aussi dans un constructeur. Les deux entity managers ont `retrieveByKeyname($keyname)`, en plus des [méthodes communes](../../entity-bundle/fr/entity-manager.md).

Celui des pictos a aussi `isKeynameUsed($keyname)` et `freeKeyname($keyname)`, qui donne la clé ou la première libre : `logo-2`, `logo-3`…

### GraphicItemManagement

| Méthode | Résultat |
|---------|----------|
| `getPicto($keyname)` | Un `Picto`, ou `null` |
| `getPictos()` | Tous les pictos, par nom |
| `getGroups()` | Les groupes de la fenêtre de choix : `key`, `label`, `translateLabel`, `pictos` |
| `getSources()` | Les bibliothèques, par nom |
| `getSpriteOutput()` | Le contenu de `/graphic-items/icons.svg` |

### Picto

`getKeyname()`, `getCategory()` (la bibliothèque), `getTitle()`, `getAlt()` (texte alternatif d'un picto de l'administration), `getPath()`, `getIsSVG()`, `getHexa()` (couleur de la marque, sans `#`), `getViewBox()`.

### Tags

| Tag | Rôle |
|-----|------|
| `austral.graphic_items.picto_source` | [Une source de pictos](bibliotheques.md#une-source-en-php). Priorités du bundle : `austral-picto` 300, `simple-icons` 200, vos dossiers 100 |

## Cache

| Contenu | Où | Mise à jour |
|---------|----|-------------|
| Listes de fichiers, leur JSON, fichier `icons.svg` | `cache.system` | `cache:clear` |
| SVG nettoyés de l'administration | `cache.system` | Seule, quand le fichier change |
| Pictos de l'administration | Aucun, lus une fois par requête | Immédiate |

## Rôles

| Module | Rôle de base |
|--------|--------------|
| Configuration | `ROLE_CONFIG` |
| Éléments graphiques | `ROLE_CONFIG_GRAPHIC_ITEM` |
| Catégories | `ROLE_CONFIG_GRAPHIC_ITEM_CATEGORY` |

Chacun des deux derniers se complète avec `_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE` et `_CHANGE` : voir [les droits](../../admin-bundle/fr/droits.md#un-rôle-par-action). Choisir un picto dans un formulaire ne demande que l'accès à l'administration.

## Tables

`austral_graphic_items_item` et `austral_graphic_items_item_category`. Les noms sont dans vos entités, donc modifiables.

## Textes à traduire

Domaine `austral`, fournis en français et en anglais :

| Clé | Texte français |
|-----|----------------|
| `graphic-item.type.austral-picto` | Austral |
| `graphic-item.type.simple-icon` | Simple Icon |
| `graphic-item.type.custom-picto` | Personnalisées |
| `pages.names.configGraphicItem.singular`, `.plural` | Élément graphique |
| `pages.names.configGraphicItemCategory.singular`, `.plural` | Catégorie d'élément graphique |
| `fields.picto.entitled`, `fields.graphicItem.entitled` | Picto |

Domaine `validators` :

| Clé | Usage |
|-----|-------|
| `graphic-item.keyname.used` | Clé déjà prise |
| `graphic-item.picto.svg_size` | SVG trop gros |

Le titre d'une bibliothèque du projet est son nom, sans traduction.

Le bundle n'a ni commande, ni événement, ni fonction Twig.
