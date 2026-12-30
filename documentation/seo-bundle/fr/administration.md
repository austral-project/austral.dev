# Dans l'administration

[Sommaire](README.md)

Avec admin-bundle, tout apparaît seul. Les adresses de cette page supposent l'administration sous `/austral-admin`.

## Le menu Seo

| Module | Adresse | Contenu |
|--------|---------|---------|
| Urls | `/seo/url` | Toutes les adresses, en arbre, une partie par langue ou domaine |
| Optimisation du SEO | `/seo/seo` | Titres, descriptions et chemins de nombreuses pages dans un seul formulaire |
| Redirections | `/seo/redirection` | [Redirections](pages-et-liens.md#les-redirections) automatiques et manuelles |
| Listes de mots de passe | `/seo/password-list` | Mots de passe des [pages protégées](protection.md) |
| Données structurées | `/seo/json-ld` | [JSON-LD](donnees-structurees.md) du site |

Une adresse ne se crée pas et ne se supprime pas ici : elle suit son entité.

## Dans le formulaire d'une entité

Une entité qui a `#[UrlParameterObject]` reçoit :

- son **statut** ;
- une partie SEO par langue : aperçu du résultat Google, chemin, titre et description avec un compteur de caractères, moteurs de recherche, réseaux sociaux, protection ;
- un bouton pour ouvrir chaque page publiée ;
- le nombre de données structurées de la page.

Avec plusieurs langues, le statut général change toutes les adresses d'un coup. Chacune a aussi le sien.

> Une personne qui modifie les recettes modifie aussi leur statut et leur SEO : aucun rôle du menu Seo n'est demandé. Seule la protection demande un rôle à part.

Le compteur se règle ainsi. C'est un conseil, pas une limite :

```yaml
# config/packages/austral_seo.yaml
austral_seo:
    nb_characters:
        ref_title: 70
        ref_description: 150
```

## Depuis le site

Avec le composant `<twig:Austral:QuickEdit/>` d'admin-bundle, une personne connectée [modifie la page depuis le site](../../admin-bundle/fr/modifier-depuis-le-site.md). Pour l'adresse affichée, et elle seule : statut, titre et description avec l'aperçu Google, moteurs de recherche, protection.

Il faut le droit de modifier l'entité. Sans `ROLE_SEO_PROTECTION`, la protection est visible mais ne se change pas.

## Dans la liste d'une entité

- Une colonne de statut par langue, modifiable depuis la liste.
- Une colonne « Accès de l'url », avec un cadenas pour les pages protégées.
- Un filtre par statut.

Ces colonnes s'ajoutent après les vôtres.

## L'optimisation du SEO

La page affiche 100 adresses à la fois, pour une langue et un type de page. Trois onglets : titres et descriptions, chemins, résultats Google. Un seul bouton enregistre les trois.

Un chemin changé ici crée aussi sa redirection.

> Si un message parle de `max_input_vars`, rien n'a été enregistré : le serveur PHP limite le nombre de champs. Augmentez cette valeur dans `php.ini`, à 3000 par exemple.

## Les droits

| Rôle | Permet |
|------|--------|
| `ROLE_SEO` | Ouvrir le menu Seo |
| `ROLE_SEO_URL` | Voir les adresses et l'optimisation du SEO |
| `ROLE_SEO_URL_EDIT` | Les modifier |
| `ROLE_SEO_URL_CHANGE` | Changer un statut depuis une liste |
| `ROLE_SEO_REDIRECTION`… | Gérer les redirections |
| `ROLE_SEO_PASSWORD_LIST`… | Gérer les listes de mots de passe |
| `ROLE_SEO_JSON_LD`… | Gérer les données structurées |
| `ROLE_SEO_PROTECTION` | Changer la protection d'une page |
| `ROLE_SEO_PROTECTED_ACCESS` | Ouvrir les pages protégées, sur le site |

Un compte [limité à certains sites ou langues](../../security-bundle/fr/administration.md#une-équipe-par-site-ou-par-langue) ne voit que leurs adresses et leurs redirections.

Les lignes avec « … » ont aussi `_CREATE`, `_EDIT`, `_DUPLICATE`, `_DELETE` et `_CHANGE`. Les redirections ont en plus `_TRUNCATE`.

```bash
php bin/console austral:admin:roles
```

> La commande crée aussi les deux derniers rôles. Le dernier suit [`protection.role`](protection.md#qui-ouvre-une-page-protégée) : après un changement, relancez-la et donnez le nouveau rôle aux groupes. `ROLE_ROOT` a tous les droits.

## Modifier les modules

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        seo:
            children:
                passwordList: { enabled: false }
```

Les clés sont `url`, `optimization`, `redirection`, `passwordList` et `jsonLd`.

> Sans le module `url`, les statuts ne se changent plus depuis les listes, et l'optimisation du SEO passe en lecture seule.

## Le tableau de bord

Il compte les adresses publiées et les autres, et rappelle si le site est ouvert aux moteurs de recherche.
