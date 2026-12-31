# content-block-bundle

`austral/content-block-bundle` permet de composer une page avec des blocs : titre, texte, image, colonnes, liste d'articles…

Vous décrivez des **composants** dans l'administration et vous écrivez leur template Twig. Les contributeurs assemblent ensuite les blocs dans un éditeur, sans toucher au code. Le bundle gère aussi les fragments réutilisables et les menus du site.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, vocabulaire, première page de blocs |
| [L'éditeur dans vos formulaires](editeur.md) | Tous | Zones, limites d'une zone, blocs par langue |
| [Les composants](composants.md) | Tous | Conteneurs, variantes, styles, colonnes, règles de placement |
| [Les champs](champs.md) | Tous | Tous les types de champs, leurs options et leurs valeurs |
| [Les templates](templates.md) | Tous | Écrire un template, canaux, cache |
| [Bibliothèques et navigations](bibliotheques-et-navigations.md) | Tous | Fragments réutilisables, menus, langues et domaines |
| [Données et liens](donnees-et-liens.md) | Tous | Blocs dynamiques, objets, liens internes, données structurées |
| [L'administration](administration.md) | Tous | Modules, rôles, utilisation de l'éditeur, aperçu |
| [Le contenu en PHP](contenu-en-php.md) | Développeurs | Installer des composants, créer des blocs, dupliquer, supprimer |
| [Les blocs et l'IA](blocs-et-ia.md) | Projets avec mcp-bundle | Laisser une IA lire et composer les pages |
| [Étendre](etendre.md) | Auteurs de bundles et de thèmes | Créer un type de champ, son formulaire, un groupe de liens |
| [Référence](reference.md) | Tous | Configuration, Twig, services, exceptions, textes |

## Le vocabulaire

| Mot | Sens |
|-----|------|
| **Composant** | Le modèle d'un bloc : ses champs, ses styles, son template. Entité `EditorComponent` |
| **Bloc** | Un exemplaire d'un composant posé dans une page, avec ses valeurs. Entité `Component` |
| **Zone** | L'endroit d'une page qui reçoit des blocs. `master` existe toujours |
| **Conteneur** | Un composant du premier niveau. Une zone ne contient que des conteneurs, qui contiennent les blocs |
| **Bloc de mise en page** | Un bloc avec des **emplacements** qui reçoivent d'autres blocs, comme deux colonnes |
| **Bibliothèque** | Un groupe de blocs réutilisable |
| **Navigation** | Un menu, fait de blocs |
| **Porteur** | L'entité qui a des blocs : une recette, une page |

```
Recette
└── zone « master »
    └── conteneur « section »
        ├── bloc « intro »
        └── bloc de mise en page « columns »
            ├── emplacement « left »  → blocs
            └── emplacement « right » → blocs
```

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3.7 ou plus
- admin-bundle, et Node.js pour construire l'administration

## Installation

### 1. Le bundle

```bash
composer require austral/content-block-bundle
```

Avec Symfony Flex et les recipes d'Austral, le bundle est déclaré, et huit entités et `config/packages/austral_content_block.yaml` sont copiés.

Sans Flex :

1. Déclarez le bundle dans `config/bundles.php`, après ceux d'admin-bundle :

   ```php
   return [
       // ...
       Austral\EntityTranslateBundle\AustralEntityTranslateBundle::class => ['all' => true],
       Austral\CacheBundle\AustralCacheBundle::class => ['all' => true],
       Austral\ContentBlockBundle\AustralContentBlockBundle::class => ['all' => true],
   ];
   ```

2. Copiez les classes de `vendor/austral/content-block-bundle/src/Skeleton/Entity/` dans `src/Entity/Austral/ContentBlockBundle/`. Elles ont déjà le bon namespace.

> Gardez `auto_mapping: true` dans `doctrine.orm`, comme le fait la recipe de Doctrine. Sans lui, l'index des blocs et l'unicité des clés manquent dans la base.

### 2. La base de données

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

> Vous venez d'Austral 3.1 ? Ne lancez pas ces commandes : suivez d'abord `UPGRADE-4.0.md`, à la racine du bundle. Les données sont converties par upgrade-bundle avant la migration.

### 3. L'administration

```bash
npm run build
php bin/console austral:admin:roles
```

La première commande ajoute l'éditeur aux scripts de l'administration. Il n'y a rien à écrire dans `webpack.config.mjs`.

## Première page de blocs

### 1. L'entité

Elle implémente `ComponentsInterface` avec un trait. Pour une nouvelle entité, [maker-bundle](../../maker-bundle/fr/entite.md#une-entité-avec-des-blocs) l'écrit pour vous.

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RecipeRepository;
use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\ContentBlockBundle\Entity\Traits\EntityComponentsTrait;
use Austral\EntityBundle\Entity\Entity;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * @extends Entity<object>
 */
#[ORM\Table(name: 'app_recipe')]
#[ORM\Entity(repositoryClass: RecipeRepository::class)]
class Recipe extends Entity implements ComponentsInterface
{
  use EntityComponentsTrait;

  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  #[ORM\Column(name: 'title', type: 'string', length: 255)]
  protected string $title = '';

  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  public function __toString(): string
  {
    return $this->title;
  }

  public function getTitle(): string
  {
    return $this->title;
  }

  public function setTitle(string $title): self
  {
    $this->title = $title;

    return $this;
  }
}
```

Le trait ajoute la colonne `components_updated`. Créez la migration.

### 2. L'éditeur

Dans la classe Admin de la recette :

```php
use Austral\ContentBlockBundle\Bridge\Admin\Form\ContentBlockField;

public function configureFormMapper(FormAdminEvent $event): void
{
  $mapper = $event->getMapper();
  $mapper->addFieldset('recipe', 'fieldset.recipe')
    ->add(TextField::create('title', ['required' => true]));
  $mapper->addFieldset('content', 'fieldset.content')
    ->add(ContentBlockField::create('master'));
}
```

### 3. Les composants

Dans l'administration, ouvrez « Blocs de contenu », puis « Éditeurs de composant ». Créez :

| Réglage | Premier composant | Second composant |
|---------|-------------------|------------------|
| Nom | Section | Introduction |
| Clé | `section` | `intro` |
| Catégorie | Conteneurs | Textes |
| Conteneur | Oui | Non |
| Template « Site » | `section/section.html.twig` | `intro/intro.html.twig` |
| Champs | Aucun | `title` (Titre), `text` (Texte enrichi) |

Une [commande de votre projet](contenu-en-php.md#installer-des-composants) peut aussi les créer.

### 4. Les templates

Ils sont dans `templates/content-block/` :

```twig
{# templates/content-block/section/section.html.twig #}
<section{% if anchor %} id="{{ anchor }}"{% endif %} class="{{ ('section ' ~ classes)|trim }}">
  {{ content }}
</section>
```

```twig
{# templates/content-block/intro/intro.html.twig #}
<div class="{{ ('intro ' ~ classes)|trim }}">
  {% if values.title %}
    <{{ values.title.tag }}>{{ values.title.text }}</{{ values.title.tag }}>
  {% endif %}
  {{ values.text|austral_content_block_wysiwyg }}
</div>
```

### 5. L'affichage

```twig
{# templates/recipe/show.html.twig #}
<h1>{{ recipe.title }}</h1>
{{ austral_content_block(recipe) }}
```

Ouvrez une recette dans l'administration, ajoutez une section, puis une introduction dedans. Le site affiche :

```html
<h1>Crêpes</h1>
<div class="content-block-area content-block-area--master"><section class="section">
  <div class="intro">
    <h2>La pâte</h2>
    <p>Mélangez la farine et les œufs.</p>
  </div>
</section></div>
```

## Rien ne s'affiche ?

| Cause possible | Où regarder |
|----------------|-------------|
| Le composant n'a pas de template pour ce canal | Fiche du composant, « Templates » |
| Le template n'existe pas ou son chemin est refusé | Journal, et un commentaire HTML avec `kernel.debug` |
| Le bloc, le composant ou la traduction est désactivé | Leur interrupteur |
| La bibliothèque ou la navigation est sur un autre domaine | [Les domaines](bibliotheques-et-navigations.md#avec-plusieurs-domaines) |

## Place dans Austral

```
entity, entity-file, entity-translate, cache, form, list, filter, design, admin  ←  content-block-bundle  ←  website-bundle
```

Trois bundles facultatifs sont reconnus dès qu'ils sont installés :

| Bundle | Ce qu'il apporte |
|--------|------------------|
| domain-bundle | Bibliothèques et navigations par domaine |
| graphic-items-bundle | Type de champ `graphicItem`, picto des composants et des boutons |
| seo-bundle | Adresses des liens internes, FAQ et listes dans les données structurées |
