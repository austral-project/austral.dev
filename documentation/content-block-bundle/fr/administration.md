# L'administration

[Sommaire](README.md)

## Les modules

Ils sont ajoutés sans configuration :

| Module | Adresse | Rôle de base |
|--------|---------|--------------|
| Navigations | `/austral-admin/navigation` | `ROLE_NAVIGATION` |
| Éditeurs de composant | `/austral-admin/content-block/editor` | `ROLE_CONTENT_BLOCK_EDITOR` |
| Bibliothèques | `/austral-admin/content-block/library` | `ROLE_CONTENT_BLOCK_LIBRARY` |

Chacun a aussi les rôles habituels : `_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE`, `_CHANGE`.

Quatre autres rôles donnent accès à un outil de l'éditeur, sans page dans le menu :

| Rôle | Sans lui |
|------|----------|
| `ROLE_CONTENT_BLOCK_PREVIEW` | Pas d'aperçu |
| `ROLE_CONTENT_BLOCK_LINK_SELECTOR` | Impossible de choisir un lien interne |
| `ROLE_CONTENT_BLOCK_RESTRICTION_CHOICES` | Les listes d'une restriction ne se remplissent pas quand on choisit une classe |
| `ROLE_CONTENT_BLOCK_CACHE` | Pas de bouton « Vider le cache des blocs ». Celui du tableau de bord demande aussi `ROLE_CONTENT_BLOCK_EDITOR_EDIT` |

```bash
php bin/console austral:admin:roles
```

crée ces rôles en base. Donnez-les ensuite aux groupes :

| Personne | Rôles |
|----------|-------|
| Contributeur | Ceux de vos modules, aperçu, sélecteur de lien |
| Responsable du menu | En plus, `ROLE_NAVIGATION` et `ROLE_NAVIGATION_EDIT` |
| Intégrateur | En plus, composants, bibliothèques, choix des restrictions, cache |

Modifier un bloc demande seulement le droit de modifier son entité.

### Désactiver un module

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        navigation: { enabled: false }
        content-block:
            children:
                library: { enabled: false }
```

### Dupliquer

| Élément | La copie |
|---------|----------|
| Composant | Tous ses champs, une clé libre (`intro-2`), désactivée |
| Bibliothèque, navigation | Toutes ses langues et leurs blocs, une clé libre (`header-2`), désactivée dans chaque langue |
| Vos entités avec des blocs | L'entité et ses blocs |

Les images et les documents des blocs sont copiés : supprimer l'original ne change rien à la copie. Une bibliothèque posée dans le contenu n'est pas copiée, la copie affiche la même.

## Utiliser l'éditeur

| Action | Comment |
|--------|---------|
| Ajouter | « Ajouter un conteneur » ou « Ajouter un bloc », puis cliquer ou glisser. Le `+` entre deux blocs insère à cet endroit |
| Déplacer | Glisser-déposer, ou « Monter » et « Descendre » |
| Dupliquer, désactiver, supprimer | Barre d'outils du bloc. Sur un téléphone, bouton « ⋮ » |
| Styles, ancre, classe CSS | « Paramètres » |
| Voir le résultat | « Aperçu » |

- Le panneau ne montre que ce qui est [permis à cet endroit](composants.md#où-placer-un-composant).
- Rien n'est enregistré avant le bouton « Enregistrer » de la page.
- Un bloc désactivé reste dans l'éditeur, mais pas sur le site.
- Une bibliothèque posée dans la page se modifie dans son module, avec le bouton « Modifier la bibliothèque ».
- Un contributeur [limité à certains sites](../../domain-bundle/fr/administration.md#une-équipe-par-site) ne choisit que leurs contenus dans les champs et les liens.
- Tout se fait aussi au clavier. `Échap` ferme un panneau.

L'ancre commence par une lettre. Elle donne une adresse comme `/recettes/crepes#ingredients`, si le template affiche `anchor`.

## L'aperçu

Il montre le bloc **enregistré**, dans un cadre isolé. Une modification en cours n'y apparaît pas. Vous choisissez la largeur : mobile (375 px), tablette (768 px) ou bureau (1280 px). Si votre écran est plus étroit, l'aperçu est réduit, sans changer la mise en page du bloc.

Par défaut, il n'a aucun style. Donnez-lui ceux de votre site, construits avec Webpack Encore :

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    preview:
        build: '%kernel.project_dir%/public/build/site/entrypoints.json'
        entries: [site]
        scripts: false
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `build` | `null` | Fichier `entrypoints.json` du site. Sans lui, celui de l'administration |
| `entries` | `[]` | Entrées à charger |
| `scripts` | `false` | Charge aussi les scripts |

Avec `scripts: true`, le cadre est isolé de l'administration. Les polices du site doivent alors être servies avec `Access-Control-Allow-Origin: *`.

Le bloc est placé comme sur le site : dans `<main>`, puis dans l'enveloppe de sa zone, `content-block-area--<zone>`. Vos styles écrits pour ces éléments s'appliquent donc.

Pour ajouter une classe au `<body>` ou une enveloppe, remplacez `templates/bundles/AustralContentBlockBundle/admin/preview/preview.html.twig`. Il reçoit `content`, `block`, `area`, `stylesheets` et `javascripts`.

> Après une mise à jour du bundle, lancez `php bin/console assets:install` : l'aperçu a son propre fichier CSS.

## Les textes des composants

Le nom d'un composant, ses variantes, ses champs et leurs choix sont saisis dans la **première** langue de `austral_admin.languages.interface`. Des champs permettent de les traduire dans les autres. Sans traduction, le texte d'origine s'affiche.

Ces textes ne concernent que l'administration. Le libellé d'un choix sur le site est toujours celui d'origine.

## L'état de la configuration

La page « État de la configuration » liste les zones déclarées par entité. Elle signale une zone qui a des blocs mais n'est plus déclarée : déclarez-la de nouveau, ou déplacez ses blocs.
