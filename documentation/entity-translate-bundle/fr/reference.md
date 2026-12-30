# Référence

[Sommaire](README.md)

## `#[Translate]`

À poser sur la classe du maître.

| Argument | Défaut | Rôle |
|----------|--------|------|
| `relationClass` | obligatoire | Classe des traductions, ou interface résolue par Doctrine |
| `fieldname` | `'translate'` | Sans effet dans le bundle aujourd'hui |

## Méthodes du maître

### Langue

| Méthode | Résultat |
|---------|----------|
| `setCurrentLanguage(?string $langue)` | Choisit la langue courante |
| `getLanguageCurrent()` | Langue courante, ou `null` |
| `getLanguages()` | Langues existantes, par ordre alphabétique |

### Lire les traductions

| Méthode | Résultat |
|---------|----------|
| `getTranslateCurrent()` | Traduction courante. Langue absente : copie provisoire de la référence |
| `getTranslateByLanguage('en')` | Traduction dans cette langue, ou `null` |
| `getTranslateReferent()` | Traduction de référence, ou `null` |
| `getTranslatesByLanguage()` | Tableau `['en' => …, 'fr' => …]` |
| `getTranslates()` | Collection Doctrine |

### Modifier les traductions

| Méthode | Effet |
|---------|-------|
| `createNewTranslateByLanguage()` | Crée une traduction vide dans la langue courante. À écrire dans votre entité |
| `getTranslateForWrite('title')` | Traduction où écrire. Crée la première, erreur si la langue n'existe pas. Protégée : à utiliser dans les setters de votre entité |
| `addTranslateByLanguage($traduction)` | Ajoute une traduction, sans vérifier les doublons |
| `setTranslateCurrent($traduction)` | L'ajoute et en fait la traduction courante |
| `removeTranslates($traduction)` | La retire de l'objet, pas de la base |
| `removeAllTranslates()` | Vide la liste de l'objet, pas la base |

## Méthodes de la traduction

`getMaster()` / `setMaster()`, `getLanguage()` / `setLanguage()`, `getIsReferent()` / `setIsReferent()`.

## Événements écoutés

| Événement | Action |
|-----------|--------|
| `postLoad` (Doctrine) | Donne au maître la langue de la requête |
| `onFlush` (Doctrine) | Supprime le maître quand sa dernière traduction est supprimée |
| `austral.entity_manager.duplicate` | Copie les traductions |
| `austral.event.entity.initialise.mapping` | Rattache au maître les attributs de la traduction |

Le bundle n'a ni commande, ni paramètre, ni service à appeler.

## Erreurs fréquentes

| Symptôme | Cause |
|----------|-------|
| `The field "…" of "…" cannot be written` | La langue n'existe pas encore, ou aucune langue n'est choisie. Voir [le piège](modifier.md#le-piège-à-connaître) |
| Une modification n'est pas enregistrée, sans erreur | Écriture par `getTranslateCurrent()` dans une langue absente. Même page |
| `Call to undefined method …::getTitle()` | Écrivez `$page->title` |
| Une page s'affiche dans une autre langue | Traduction absente : la [référence](lire.md#la-langue-de-référence) est montrée |
| `The field "…" is writable neither on … nor on its translation` | Faute de frappe, ou setter absent |
| `$translates must not be accessed before initialization` | `$this->translates = new ArrayCollection()` manque dans le constructeur |
| Un champ affiche toujours `null` | Nom mal écrit : la lecture ne lève pas d'erreur |

## Migrer depuis la 3.1

Les changements incompatibles sont dans le fichier `UPGRADE-4.0.md` du dépôt. À retenir :

- les interfaces viennent d'`Austral\Contracts\Translate` ;
- chaque maître doit avoir `getTranslateClassname()` ;
- lire un champ ne crée plus de traduction vide.
