# Référence

[Sommaire](README.md)

## Configuration

Toutes les clés sont facultatives. Voici les valeurs par défaut :

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    channels:
        web: { format: html, label: content_block.channels.web }
    template_root: content-block/
    template_namespaces: [AustralContentBlock]
    breakpoints:
        lg: { label: content_block.breakpoints.lg }
    categories:
        container: { label: content_block.categories.container }
        text: { label: content_block.categories.text }
        media: { label: content_block.categories.media }
        layout: { label: content_block.categories.layout }
        other: { label: content_block.categories.other }
    title_tags: [h1, h2, h3, h4, h5, h6, p, span]
    areas: {}
    style_axes: {}              # s'ajoutent aux axes fournis
    layout_max_depth: 2
    cache:
        enabled: false          # true dans la recipe
    preview:
        build: ~
        entries: []
        scripts: false
    embed:
        allowed_hosts:
            - www.youtube.com
            - youtube.com
            - youtu.be
            - www.youtube-nocookie.com
            - youtube-nocookie.com
            - vimeo.com
            - player.vimeo.com
            - www.google.com
            - www.openstreetmap.org
    wysiwyg:
        sanitizer: ~
    mcp:
        models: false           # l'IA crée et modifie les composants
    entities:
        component: App\Entity\Austral\ContentBlockBundle\Component
        component_value: App\Entity\Austral\ContentBlockBundle\ComponentValue
        editor_component: App\Entity\Austral\ContentBlockBundle\EditorComponent
        editor_component_type: App\Entity\Austral\ContentBlockBundle\EditorComponentType
        library: App\Entity\Austral\ContentBlockBundle\Library
        library_translate: App\Entity\Austral\ContentBlockBundle\LibraryTranslate
        navigation: App\Entity\Austral\ContentBlockBundle\Navigation
        navigation_translate: App\Entity\Austral\ContentBlockBundle\NavigationTranslate
```

| Clé | Votre valeur | Détail |
|-----|--------------|--------|
| `channels` | S'ajoute | [Les canaux](templates.md#les-canaux) |
| `template_root` | Remplace | Dossier dans `templates/`, sans `..` |
| `template_namespaces` | S'ajoute | Sans `@`. `AustralContentBlock` reste autorisé |
| `breakpoints` | S'ajoute | De la plus petite à la plus grande. `base` est interdit. [Largeurs](composants.md#ajouter-un-axe-une-valeur-ou-une-largeur) |
| `categories` | S'ajoute | [Les catégories](composants.md#les-catégories) |
| `title_tags` | Remplace | Aussi permis : `div`, `strong` |
| `areas` | S'ajoute | [Plusieurs zones](editeur.md#plusieurs-zones) |
| `style_axes` | S'ajoute, clé par clé | [Les styles](composants.md#les-styles) |
| `layout_max_depth` | Remplace | 1 au moins |
| `cache.enabled` | Remplace | Demande aussi `austral_cache.enabled` |
| `preview` | Remplace | [L'aperçu](administration.md#laperçu) |
| `embed.allowed_hosts` | Remplace | Hôtes seuls, sans `https://` ni `*` |
| `wysiwyg.sanitizer` | Remplace | Service `HtmlSanitizerInterface`. Vide : la [règle `html`](../../entity-bundle/fr/nettoyage-des-textes.md) d'entity-bundle |

Les noms de canaux, de largeurs, de catégories et d'axes commencent par une minuscule et contiennent minuscules, chiffres, `_` et `-`.

### Fichiers

Deux règles d'envoi, à changer dans `austral_entity_file.uploads` :

