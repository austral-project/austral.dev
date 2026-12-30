# Les composants Twig

[Sommaire](README.md)

## Écrire un composant

```twig
<twig:Austral:Button entitled="Enregistrer" theme="outline" color="secondary"/>
```

- Un attribut simple reçoit un texte : `entitled="Enregistrer"`.
- Une expression s'écrit entre accolades : `disabled="{{ true }}"`, `items="{{ [...] }}"`.
- Un attribut que le composant ne connaît pas (`id`, `class`, `data-*`, `aria-*`) va sur sa balise.
- Un bloc reçoit du contenu :

```twig
<twig:Austral:Button entitled="Voir" href="{{ path('app_recipe_show', {id: recipe.id}) }}">
  <twig:block name="picto"><twig:Austral:Picto name="austral-picto/eye"/></twig:block>
</twig:Austral:Button>
```

Une valeur refusée (`size="énorme"`) lève une exception qui liste les valeurs permises.

> `Austral:Title` et `Austral:Text` affichent le HTML reçu, sans l'échapper. Pour un texte saisi par quelqu'un, écrivez `value="{{ recipe.title|e }}"`. Voir [CSP et accessibilité](csp-et-accessibilite.md#échapper-les-textes).

## Catalogue

### Agir

| Composant | Usage | Propriétés principales | Blocs |
|-----------|-------|------------------------|-------|
| `Austral:Button` | Lien ou bouton | `entitled`, `href`, `htmlTag`, `theme`, `color`, `size` | `picto`, `pictoRight` |
| `Austral:Buttons` | Aligner des boutons | `theme` (`left`, `center`, `right`, `full`), `direction` (`row`, `columns`) | `buttons` |
| `Austral:SelectStatus` | Afficher et changer un état | `id`, `choices`, `method`, `token` | |
| `Austral:Tiles` | Tuiles : liens ou choix | `tiles`, `size`, `theme`, `htmlTag` | |

### Naviguer

| Composant | Usage | Propriétés principales |
|-----------|-------|------------------------|
| `Austral:Navigation` | Menu et sous-menus | `items` : `entitled`, `keyname`, `url`, `picto`, `current`, `open`, `children` ; `maxLevel` |
| `Austral:Breadcrumb` | Fil d'Ariane, le premier élément est une maison | `items` : `entitled`, `url` |
| `Austral:Pagination` | Pages d'une liste | `currentPage`, `totalPages`, `path` (nom de la route), `pathParameters` |

### Présenter

| Composant | Usage | Propriétés principales | Blocs |
|-----------|-------|------------------------|-------|
| `Austral:Headband` | Barre de titre de la page | `title`, `subTitle`, `picto`, `backUrl`, `sticky` | `actions`, `bottom` |
| `Austral:Title` | Titre | `value`, `htmlTag`, `size` (`3xs` à `xl`), `text` | `before`, `after`, `link` |
| `Austral:Text` | Texte | `value`, `wysiwyg`, `size` | `content` |
| `Austral:Card` | Carte, repliable au besoin | `id`, `title`, `collapsible`, `open` | `header`, `actions`, `content` |
| `Austral:Details` | Lignes libellé et valeur | `title`, `items` | |
| `Austral:Status` | Pastille d'état | `status`, `value` | |
| `Austral:LabeledStatus` | Un libellé et son état, dans un même cadre | `label`, `href` | `content` |
| `Austral:Tag` | Étiquette | `value`, `size`, `color` | `picto` |
| `Austral:Picture` | Image, avec ses versions par taille d'écran | `original`, `alt`, `sources`, `lazyLoading` | |
| `Austral:Avatar` | Photo ou initiales | `image`, `initial`, `name`, `size`, `backgroundColor` (`#rgb` ou `#rrggbb`, sinon la couleur du thème) | |
| `Austral:Picto` | Icône SVG | `name`, `size` | |
| `Austral:Spacer` | Espace vertical | `size` | |

### Ouvrir

| Composant | Usage | Propriétés principales | Blocs |
|-----------|-------|------------------------|-------|
| `Austral:Modal` | Fenêtre | `modalId`, `theme` (`center`, `left`, `right`, `full`), `open`, `dismissible` | `top`, `content` |
| `Austral:Aside` | Panneau sur le côté | `id`, `title`, `position`, `docked` | `header`, `content`, `footer` |

Les ouvrir demande un peu de JavaScript, déjà écrit : [Fenêtres et panneaux](javascript.md#fenêtres-et-panneaux).

### Formulaires, listes et filtres

| Composant | Usage |
|-----------|-------|
| `Austral:Form` | Un formulaire entier, à partir de sa vue |
| `Austral:Form:Fieldset`, `Austral:Form:Row`, `Austral:Form:Label` | Bloc, ligne et libellé |
| `Austral:Form:Fields:Input`, `Textarea`, `Select`, `Toggle`, `Switcher`, `ChoiceList` | Champs simples |
| `Austral:Form:Fields:Upload`, `Picto`, `Picker`, `Collection`, `CollectionEntry` | Champs évolués |
| `Austral:List`, `Austral:Filter` | Vue de list-bundle, vue de filter-bundle |

`Austral:Form:Fields:EntityModal` et `Austral:Form:Fields:PictoSelector` sont ajoutés par les autres : ne les écrivez pas.

Voir [Formulaires, listes et filtres](formulaires-et-listes.md).

## Le bouton

| Propriété | Valeurs | Par défaut |
|-----------|---------|------------|
| `htmlTag` | `a`, `button`, `span` | `a` |
| `type` | `button`, `submit` | `button` |
| `theme` | `solid`, `outline`, `soft`, `ghost`, `link` | `solid` |
| `color` | `primary`, `secondary`, `tertiary` (danger) | `primary` |
| `size` | `xs`, `sm`, `md`, `lg` | `md` |
| `full`, `hideEntitled`, `disabled`, `isCurrent` | `true`, `false` | `false` |
| `isInternal` | `true`, `false` | `true` |

```twig
{# Envoyer un formulaire #}
<twig:Austral:Button htmlTag="button" type="submit" entitled="Enregistrer"/>

{# Nouvel onglet : rel="noopener" est ajouté #}
<twig:Austral:Button entitled="Site" href="https://example.com" target="_blank"/>

{# Fichier à télécharger, autre site dans le même onglet #}
<twig:Austral:Button entitled="Imprimer" href="{{ path('app_recipe_pdf', {id: recipe.id}) }}" isInternal="{{ false }}"/>

{# Icône seule : entitled reste lu par les lecteurs d'écran #}
<twig:Austral:Button entitled="Modifier" hideEntitled="{{ true }}" theme="ghost" href="{{ path('app_recipe_edit', {id: recipe.id}) }}">
  <twig:block name="picto"><twig:Austral:Picto name="austral-picto/edit"/></twig:block>
</twig:Austral:Button>
```

> Un lien interne est chargé en AJAX. Mettez `isInternal="{{ false }}"` pour un fichier, une déconnexion ou un autre site.

Avec `isCurrent`, le bouton devient un `span` et reçoit la classe `current`, en plus de la vôtre.

## Quelques exemples

```twig
<twig:Austral:Buttons theme="right">
  <twig:block name="buttons">
    <twig:Austral:Button entitled="Annuler" theme="outline" href="{{ path('app_recipe_list') }}"/>
    <twig:Austral:Button entitled="Supprimer" color="tertiary" htmlTag="button"/>
  </twig:block>
</twig:Austral:Buttons>

<twig:Austral:Navigation items="{{ [
  {entitled: 'Entrées', keyname: 'starters', url: '/entrees'},
  {entitled: 'Plats', keyname: 'mains', url: '/plats', open: true, children: [
    {entitled: 'Tartes', keyname: 'pies', url: '/tartes', current: true},
  ]},
] }}"/>

<twig:Austral:Card id="steps" title="Étapes" collapsible="{{ true }}" open="{{ false }}">
  <twig:block name="content"><p>Préchauffez le four.</p></twig:block>
</twig:Austral:Card>

<twig:Austral:SelectStatus id="recipe-status" method="post" token="{{ csrf_token('recipe_status') }}" choices="{{ [
  {label: 'Brouillon', value: 'draft', status: 'neutral', current: true},
  {label: 'Publiée', value: 'published', status: 'success', url: '/recettes/12/etat/published', confirm: true},
] }}"/>

<twig:Austral:Tiles size="lg" theme="outline" tiles="{{ [
  {entitled: 'Recettes', url: '/recettes', picto: 'austral-picto/book', text: 'Toutes les recettes, par saison.'},
  {entitled: 'Chefs', url: '/chefs', picto: 'austral-picto/user', text: 'Ceux qui les ont écrites.'},
] }}"/>

<twig:Austral:LabeledStatus label="Build">
  <twig:Austral:Status status="success" value="Réussi"/>
</twig:Austral:LabeledStatus>

<twig:Austral:Picture original="/images/tarte.webp" alt="Tarte aux pommes" sources="{{ [
  {media: '(max-width: 640px)', srcset: '/images/tarte-640.webp'},
] }}"/>
```

- Les états sont toujours `success`, `warning`, `error`, `info` et `neutral`.
- Dans une tuile, `text` est une courte description sous le titre, et `value` un chiffre au-dessus : `{entitled: 'Recettes', value: 128}`. Une tuile sans `url` n'est ni un lien ni un bouton.
- `keyname` identifie un sous-menu : il est obligatoire avec `children`, et unique dans la page.
- Les textes du menu et du fil d'Ariane passent par la traduction, domaine `austral`. Un texte sans traduction s'affiche tel quel.
- `Austral:SelectStatus` envoie par défaut en GET. Pour modifier une donnée, mettez toujours `method="post"` et un jeton.
- `additional` ajoute un texte à droite du bouton, en majuscules. Pour un chemin ou un code, gardez ses minuscules avec `additionalUppercase="{{ false }}"`.
- `Austral:Buttons` accepte aussi une liste `children` : `entitled`, `href`, `htmlTag`, `theme`, `color`, `picto`… Pour d'autres attributs (`data-*`, `id`), utilisez le bloc `buttons`.

## Changer le HTML d'un composant

Copiez son template dans votre projet, au même chemin :

| Composant | Fichier du projet, dans `templates/bundles/AustralDesignBundle/` |
|-----------|------------------------------------------------------------------|
| `Austral:Tag` | `components/tag/tag.html.twig` |
| `Austral:Buttons` | `components/button/buttons.html.twig` |
| `Austral:Form:Fields:ChoiceList` | `components/form/fields/choice-list.html.twig` |

Gardez les attributs `data-*` et `aria-*` : le JavaScript les lit. Pour l'apparence seule, changez plutôt une [variable](theme.md#changer-un-composant).

## Tailles et couleurs par défaut

Elles sont dans un paramètre du conteneur. Votre valeur remplace le paramètre **entier** : recopiez toutes ses clés, données dans la [référence](reference.md#valeurs-par-défaut-des-composants).

## Storybook

Toutes les propriétés, tous les états et des exemples de chaque composant sont dans les stories du bundle, dossier `storybook/` :

| Dossier | Contenu |
|---------|---------|
| `Guides` | Installation, réglages, événements (en anglais) |
| `Guidelines` | Couleurs, polices, pictos, illustrations |
| `Components` | Une page par composant : propriétés, blocs, attributs, variables |

Le bundle fournit ces stories, pas l'application Storybook. Sans elle, lisez les fichiers `.mdx` : ce sont des textes.

Pour les afficher dans un projet, il faut :

1. une configuration Storybook (`.storybook/`) qui lit `vendor/austral/design-bundle/storybook`, avec le paquet npm `@sensiolabs/storybook-symfony-webpack5` : les stories l'importent pour afficher les composants Twig par Symfony ;
2. les listes de couleurs, de polices, de pictos et d'illustrations. Les stories les lisent dans `assets/export/`, à la racine du projet. Écrivez-les avec `configureAustralDesign(Encore, { exports: true })`.

N'ouvrez pas Storybook en production.
