# graphic-items-bundle

`austral/graphic-items-bundle` réunit tous les pictos d'un site : ceux d'Austral, les logos de marques, vos fichiers SVG et les images ajoutées dans l'administration.

Chaque picto a un nom, `<bibliothèque>/<nom>`. Ce nom s'enregistre dans une entité, se choisit dans un formulaire et s'affiche avec un composant Twig.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier picto |
| [Afficher un picto](afficher.md) | Tous | Composant Twig, PHP, couleurs, adresse d'un fichier |
| [Les bibliothèques](bibliotheques.md) | Tous | Vos fichiers SVG, les pictos de l'administration, une source en PHP |
| [Choisir un picto](choisir.md) | Tous | Champ de formulaire, colonne de liste, firewall |
| [Référence](reference.md) | Tous | Configuration, routes, services, rôles, textes |

## Les quatre bibliothèques

| Bibliothèque | Exemple | Contenu |
|--------------|---------|---------|
| `austral-picto` | `austral-picto/cog` | Pictos de design-bundle, plus de 450 |
| `simple-icons` | `simple-icons/github` | Logos de marques de [Simple Icons](https://simpleicons.org), plus de 3 300 |
| Les vôtres | `cuisine/fouet` | Un dossier de fichiers SVG du projet |
| `custom` | `custom/logo` | SVG et images ajoutés dans l'administration |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3.7 ou plus
- admin-bundle, [installé et construit](../../admin-bundle/fr/README.md)

## Installation

```bash
composer require austral/graphic-items-bundle
```

La recette Symfony Flex d'Austral enregistre le bundle, copie les deux entités, la configuration et les routes.

### Sans Symfony Flex

1. Déclarez le bundle dans `config/bundles.php`, en plus de ceux d'admin-bundle :

   ```php
   return [
       // ...
       Austral\GraphicItemsBundle\AustralGraphicItemsBundle::class => ['all' => true],
   ];
   ```

2. Importez les routes, **sans préfixe** :

   ```yaml
   # config/routes/austral_graphic_items.yaml
   austral_graphic_items:
       resource: '@AustralGraphicItemsBundle/config/routes.yaml'
   ```

3. Copiez les entités `Item` (un picto) et `ItemCategory` (une catégorie) :

   ```bash
   mkdir -p src/Entity/Austral/GraphicItemsBundle
   cp vendor/austral/graphic-items-bundle/src/Skeleton/Entity/*.php src/Entity/Austral/GraphicItemsBundle/
   ```

### Dans tous les cas

1. Créez les tables :

   ```bash
   php bin/console doctrine:migrations:diff
   php bin/console doctrine:migrations:migrate
   ```

2. Créez les rôles de l'administration :

   ```bash
   php bin/console austral:admin:roles
   ```

3. Vérifiez le [firewall](choisir.md#le-firewall). Un projet créé avec le skeleton d'Austral l'a déjà. Sans lui, la fenêtre de choix ne montre que les pictos d'Austral.

Le bundle n'a pas de JavaScript : il n'y a rien à reconstruire.

## Premier exemple

Une recette a un picto, choisi dans l'administration et affiché sur le site.

### 1. Enregistrer le nom

```php
// src/Entity/Recipe.php
#[ORM\Column(name: 'picto', type: 'string', length: 255, nullable: true)]
protected ?string $picto = null;

public function getPicto(): ?string
{
  return $this->picto;
}

public function setPicto(?string $picto): self
{
  $this->picto = $picto;

  return $this;
}
```

L'entité ne garde que le nom, par exemple `cuisine/fouet`.

### 2. Le choisir

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\FormBundle\Field\TextField;
use Austral\GraphicItemsBundle\Bridge\Form\GraphicItemField;
use Austral\GraphicItemsBundle\Bridge\List\GraphicItemColumn;
use Austral\ListBundle\Column\ValueColumn;

class RecipeAdmin extends Admin
{
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new GraphicItemColumn('picto'))
      ->add(new ValueColumn('title'));
  }

  public function configureFormMapper(FormAdminEvent $event): void
  {
    $event->getMapper()->addFieldset('general')
      ->add(TextField::create('title'))
      ->add(GraphicItemField::create('picto'));
  }
}
```

La déclaration du module est décrite dans [la classe Admin](../../admin-bundle/fr/classe-admin.md).

### 3. L'afficher

```twig
<twig:Austral:GraphicItem keyname="{{ recipe.picto }}" size="lg"/>
```

Sans picto choisi, ou si le picto n'existe plus, rien ne s'affiche.

## Place dans Austral

```
design-bundle, entity-file-bundle, admin-bundle  ←  graphic-items-bundle  ←  website-bundle, content-block-bundle
```

website-bundle et content-block-bundle fonctionnent sans lui. S'il est installé, ils proposent ses pictos.