| Règle | Utilisée par | Taille | Visibilité |
|-------|--------------|--------|------------|
| `editor_component` | Image d'un composant ou d'une bibliothèque | 8 Mo | Publique |
| `content_block_file` | Fichiers des blocs | 100 Mo | [Privée](champs.md#les-fichiers-sont-privés) |

Les images des blocs suivent la règle `default_image`.

## Commandes

Le bundle n'a pas de commande. Celles-ci servent à ses utilisateurs :

| Commande | Rôle |
|----------|------|
| `austral:admin:roles` | Crée les rôles des modules |
| `austral:cache:rebuild --render` | Vide le cache des blocs, et les autres rendus |
| `austral:entity-file:visibility` | Déplace les fichiers après un changement de visibilité |

## Twig

| Fonction ou filtre | Résultat |
|--------------------|----------|
| `austral_content_block(objet, zone = 'master', options = {})` | Les blocs d'une zone. Rien si l'objet est `null` |
| `austral_library(clé, options = {})` | Une bibliothèque |
| `austral_navigation(clé, options = {})` | Une navigation |
| `austral_content_block_image_url(image, type = 'original', mode = 'resize', largeur, hauteur)` | Adresse [signée](../../entity-file-bundle/fr/images.md#des-adresses-signées) d'une image. N'en changez pas la taille à la main : rappelez la fonction |
| `austral_content_block_object(référence)` | L'entité, ou `null` |
| `austral_content_block_objects(références)` | Les entités |
| `texte\|austral_content_block_wysiwyg` | Texte enrichi, nettoyé |

Les options sont décrites dans [Les options d'affichage](templates.md#les-options-daffichage).

Réservées aux templates de l'administration : `austral_content_block_name`, `austral_content_block_preview_url`, `austral_content_block_preview_sandbox`, `austral_content_block_link_selector_url`, `austral_content_block_link_label`, `austral_content_block_library_url`.

## Services

| Alias public | Classe (`Austral\ContentBlockBundle\…`) | Rôle |
|--------------|-----------------------------------------|------|
| `austral.content_block.renderer` | `Render\ContentBlockRenderer` | Afficher |
| `austral.content_block.loader` | `Loader\ComponentLoader` | Lire les blocs |
| `austral.content_block.library_loader` | `Loader\LibraryLoader` | Lire une bibliothèque ou une navigation |
| `austral.content_block.cache` | `Cache\ContentBlockCache` | `isEnabled()`, `clear()`. Avec cache-bundle |
| `austral.entity_manager.content_block.editor_component` | | Entity manager des composants |
| `austral.entity_manager.content_block.library` | | Entity manager des bibliothèques |
| `austral.entity_manager.content_block.navigation` | | Entity manager des navigations |

Les classes s'injectent aussi dans un constructeur, comme `Placement\PlacementRules`, `Area\AreaRegistry` et `Render\RenderContextFactory`.

| `ContentBlockRenderer` | Rôle |
|------------------------|------|
| `renderObject($object, $area, $options)` | Une zone |
| `renderLibrary($keyname, $options)`, `renderNavigation($keyname, $options)` | Une bibliothèque, une navigation |
| `renderTree($tree, $context)`, `normalize($tree, $context)` | Un arbre déjà chargé, en texte ou en tableau |

## Événements

Le bundle n'envoie pas d'événement. Il écoute ceux-ci :

| Événement | Action |
|-----------|--------|
| `austral.admin.form.save_before` | Enregistre les blocs des éditeurs |
| `austral.entity_file.file_owner` | Dit à quelle entité appartient un fichier privé |
| `austral.cache.rebuild` | Vide son cache |
| `austral.entity_manager.duplicate` | Copie les blocs d'une entité, les champs d'un composant |
| Doctrine `preRemove`, `postRemove` | Protège les modèles utilisés, supprime les blocs |
| Doctrine `onFlush`, `postFlush` | Vide le cache de ce qui a changé, efface les fichiers des blocs supprimés |

Pour modifier la fiche d'un composant, d'une bibliothèque ou d'une navigation, utilisez les événements d'admin-bundle.

## Exceptions

Dans `Austral\ContentBlockBundle\Exception` :

| Exception | Quand |
|-----------|-------|
| `EditorComponentInUseException`, `LibraryInUseException` | Suppression d'un modèle utilisé. Étendent `ContentBlockInUseException` |
| `InvalidFieldValueException` | Valeur refusée par un type de champ |
| `UnknownChannelException` | Canal non configuré |
| `UnknownFieldTypeException` | Type de champ inconnu, demandé en PHP |
| `InvalidTemplateException` | Chemin de template refusé, demandé en PHP |

## Entités

| Entité | Table |
|--------|-------|
| `Component` | `austral_content_block_component` |
| `ComponentValue` | `austral_content_block_component_value` |
| `EditorComponent` | `austral_content_block_editor_component` |
| `EditorComponentType` | `austral_content_block_editor_component_type` |
| `Library`, `LibraryTranslate` | `austral_content_block_library`, `…_library_translate` |
| `Navigation`, `NavigationTranslate` | `austral_content_block_navigation`, `…_navigation_translate` |

Un bloc est rattaché par le nom court de la classe, l'identifiant et la zone de son entité. Renommer une classe laisse donc ses blocs orphelins : mettez à jour la colonne `object_classname`.

## Routes

Celles des modules, préfixées par `/austral-admin` :

| Adresse | Rôle |
|---------|------|
| `/navigation` | Navigations |
| `/content-block/editor` | Composants |
| `/content-block/library` | Bibliothèques |
| `/content-block/cache` | Vider le cache, en POST avec jeton CSRF |
| `/content-block-preview?block=…` | Aperçu d'un bloc |
| `/content-block-link-selector` | Sélecteur de lien, en JSON |
| `/content-block-restriction-choices` | Choix des restrictions, en JSON |

Avec plusieurs domaines, celles des navigations et des bibliothèques contiennent le domaine : `/navigation/{domaine}`.

Le bundle n'ajoute aucune route au site.

## Textes à traduire

Domaine `austral`. Le français et l'anglais sont fournis. À vous d'ajouter :

| Clé | Quand |
|-----|-------|
| `content_block.style_axes.<axe>.label` | Axe ajouté |
| `content_block.style_axes.<axe>.values.<valeur>` | Valeur ajoutée |
| `content_block.field_types.<type>` | Type de champ ajouté |
| Le `label` d'un canal, d'une largeur, d'une catégorie ou d'une cible | Si c'est une clé |
