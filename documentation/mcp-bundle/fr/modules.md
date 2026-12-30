# Ouvrir des modules

[Sommaire](README.md)

Un module MCP reprend un module de l'administration et le donne à l'IA sous forme d'outils.

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    modules:
        recipes:
            admin_module: cooking/recipes
            description: 'Recettes de cuisine du site.'
            actions:
                update: false
            fields:
                exclude: [ internalNote ]
                descriptions:
                    content: 'Les étapes, dans une liste numérotée.'
```

| Option | Par défaut | Rôle |
|--------|------------|------|
| `admin_module` | obligatoire | Chemin du module dans l'administration |
| `description` | | Ce que contient le module, pour l'IA |
| `actions` | tout à `true` | `list`, `get`, `update` |
| `fields.exclude` | `[]` | Champs du formulaire cachés à l'IA |
| `fields.descriptions` | `[]` | Consigne pour un champ |
| `extra_actions` | `[]` | [Vos propres actions](outils.md#une-action-sur-un-module) |

- La clé (`recipes`) est libre. Elle devient le début du nom des outils.
- `admin_module` est le [chemin](../../admin-bundle/fr/modules.md#clé-adresse-nom-et-traduction) du module, celui de son adresse, avec ses parents.
- Le même module peut être ouvert deux fois, sous deux clés et avec des réglages différents.
- Il faut un module d'entités. Un module avec des variantes est refusé.

La configuration est vérifiée quand le cache est construit : un module inconnu donne une erreur tout de suite.

## Les outils fournis

| Outil | Ce qu'il fait | Droit nécessaire |
|-------|---------------|------------------|
| `recipes_list` | Liste les éléments, page par page, et cherche un texte | Ouvrir le module |
| `recipes_get` | Lit les champs d'un élément | Modifier |
| `recipes_update` | Change certains champs d'un élément | Modifier |

`recipes_get` demande le droit de modifier, car l'administration ne montre ces champs que dans le formulaire.

Un module dont le formulaire contient des blocs a deux outils de plus, `recipes_blocks_get` et `recipes_blocks_update` : voir [Les blocs et l'IA](../../content-block-bundle/fr/blocs-et-ia.md).

Il n'y a pas d'outil pour créer, dupliquer ou supprimer un élément. Écrivez une [action](outils.md) si vous en avez besoin.

### list

| Argument | Par défaut | Rôle |
|----------|------------|------|
| `page` | 1 | Page demandée |
| `limit` | 20 | Nombre par page, 100 au plus |
| `search` | | Texte cherché dans l'identifiant et les champs texte ouverts, sauf ceux de l'éditeur |

L'ordre est celui de la liste de l'administration. Chaque élément est donné avec son `id` et son `label`. Le `label` vient de la méthode `__toString()` de l'entité.

> `label` n'est pas filtré par `exclude`. Si `__toString()` contient un champ caché, l'IA le lit quand même.

### get et update

```json
{"name": "recipes_update", "arguments": {"id": "ef009fcf-…", "fields": {"title": "Tarte aux pommes"}}}
```

Seuls les champs envoyés changent. L'outil répond avec tous les champs après l'enregistrement.

Si une valeur est refusée par le formulaire, rien n'est enregistré et l'IA reçoit l'erreur de chaque champ.

## Les champs

L'IA voit les champs du **formulaire** du module, pas ceux de l'entité.

| Champ du formulaire | Valeur |
|---------------------|--------|
| Texte | Texte |
| Éditeur (`WysiwygField`) | HTML, [nettoyé](securite.md#le-html) |
| Oui / non | `true` ou `false` |
| Nombre | Nombre |
| Date, heure | Texte, au format du champ |
| Choix | Une valeur de la liste, ou plusieurs |
| Entité liée | Son identifiant, ou plusieurs |

Ne sont jamais donnés : les fichiers, les collections, les sous-formulaires et les mots de passe.

Un champ obligatoire vidé est refusé : l'IA reçoit « Cette valeur est obligatoire », et l'élément garde sa valeur.

## Bien décrire

L'IA choisit ses outils et remplit les champs d'après vos textes. La description d'un champ réunit, dans l'ordre :

1. l'aide du champ (`helper`) ;
2. l'option `mcp_description` du champ, dans la classe Admin ;
3. `fields.descriptions`, dans la configuration ;
4. le format, les valeurs possibles et « Obligatoire ».

```php
Field\TextField::create('title', [
  'mcp_description' => 'Titre affiché dans les résultats de recherche, 60 caractères au plus.',
]);
```

- Le titre du champ et le nom du module viennent des traductions de l'administration. Si elles manquent, l'IA lit `fields.title.entitled`.
- `description` et les textes des champs peuvent être des clés de traduction, dans le domaine `austral`.
- Tous ces textes sont dans la langue par défaut du site (`framework.default_locale`), pas dans celle de l'utilisateur.

## Contenu traduit

Pour une entité traduite, les trois outils ont un argument de plus, `language` :

| Outil | Sans `language` | Langue sans traduction |
|-------|-----------------|------------------------|
| `list` | Langue de l'utilisateur, sinon traduction de référence | L'élément est donné dans sa langue par défaut |
| `get` | Pareil | Erreur, avec les langues disponibles |
| `update` | Pareil | Erreur, rien n'est enregistré |

Les réponses donnent `language`, la langue lue, et `languages`, celles qui existent. L'IA ne peut pas créer une traduction. La recherche ne regarde pas les champs traduits.
