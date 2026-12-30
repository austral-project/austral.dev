# Le premier module

[Sommaire](README.md)

But : gérer des recettes dans l'administration. Une recette a un titre, une préparation, un nombre de personnes et un état de publication.

## 1. Générer le code

```bash
composer require --dev austral/maker-bundle
php bin/console austral:make:entity Recipe --admin
```

Répondez aux questions :

1. Dates de création et de modification : `yes`. Traduction, fichiers, domaines : `no`.

2. Ajouter les champs maintenant : `yes`, puis :

   | Nom | Type | Peut être vide |
   |-----|------|----------------|
   | `title` | `string`, 255 | `no` |
   | `content` | `text` | `yes` |
   | `servings` | `integer` | `yes` |
   | `isPublished` | `boolean` | `no` |

3. Module parent : laissez vide.

| Fichier créé | Rôle |
|--------------|------|
| `src/Entity/Recipe.php` | L'entité |
| `src/Repository/RecipeRepository.php` | Les requêtes, vide au départ |
| `src/EntityManager/RecipeEntityManager.php` | Le service qui lit et enregistre les recettes |
| `src/Admin/RecipeAdmin.php` | Le module : liste, filtres, formulaire |
| `translations/austral.fr.yaml`, `austral.en.yaml` | Le nom du module |

Ce code est à vous. Sans la commande, vous pouvez l'[écrire à la main](../entity-bundle/fr/README.md#premier-exemple).

## 2. Créer la table

```bash
php bin/console make:migration
php bin/console doctrine:migrations:migrate
```

Ouvrez `/austral-admin/recipe` : la liste, la recherche, la création, la modification, la copie et la suppression fonctionnent déjà.

## 3. Donner un nom aux recettes

L'entité générée s'affiche avec son identifiant. Changez une méthode :

```php
// src/Entity/Recipe.php
public function __toString(): string
{
  return (string) $this->title;
}
```

Ce texte sert de titre à la page de modification et aux listes de choix.

## 4. Régler la liste, les filtres et le formulaire

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use App\Entity\Recipe;
use App\EntityManager\RecipeEntityManager;
use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Attribute\AsAdminModule;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\AdminBundle\Event\QueryAdminEvent;
use Austral\FilterBundle\Filter\BooleanFilter;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Field\NumberField;
use Austral\FormBundle\Field\SwitchField;
use Austral\FormBundle\Field\TextareaField;
use Austral\FormBundle\Field\TextField;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\SwitchColumn;
use Austral\ListBundle\Column\ValueColumn;

#[AsAdminModule(
  name: 'Recettes',
  entityManager: RecipeEntityManager::class,
  entity: Recipe::class,
  picto: 'austral-picto/book',
  navigation: ['position' => 10],
)]
class RecipeAdmin extends Admin
{
  public function configureQuery(QueryAdminEvent $event): void
  {
    if ($event->is(QueryAdminEvent::CONTEXT_LIST))
    {
      $event->getQueryBuilder()->orderBy("{$event->getRootAlias()}.title");
    }
  }

  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new ValueColumn('title'))
      ->add(new ValueColumn('servings'))
      ->add(new SwitchColumn('isPublished', $event->toggle('isPublished')))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['title', 'content']]))
      ->add(new BooleanFilter('isPublished'));
  }

  public function configureFormMapper(FormAdminEvent $event): void
  {
    $event->getMapper()->addFieldset('generalInformation', 'fieldset.generalInformation')
      ->add(TextField::create('title', ['required' => true]))
      ->add(TextareaField::create('content'))
      ->add(NumberField::create('servings', ['integer' => true, 'min' => 1]))
      ->add(SwitchField::create('isPublished'));
  }
}
```

Par rapport au code généré :

| Changement | Effet |
|------------|-------|
| `picto`, `navigation` | Image et place dans le menu |
| `name` | Nom des droits en base. Le menu, lui, prend la traduction |
| `configureQuery()` | Liste triée par titre |
| `properties` | La recherche lit aussi la préparation |
| Options des champs | Titre obligatoire, nombre entier d'au moins 1 |

`$event->toggle()` permet de publier une recette depuis la liste, sans ouvrir le formulaire.

Pour aller plus loin : [colonnes](../list-bundle/fr/colonnes.md), [filtres](../filter-bundle/fr/filtres.md), [champs](../form-bundle/fr/champs.md), [mise en page du formulaire](../form-bundle/fr/mise-en-page.md), [classe Admin](../admin-bundle/fr/classe-admin.md).

## 5. Traduire les textes

Tous les textes de l'administration sont dans le domaine `austral` :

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

- `fields.<champ>.entitled` sert à la fois à la colonne, au filtre et au champ du formulaire.
- `updated` et `fieldset.generalInformation` sont déjà traduits par Austral.
- Un texte comme `fields.title.entitled` à l'écran signale une traduction manquante.

> **Ces clés sont communes à toute l'administration.** Changer `fields.title.entitled` le change aussi dans les autres modules. Pour un texte propre aux recettes, donnez l'option `label` au [champ](../form-bundle/fr/champs.md) ou à la [colonne](../list-bundle/fr/colonnes.md).

Pour des recettes en plusieurs langues, le contenu va dans une seconde entité : suivez [Une entité traduite](../maker-bundle/fr/entite.md#une-entité-traduite), sans l'option `--admin`, puis [Contenu traduit](../admin-bundle/fr/classe-admin.md#contenu-traduit).

## 6. Donner les droits

Votre compte est root : il voit tout. Les autres administrateurs n'ont que les droits reçus.

1. Créez les droits du module en base :

   ```bash
   php bin/console austral:admin:roles
   ```

2. Dans **Sécurité > Groupes**, ajoutez « Rédacteurs ». Dans la partie « Recettes », activez « Accès », « Créer » et « Modifier ».

3. Dans **Sécurité > Administrateurs**, ajoutez une personne. Donnez-lui le groupe « Rédacteurs », gardez le type « Admin », puis activez son compte.

Cette personne ne voit que le tableau de bord et les recettes. Elle ne peut pas en supprimer, et les autres adresses répondent 403.

Dans votre code, le droit se vérifie avec `is_granted('ROLE_RECIPE_EDIT')`. Tous les noms sont dans [Les droits](../admin-bundle/fr/droits.md).

## 7. Utiliser les recettes dans le code

Ajoutez vos requêtes au repository, puis une méthode à l'entity manager :

```php
// src/Repository/RecipeRepository.php
use Austral\EntityBundle\ORM\AustralQueryBuilder;

/**
 * @return array<array-key, Recipe>
 */
public function selectPublished(): array
{
  return $this->selectByClosure(function (AustralQueryBuilder $queryBuilder): void {
    $queryBuilder->andWhere('root.isPublished = :isPublished')
      ->setParameter('isPublished', true)
      ->orderBy('root.title', 'ASC');
  });
}
```

```php
// src/EntityManager/RecipeEntityManager.php
use App\Repository\RecipeRepository;

/**
 * @return array<array-key, Recipe>
 */
public function selectPublished(): array
{
  return $this->repository instanceof RecipeRepository ? $this->repository->selectPublished() : [];
}
```

Demandez `RecipeEntityManager` dans le constructeur de n'importe quel service ou contrôleur. La suite l'utilise pour [afficher les recettes sur le site](site-public.md).
