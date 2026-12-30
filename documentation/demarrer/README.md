# Démarrer un projet Austral

Ce guide mène d'un dossier vide à un site en production : une administration, un premier contenu, une page publique.

Il s'adresse à un développeur Symfony qui ne connaît pas Austral.

## Ce qu'est Austral

Austral est un ensemble de bundles Symfony. Ils fournissent une administration et, si vous le voulez, un site public modifiable depuis cette administration.

- **Votre projet reste un projet Symfony.** Vos entités, vos contrôleurs, votre `security.yaml` et vos migrations vous appartiennent.
- **Vous écrivez surtout du PHP.** Une classe décrit la liste, les filtres et le formulaire d'un contenu. Austral fait les pages.
- **Vous prenez ce qu'il vous faut.** Chaque bundle a son rôle, et la plupart fonctionnent sans l'administration.

## Ce qu'on obtient

Le projet de départ, `austral/skeleton`, installe Symfony 7.4 avec :

| Dans l'administration | Fourni par |
|-----------------------|------------|
| Connexion, menu, tableau de bord, listes et formulaires | admin-bundle, design-bundle |
| Administrateurs, utilisateurs, groupes, droits | security-bundle |
| Modèles d'emails et historique des envois | email-bundle |
| Erreurs du site, regroupées et suivies | log-bundle |
| Domaines du site | domain-bundle |
| État de la configuration | admin-bundle |

Il contient aussi un `Dockerfile` et un `compose.yaml` prêts à construire les images de production.

Le site public n'est pas installé au départ : une commande l'[ajoute](site-public.md).

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Choisir ses bundles |
| [Installer](installer.md) | Tous | Avec PHP ou avec Docker, premier administrateur, problèmes courants |
| [Le premier module](premier-module.md) | Tous | Une recette : entité, liste, filtres, formulaire, textes, droits |
| [Le site public](site-public.md) | Tous | Pages, templates, liste des recettes |
| [Organiser le projet](organiser-le-projet.md) | Tous | Où mettre quoi, environnements, fichiers à commiter, tests |
| [Mettre en production](mise-en-production.md) | Mise en production | Variables, construction, worker, tâches, Docker, liste de contrôle |

Lisez les pages dans l'ordre : chacune continue le projet de la précédente.

## Choisir ses bundles

| Votre projet | À installer |
|--------------|-------------|
| Une administration seule, un outil interne | Le projet de départ, sans rien ajouter |
| Un espace membre | Le projet de départ, puis un second firewall : [premier espace membre](../security-bundle/fr/README.md#premier-exemple--un-espace-membre) |
| Un site complet | Le projet de départ, puis [website-bundle](site-public.md) |
| Un site fait avec Next.js ou Nuxt | La même chose, puis [api-bundle](../api-bundle/fr/README.md) |

Ensuite, au besoin :

| Besoin | Bundle |
|--------|--------|
| Contenus en plusieurs langues | [entity-translate-bundle](../entity-translate-bundle/fr/README.md), déjà installé |
| Images et documents | [entity-file-bundle](../entity-file-bundle/fr/README.md), déjà installé |
| Générer le code de départ d'un contenu | [maker-bundle](../maker-bundle/fr/README.md) |
| Choisir des pictos, ajouter les siens | [graphic-items-bundle](../graphic-items-bundle/fr/README.md) |
| Notifications, temps réel | [notify-bundle](../notify-bundle/fr/README.md) |
| Restaurer un élément supprimé | [trash-bundle](../trash-bundle/fr/README.md) |
| Savoir qui a modifié quoi | [activity-bundle](../activity-bundle/fr/README.md) |
| Moteur de recherche Elasticsearch | [elastic-search-bundle](../elastic-search-bundle/fr/README.md) |
| Donner les contenus à un site Next.js ou Nuxt | [api-bundle](../api-bundle/fr/README.md) |
| Laisser une IA lire et modifier des contenus | [mcp-bundle](../mcp-bundle/fr/README.md) |

Chacun s'ajoute plus tard avec `composer require austral/<nom>`. Sa recette Flex écrit la configuration, puis affiche ce qui reste à faire.

## Les bundles et leurs couches

Un bundle ne dépend que de ceux des lignes au-dessus, ou de sa propre ligne. Composer les installe pour vous.

| Couche | Bundles | Rôle |
|--------|---------|------|
| Socle | [contracts](../contracts/fr/README.md), [tools](../tools-bundle/fr/README.md) | Interfaces et outils communs |
| Données | [entity](../entity-bundle/fr/README.md), [entity-translate](../entity-translate-bundle/fr/README.md), [entity-file](../entity-file-bundle/fr/README.md) | Entités, traductions, fichiers |
| Interface | [form](../form-bundle/fr/README.md), [list](../list-bundle/fr/README.md), [filter](../filter-bundle/fr/README.md), [design](../design-bundle/fr/README.md) | Formulaires, listes, filtres, apparence |
| Services | [http](../http-bundle/fr/README.md), [cache](../cache-bundle/fr/README.md), [security](../security-bundle/fr/README.md), [email](../email-bundle/fr/README.md), [log](../log-bundle/fr/README.md), [trash](../trash-bundle/fr/README.md), [activity](../activity-bundle/fr/README.md), [domain](../domain-bundle/fr/README.md), [seo](../seo-bundle/fr/README.md), [notify](../notify-bundle/fr/README.md), [elastic-search](../elastic-search-bundle/fr/README.md) | Un besoin chacun |
| Administration | [admin](../admin-bundle/fr/README.md), [graphic-items](../graphic-items-bundle/fr/README.md), [content-block](../content-block-bundle/fr/README.md), [mcp](../mcp-bundle/fr/README.md) | L'administration et ce qui l'étend |
| Publication | [website](../website-bundle/fr/README.md), [api](../api-bundle/fr/README.md) | Les pages publiques, ou leurs contenus en JSON |

Un bundle de la ligne « Services » ajoute ses modules à l'administration quand elle est installée. Il fonctionne aussi sans elle.

## Les mots à connaître

| Mot | Sens |
|-----|------|
| **Module** | Une entrée de l'administration : une adresse, un menu, des droits |
| **Classe Admin** | La classe qui décrit la liste, les filtres et le formulaire d'un module |
| **Entity manager** | Le service qui lit et enregistre une entité. Ce n'est pas celui de Doctrine, il s'appuie dessus |
| **Handler** | La classe qui prépare les données d'une page du site public |
| **Root** | L'administrateur qui a tous les droits |
