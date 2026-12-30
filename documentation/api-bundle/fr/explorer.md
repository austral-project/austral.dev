# Explorer l'API

[Sommaire](README.md)

Avec admin-bundle, le module **API > Explorer l'API** montre tout ce que l'API donne, et permet de l'essayer sans écrire une ligne de code.

## Ce que la page montre

| Partie | Contenu |
|--------|---------|
| Entrées | Chaque adresse de l'API, [vos contenus](etendre.md) compris |
| Paramètres | Ceux de l'entrée choisie, avec la langue et le site |
| Réponse | Le JSON, son code, sa durée et son poids |
| Champs de la réponse | Le nom et le type de chaque champ |

## Essayer

1. Choisissez une entrée, par exemple « Pages ».
2. Remplissez les paramètres : `/recettes` dans « Adresse de la page ».
3. Cliquez sur « Essayer », ou sur « Essayer avec les brouillons ».

Vous n'avez pas de jeton à donner : ce sont les droits de votre compte qui comptent. La réponse est la même que celle de l'API. Elle est affichée une seule fois : rechargez la page, elle disparaît.

« Copier en curl » donne l'appel prêt à coller dans un terminal. Remplacez `<token>` par votre jeton.

## Le fichier OpenAPI

Le lien « openapi.json » télécharge la description de l'API. Ouvrez-la dans Bruno, Postman ou Insomnia, ou servez-vous-en pour générer un client TypeScript.

## Les droits

Au départ, seul un compte root voit cette page. Donnez les [rôles](reference.md#table-et-droits) à un groupe pour l'ouvrir à un développeur du front.

« Essayer avec les brouillons » a son propre rôle.

Un contributeur limité à un site ou à une langue ne lit que les siens : les autres répondent 404.

> **Vos propres contenus ne suivent cette limite que s'ils tiennent compte de la langue et du site demandés**, avec `getLanguage()` et `getDomain()`.
