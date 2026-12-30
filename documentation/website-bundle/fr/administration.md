# L'administration

[Sommaire](README.md)

Avec admin-bundle, tout apparaît seul. Les adresses supposent l'administration sous `/austral-admin`.

## Les modules

| Module | Adresse | Contenu |
|--------|---------|---------|
| Pages | `/pages-manage` | L'arbre des pages |
| Configuration > Configuration | `/config/config` | Les [variables](reglages-du-site.md#les-variables) |
| Configuration > Réseaux sociaux | `/config/social-network` | Les [comptes du site](reglages-du-site.md#les-réseaux-sociaux) |

Les pages et les réseaux sociaux ont [une liste par domaine](../../domain-bundle/fr/administration.md#une-liste-par-domaine). Avec un seul domaine, elle s'ouvre directement.

Le tableau de bord reçoit un bouton « Créer une page ».

## La liste des pages

L'accueil est en haut, puis les pages en arbre, sur quatre niveaux. La recherche porte sur le nom et la clé.

Glissez une page pour changer son ordre, ou pour la placer sous une autre. Une confirmation rappelle que les adresses de la page et de ses sous-pages vont changer. Les anciennes sont redirigées.

Il faut le droit de modifier les pages. Un accueil ne se déplace pas, et une page ne va pas sous une page d'un autre site.

## Le formulaire d'une page

| Partie | Contenu |
|--------|---------|
| Colonne de droite | Statut, parent, modèle |
| Informations générales | Nom de la page, et titre H1 s'il n'y a pas de bannière |
| Présentation dans les listes | Résumé, image |
| Bannière | Titre H1, puis [la bannière](blocs-et-menus.md#la-bannière) |
| Vos zones | Un éditeur par [zone](blocs-et-menus.md#les-zones-dune-page) |
| Contenu | Les blocs de la page |
| SEO | Ajouté par [seo-bundle](../../seo-bundle/fr/administration.md#dans-le-formulaire-dune-entité) |

Pour `ROLE_ROOT` seulement :

| Champ | Rôle |
|-------|------|
| Est une homepage | Fait de la page l'accueil du site. Refusé si le site en a déjà un |
| Clé | Vide, elle est créée avec le nom et l'identifiant. Un nom long est raccourci |
| Picto Austral | Picto de la page dans l'arbre, comme `austral-picto-book` |
| Liaison d'entité | [Classes](etendre.md#une-recette-sous-une-page) placées sous la page |

## Depuis le site

Avec `<twig:Austral:QuickEdit/>` dans le modèle du site, une personne qui peut modifier une page change son nom, son titre H1 et le [SEO de son adresse](../../seo-bundle/fr/administration.md#depuis-le-site) sans quitter la page. Le chemin de l'adresse ne suit pas le nom. L'installation est dans [Modifier depuis le site](../../admin-bundle/fr/modifier-depuis-le-site.md).

## Les droits

| Rôle | Permet |
|------|--------|
| `ROLE_PAGES_MANAGE` | Voir les pages. Obligatoire pour les suivants |
| `ROLE_PAGES_MANAGE_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE`, `_CHANGE` | Créer, modifier et trier, dupliquer, supprimer, changer une valeur depuis la liste |
| `ROLE_CONFIG_CONFIG`… | Gérer les variables. En plus, `_DOWNLOAD` pour l'export CSV |
| `ROLE_CONFIG_SOCIAL_NETWORK`… | Gérer les réseaux sociaux |

Les lignes avec « … » ont les mêmes suites que les pages. Créez ces rôles en base :

```bash
php bin/console austral:admin:roles
```

Pour choisir un lien interne ou voir un aperçu, un contributeur a aussi besoin des [rôles de l'éditeur](../../content-block-bundle/fr/administration.md#les-modules).

> Les droits portent sur le module, pas sur une page ni sur un domaine.

## Modifier les modules

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        page:
            navigation: { position: 1 }
        config:
            children:
                config: { disabledActions: [delete] }
                social_network: { enabled: false }
```

Les clés sont `page`, `config/config` et `config/social_network`. Toutes les options sont dans [admin-bundle](../../admin-bundle/fr/modules.md#modifier-un-module-dun-bundle).

Ici, le bouton « Supprimer » des variables est retiré : personne n'efface un réglage utilisé par une page.

`truncate: true` ajoute aux pages l'action « Tout supprimer ». Elle supprime chaque page avec ses sous-pages.

Pour ajouter un champ au formulaire d'une page, écoutez `austral.admin.form.configure` : voir [Étendre](etendre.md#ajouter-un-champ-aux-pages).
