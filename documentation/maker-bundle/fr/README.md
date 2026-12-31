# maker-bundle

`austral/maker-bundle` écrit le code de départ d'un contenu Austral : son entité, puis son module d'administration.

Il ajoute deux commandes à [MakerBundle de Symfony](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html). Le code généré est à vous : vous le modifiez librement, il ne dépend plus du bundle.

| Commande | Ce qu'elle crée |
|----------|-----------------|
| `austral:make:entity` | L'entité, son repository, son entity manager, et sa traduction si besoin |
| `austral:make:admin` | La classe Admin : liste, filtres et formulaire tirés des champs de l'entité |

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier contenu |
| [Générer une entité](entite.md) | Tous | Questions, options, entité traduite, fichiers, domaines |
| [Générer un module](module-admin.md) | Tous | Ce qui est généré pour chaque champ, ce qu'il faut compléter |
| [Référence](reference.md) | Tous, auteurs de bundles | Options, fichiers, messages d'erreur, ajouter une question |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4, avec un projet qui a `bin/console`
- entity-bundle et Doctrine ORM, pour `austral:make:entity`
- admin-bundle, pour `austral:make:admin`

## Installation

Le bundle ne sert qu'au développement :

```bash
composer require --dev austral/maker-bundle
```

Sans Symfony Flex, déclarez les deux bundles dans `config/bundles.php`, pour `dev` seulement :

```php
return [
    // ...
    Symfony\Bundle\MakerBundle\MakerBundle::class => ['dev' => true],
    Austral\MakerBundle\AustralMakerBundle::class => ['dev' => true],
];
```

Le bundle n'a pas de configuration.

## Premier contenu

Une recette avec un titre, un texte, un nombre de personnes et un état de publication, gérée dans l'administration.

### 1. Tout générer

```bash
php bin/console austral:make:entity Recipe --admin
```

La commande pose ses questions l'une après l'autre :

1. Les capacités : dates, traduction, fichiers, domaines, blocs de contenu. Répondez `yes` à la première (dates de création et de modification), `no` aux autres.

2. « Add the fields of Recipe now with make:entity? » : répondez `yes`. C'est la commande de Symfony qui demande alors chaque champ :

   | Nom | Type | Peut être vide |
   |-----|------|----------------|
   | `title` | `string`, 255 | `no` |
   | `content` | `text` | `yes` |
   | `servings` | `integer` | `yes` |
   | `isPublished` | `boolean` | `no` |

3. Le module parent dans l'administration : laissez vide.

Vous obtenez :

```
src/Entity/Recipe.php
src/Repository/RecipeRepository.php
src/EntityManager/RecipeEntityManager.php
src/Admin/RecipeAdmin.php
translations/austral.en.yaml
translations/austral.fr.yaml
```

### 2. Créer la table

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

Le module est déjà là : `/austral-admin/recipe`, avec sa liste, sa recherche, son formulaire et ses actions.

### 3. Compléter

Deux choses restent à faire à la main.

**Le nom d'une recette.** L'entité générée s'affiche avec son identifiant. Changez sa méthode `__toString()` : elle donne le titre de la page de modification et le texte des listes déroulantes.

```php
public function __toString(): string
{
  return (string) $this->title;
}
```

**Les textes.** Les noms sont écrits en anglais, même dans le fichier français, et les champs n'ont pas de titre :

```yaml
# translations/austral.fr.yaml
pages:
  names:
    recipe:
      singular: Recette
      plural: Recettes
fields:
  title:
    entitled: Titre
  content:
    entitled: Préparation
  servings:
    entitled: Nombre de personnes
  isPublished:
    entitled: Publiée
```

> Si la liste affiche `fields.title.entitled`, c'est que cette traduction manque.

## Deux commandes séparées

Avec `--admin`, le module est créé tout de suite, à partir des champs saisis à ce moment. Quand l'entité a besoin d'être complétée à la main (relations, fichiers, traduction), lancez la seconde commande à la fin :

```bash
php bin/console austral:make:entity Recipe
# ... vous complétez l'entité
php bin/console austral:make:admin Recipe
```

## Place dans Austral

```
MakerBundle de Symfony  ←  maker-bundle
```

Il fonctionne avec ce qui est installé : une question n'apparaît que si son bundle est présent.
