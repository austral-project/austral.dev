# Valeurs et données personnelles

[Sommaire](README.md)

## Les valeurs avant et après

Elles sont lues au moment où Doctrine enregistre l'élément, pour `create`, `update`, `duplicate`, `change` et `sort`. Vous n'avez rien à ajouter à vos entités.

| Champ affiché | Ce que c'est |
|---------------|--------------|
| `title` | Un champ de l'élément |
| `title[fr]` | Le champ d'une traduction |
| `steps[Cuisson].duration` | Le champ d'un élément enregistré avec lui |
| `steps[Cuisson]` | Un élément ajouté ou retiré |

- Une entité est notée par son nom, un fichier par le sien, une collection par les noms qu'elle contient.
- Un texte long est coupé autour de la première différence, à 500 caractères.
- Une entrée garde 100 champs au plus.
- L'identifiant et les dates de création et de modification sont laissés de côté.

## Les valeurs masquées

Un champ dont le nom contient un de ces mots est noté `***`, avant comme après :

`password`, `passwd`, `pwd`, `passphrase`, `secret`, `token`, `credential`, `code`, `key`, `salt`, `hash`, `twofactor`, `iban`, `cardnumber`, `cvv`, `cvc`

Les majuscules et les séparateurs ne comptent pas : `apiKey` et `api_key` sont masqués. Les clés d'un champ JSON aussi. Ne sont pas masqués : `keyname`, `keywords` et les codes de pays, de langue et les codes postaux.

La valeur d'un réglage dont la **clé** annonce un secret, comme `smtp_password`, est masquée elle aussi.

Ajoutez vos mots :

```yaml
# config/packages/austral_activity.yaml
austral_activity:
    changes:
        ignored_fields: [phone, address, birthdate]
```

> Seul le **nom** du champ est lu. Un mot de passe écrit dans une description ou dans un titre est enregistré tel quel.

## Données personnelles

Une entrée dit ce qu'une personne nommée a fait. Ses valeurs peuvent aussi contenir les données d'autres personnes : un client, un membre. Avant de mettre en ligne :

1. **Prévenez** les utilisateurs de l'administration que leurs actions sont enregistrées.

2. **Masquez** les champs personnels inutiles avec `changes.ignored_fields`, ou n'enregistrez aucune valeur avec `changes.enabled: false`.

3. **Écartez** les modules inutiles :

   ```yaml
   austral_activity:
       modules:
           exclude: [members]    # chemins des modules, leurs enfants compris
   ```

4. **Choisissez une durée** avec `purge.after_days`, et [lancez la purge](journal.md#la-purge) chaque jour.

Pour n'enregistrer que certaines actions, donnez leur liste :

```yaml
austral_activity:
    actions: [create, update, delete, trash, restore, purge]
```
