# Les composants

[Sommaire](README.md)

Un composant se crée dans « Blocs de contenu », « Éditeurs de composant ».

## La fiche

| Réglage | Rôle |
|---------|------|
| Nom | Nom affiché aux contributeurs |
| Clé | Lettres, chiffres, `_`, `-`. Vide, elle est créée à partir du nom |
| Description | À quoi sert le composant, en 500 caractères au plus. Elle aide les contributeurs dans le panneau « Ajouter un bloc », et [l'IA](blocs-et-ia.md) à choisir le bon |
| Catégorie | Groupe dans le panneau « Ajouter un bloc » |
| Image, picto | Vignette du panneau. Le picto demande graphic-items-bundle |
| Activé | Non : le composant n'est plus proposé, et ses blocs ne s'affichent plus sur le site |
| Conteneur | Le composant se place au premier niveau d'une zone |
| Mettre le rendu en cache | Voir [Le cache](templates.md#le-cache) |
| Templates | Un par [canal](templates.md#les-canaux) |
| Fournisseur de données | Pour un [bloc dynamique](donnees-et-liens.md#un-bloc-dynamique). Visible s'il en existe un |
| Champs | Ce que le contributeur remplit : [Les champs](champs.md) |

Un composant sans template pour un canal n'est ni proposé ni affiché sur ce canal.

### Les catégories

`container`, `text`, `media`, `layout` et `other` existent déjà. Ajoutez les vôtres :

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    categories:
        slider: { label: Diaporamas }
```

Le `label` est un texte ou une clé du domaine de traduction `austral`.

## Les conteneurs

Une zone ne contient que des conteneurs. Tous les autres blocs vont dans un conteneur, ou dans un emplacement.

Le bundle fournit un template pour débuter : `@AustralContentBlock/container/default.html.twig`.

Dans « Contenu autorisé », vous choisissez ce que le conteneur accepte :

| Réglage | Vide ou par défaut |
|---------|--------------------|
| Accepte des blocs | Oui. Non pour un bandeau qui n'a que ses propres champs |
| Catégories acceptées, composants acceptés | Tous |
| Accepte les blocs de mise en page | Oui |
| Accepte les bibliothèques | Oui |

Si vous choisissez des catégories **et** des composants, un bloc passe dès qu'il répond à l'un des deux.

## Des colonnes : les blocs de mise en page

Un composant devient un bloc de mise en page quand un de ses champs de type **groupe** a l'option « Peut recevoir des blocs ». Chaque groupe de ce genre est un emplacement :

| Champ | Type | Peut recevoir des blocs |
|-------|------|-------------------------|
| `left` | Groupe | Oui |
| `right` | Groupe | Oui |

```twig
{# templates/content-block/columns/columns.html.twig #}
<div class="columns {{ classes }}">
  <div>{{ slots.left }}</div>
  <div>{{ slots.right }}</div>
</div>
```

Chaque emplacement a ses propres réglages : catégories, blocs, bibliothèques (oui par défaut), blocs de mise en page (non par défaut).

- La clé d'un emplacement est unique dans le composant.
- Un groupe placé dans une liste ne peut pas être un emplacement.
- Deux niveaux au plus : `layout_max_depth: 3` en autorise trois. Un bloc trop profond ne s'affiche pas.

> Changer la clé d'un emplacement cache les blocs qu'il contient : ils restent liés à l'ancienne clé.

## Les variantes

Une variante montre plus ou moins de champs du même composant : `simple`, `full`…

1. Ajoutez les variantes, avec leur clé et leur libellé. L'une est celle par défaut.
2. Enregistrez.
3. Dans un champ, écrivez les clés des « variantes qui affichent le champ », séparées par des virgules. Vide : toujours affiché.

Dans le template, un champ caché vaut `null`, même s'il a gardé une ancienne valeur. La variante est dans `block.variant`.

## Les styles

Un **axe de style** est un réglage de présentation : alignement, couleur, espacement. Dans la fiche, cochez les axes utiles, leurs valeurs et, si vous voulez, une valeur par défaut. Le contributeur choisit dans les paramètres du bloc.

Le bundle donne des classes CSS. C'est à votre feuille de style de leur donner un effet :

| Choix | Classes dans `classes` |
|-------|------------------------|
| Alignement centré | `align-center` |
| Centré, puis à gauche sur grand écran | `align-center align-lg-left` |

Axes fournis :

| Axe | Valeurs | Par largeur d'écran |
|-----|---------|---------------------|
| `appearance` | `solid`, `outline`, `link` | |
| `color` | `primary`, `secondary`, `tertiary` | |
| `size` | `xs`, `sm`, `md`, `lg`, `xl` | Oui |
| `align` | `left`, `center`, `right` | Oui |
| `spacing` | `none`, `xs`, `sm`, `md`, `lg`, `xl` | Oui |
| `width` | `content`, `full-content`, `full-screen` | Oui |
| `background` | `transparent`, `color`, `image` | |
| `ratio` | `square`, `landscape`, `widescreen`, `portrait`, `story` | Oui |
| `fit` | `cover`, `contain` | Oui |
| `orientation` | `horizontal`, `vertical` | Oui |
| `visibility` | `visible`, `hidden` | Oui |

### Ajouter un axe, une valeur ou une largeur

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    style_axes:
        theme: { responsive: false, values: [light, dark] }
        color: { values: [primary, secondary, accent] }   # remplace les valeurs
        visibility: { enabled: false }                    # retire l'axe
    breakpoints:
        md: { label: Tablette }
        lg: { label: Bureau }
        xl: { label: Très grand écran }
```

```yaml
# translations/austral.fr.yaml
content_block:
  style_axes:
    theme:
      label: Thème
      values:
        light: Clair
        dark: Sombre
```

`breakpoints` ne donne que des noms : les largeurs restent dans votre CSS. `lg` (Desktop) existe déjà.

> **Écrivez les largeurs de la plus petite à la plus grande, `lg` compris.** Le style d'une largeur s'applique aussi aux suivantes. Si vous n'écrivez pas `lg`, il se place après `xs`, `sm` et `md`, et avant les autres noms.

## Où placer un composant

Les restrictions limitent les endroits où un composant est proposé :

| Réglage | Exemple |
|---------|---------|
| Condition | « Seulement là » ou « Jamais là » |
| Objet porteur | `Recipe`, et si besoin une recette précise |
| Zone | `sidebar` |
| Conteneur | `section` |

- Une seule restriction « Jamais là » qui correspond suffit à refuser.
- S'il existe des restrictions « Seulement là », au moins une doit correspondre.
- Une classe de traduction répond aussi au nom de son entité principale.

L'éditeur ne montre que les composants permis à chaque endroit, et le serveur contrôle à nouveau. L'affichage du site, lui, n'applique pas les restrictions : un bloc déjà posé reste visible.

## Supprimer un composant ou un champ

Un composant utilisé par des blocs n'est pas supprimé : un message donne leur nombre, et « Utilisé par » dans la fiche dit où ils sont.

> Supprimer un **champ** supprime ses valeurs dans tous les blocs. L'administration affiche leur nombre avant.

« Dupliquer » copie un composant avec tous ses champs. La copie est désactivée et reçoit une [clé libre](administration.md#dupliquer) : changez son nom et son template, puis activez-la.
