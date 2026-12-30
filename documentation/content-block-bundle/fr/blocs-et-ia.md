# Les blocs et l'IA

[Sommaire](README.md)

Avec admin-bundle et [mcp-bundle](../../mcp-bundle/fr/README.md), une IA connectée compose les pages : elle ajoute un bloc, change un texte, déplace une section. Elle passe par l'éditeur de l'administration, avec les mêmes règles et les droits de son utilisateur.

## L'activer

Rien n'est à écrire. Ouvrez un module dont le formulaire a un [éditeur de blocs](editeur.md) :

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    modules:
        recipes:
            admin_module: recipes
```

Trois outils s'ajoutent à ceux du module :

| Outil | Ce qu'il fait | Droit nécessaire |
|-------|---------------|------------------|
| `content_block_components` | Donne les composants : à quoi ils servent, leurs champs, leurs variantes | Accès à l'administration |
| `recipes_blocks_get` | Lit les blocs d'une zone, et ce qui peut être ajouté à chaque endroit | Ouvrir le module |
| `recipes_blocks_update` | Change les blocs d'une zone | Modifier |

> **Remplissez la description de vos [composants](composants.md#la-fiche).** C'est elle qui dit à l'IA quand utiliser « Citation » plutôt que « Encadré ».

## Ce que l'IA peut faire

`recipes_blocks_update` reçoit une liste d'opérations, appliquées dans l'ordre :

| Opération | Effet |
|-----------|-------|
| `add` | Ajoute un bloc ou une bibliothèque, avec ses valeurs et ses blocs enfants |
| `update` | Change les valeurs, la variante, les styles, l'ancre, ou désactive le bloc |
| `move` | Déplace un bloc et son contenu |
| `duplicate` | Copie un bloc et son contenu, fichiers compris |
| `remove` | Supprime un bloc et son contenu |

```json
{
  "id": "0193…",
  "area": "master",
  "operations": [
    {"op": "add", "component": "text", "parent": "0193…a1", "values": {"title": {"tag": "h2", "content": "Les ingrédients"}}},
    {"op": "update", "id": "0193…c3", "enabled": false}
  ]
}
```

- **Tout ou rien.** Une seule erreur, et rien n'est enregistré. L'IA reçoit l'erreur de chaque opération.
- Une image ou un document se donne par son adresse en `https`. Le fichier est [importé et contrôlé](../../entity-file-bundle/fr/fichiers-en-php.md#importer-un-fichier-depuis-une-adresse). Une nouvelle image demande un texte alternatif.
- Un lien vers un contenu que l'utilisateur ne peut pas choisir est refusé.
- Le HTML des textes enrichis est nettoyé.

Un appel est limité à 50 opérations, 256 Ko de texte et 20 fichiers. Une zone contient 300 blocs au plus.

## Créer des composants

En option, l'IA peut aussi créer et modifier les [composants](composants.md) eux-mêmes : leurs champs, leurs variantes, leurs styles et l'endroit où ils sont permis.

```yaml
# config/packages/austral_content_block.yaml
austral_content_block:
    mcp:
        models: true       # false par défaut
```

| Outil | Ce qu'il fait | Droit sur le module des composants |
|-------|---------------|------------------------------------|
| `content_block_model_get` | Lit un composant, et dit combien de blocs l'utilisent | Ouvrir |
| `content_block_model_create` | Crée un composant complet | Créer |
| `content_block_model_update` | Ajoute, change, déplace ou retire des champs | Modifier |

L'IA enregistre par le même formulaire que vous. **Un contenu existant n'est pas perdu** : retirer un champ rempli, une variante utilisée ou un emplacement qui contient des blocs est refusé.

- L'IA n'écrit pas le template. Elle est prévenue s'il n'existe pas encore : à vous de l'ajouter au projet.
- Un nom technique qui change donne un avertissement, car vos templates l'utilisent peut-être.
- L'image et le picto du composant se règlent dans l'administration.

> Ces outils changent la structure du site. Ouvrez-les sur un environnement de développement, plutôt qu'en production.

## Fermer une zone ou un outil

```yaml
austral_mcp:
    modules:
        recipes:
            admin_module: recipes
            fields:
                exclude: [ contentBlocks_footer ]   # la zone « footer »
        news:
            admin_module: news
            extra_actions:
                blocks_update: false                # lecture seule
```

`blocks_get: false` retire aussi la lecture. `actions: { update: false }` ne concerne que `news_update` : les blocs se ferment à part.

> Les changements sont visibles sur le site dès l'enregistrement, si la page est publiée. Pour relire avant, faites travailler l'IA sur une page en brouillon.
