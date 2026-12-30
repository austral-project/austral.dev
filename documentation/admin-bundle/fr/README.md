# admin-bundle

`austral/admin-bundle` fournit l'administration d'un projet Symfony : connexion, menu, tableau de bord, listes, formulaires et droits.

Vous déclarez un **module** par type de contenu, et vous écrivez une **classe Admin** qui décrit sa liste, ses filtres et son formulaire. Le bundle s'occupe des pages, des routes, de l'enregistrement et des droits.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier module |
| [Les modules](modules.md) | Tous | Déclarer, ranger et désactiver des modules |
| [La classe Admin](classe-admin.md) | Tous | Exemple complet, formulaire, requête, contenu traduit |
| [La liste](liste.md) | Tous | Modifier depuis la liste, sections, tri, export, variantes |
| [Actions en masse](actions-en-masse.md) | Tous | Agir sur plusieurs lignes d'une liste |
| [Modifier depuis le site](modifier-depuis-le-site.md) | Projets avec un site public | Un bouton sur la page, un court formulaire, sans quitter le site |
| [Pages et actions](pages-et-actions.md) | Tous | Page propre au projet, bouton sur une entité |
| [Menu et tableau de bord](menu-et-tableau-de-bord.md) | Tous | Ordre du menu, tuiles, chiffres, page de configuration |
| [Les droits](droits.md) | Tous | Rôles, groupes, restrictions, droits par objet |
| [La connexion](connexion.md) | Tous | Mot de passe oublié, lien par email, code, passkeys, téléphone, sous-domaine |
| [Personnaliser](personnaliser.md) | Développeurs, auteurs de bundles | Styles, templates, événements, modules d'un bundle |
| [Référence](reference.md) | Tous | Configuration, événements, services, routes, textes |

Les colonnes, les filtres et les champs ont leur propre documentation : [list-bundle](../../list-bundle/fr/colonnes.md), [filter-bundle](../../filter-bundle/fr/filtres.md), [form-bundle](../../form-bundle/fr/champs.md). Les comptes, les groupes et le firewall aussi : [security-bundle](../../security-bundle/fr/README.md).

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4
- Doctrine ORM 3
- Node.js 22.18 ou 24.11 au minimum, pour construire les styles et les scripts

## Installation

### 1. Le bundle

```bash
composer require austral/admin-bundle
```

Avec Symfony Flex et les recipes d'Austral, les bundles sont déclarés et ces fichiers sont copiés : `config/packages/austral_admin.yaml`, `config/routes/austral_admin.yaml`, `package.json` et `webpack.config.mjs`. Les entités `User`, `Group` et `Role` viennent de [security-bundle](../../security-bundle/fr/README.md#installation).

Sans Flex, déclarez les bundles dans `config/bundles.php` :

```php
return [
    // ...
    Symfony\Bundle\SecurityBundle\SecurityBundle::class => ['all' => true],
    Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
    Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
    Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
    Austral\HttpBundle\AustralHttpBundle::class => ['all' => true],
    Austral\EntityFileBundle\AustralEntityFileBundle::class => ['all' => true],
    Austral\FormBundle\AustralFormBundle::class => ['all' => true],
    Austral\ListBundle\AustralListBundle::class => ['all' => true],
    Austral\FilterBundle\AustralFilterBundle::class => ['all' => true],
    Austral\SecurityBundle\AustralSecurityBundle::class => ['all' => true],
    Austral\DesignBundle\AustralDesignBundle::class => ['all' => true],
    Austral\AdminBundle\AustralAdminBundle::class => ['all' => true],
];
```

Puis importez les routes :

```yaml
# config/routes/austral_admin.yaml
austral_admin:
    resource: .
    type: austral_admin
```

Vos classes `User`, `Group` et `Role`, le fournisseur `austral_security_user` et le hachage des mots de passe se règlent avec security-bundle : voir [Sans Symfony Flex](../../security-bundle/fr/README.md#sans-symfony-flex).

### 2. Le firewall

Il va dans le `security.yaml` du projet, et doit s'appeler `austral_admin`. Placez-le avant votre firewall principal :

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            pattern: ^%austral_admin.path%
            lazy: true
            provider: austral_security_user
            user_checker: austral.security.user_checker
            form_login:
                login_path: austral_admin_security_login
                check_path: austral_admin_security_login
                default_target_path: austral_admin_index
                enable_csrf: true
            login_throttling:
                max_attempts: 5
                interval: '15 minutes'
            remember_me:
                secret: '%kernel.secret%'
                lifetime: 604800
                signature_properties: [ password, isActive ]
            logout:
                path: austral_admin_security_logout
                target: austral_admin_security_login

    access_control:
        - { path: '^%austral_admin.path%/(login|logout|password)', roles: PUBLIC_ACCESS }
        - { path: '^%austral_admin.path%', roles: ROLE_ADMIN_ACCESS }
```

Symfony applique la première règle d'accès qui correspond : gardez cet ordre. `%austral_admin.path%` est fourni par le bundle. Le détail est dans [Pare-feu et connexion](../../security-bundle/fr/connexion.md#le-firewall-de-ladministration).

### 3. La base de données

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

### 4. Les styles et les scripts

Le bundle ne livre aucun fichier compilé : c'est votre projet qui les construit.

```bash
npm install
npm run build     # npm run watch pendant le développement
```

Sans Flex, le [détail de la construction](personnaliser.md#construire-les-styles-et-les-scripts) donne les deux fichiers à écrire.

> Sans cette étape, chaque page s'arrête sur « The build of the administration is missing ».

### 5. Le premier utilisateur

```bash
php bin/console austral:security:user --email=vous@example.com --root --create
```

La commande demande le mot de passe. Un utilisateur **root** a tous les droits. Les autres options sont dans [security-bundle](../../security-bundle/fr/utilisateurs.md#en-ligne-de-commande). Ouvrez ensuite `/austral-admin`.

## Premier module

Il faut une entité et son entity manager. Le [premier exemple d'entity-bundle](../../entity-bundle/fr/README.md#premier-exemple) montre comment les écrire. Nous prenons ici `App\Entity\Recipe` et `App\EntityManager\RecipeEntityManager`.

### 1. La classe Admin

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Admin\Admin;
use Austral\AdminBundle\Event\FilterAdminEvent;
use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\AdminBundle\Event\ListAdminEvent;
use Austral\FilterBundle\Filter\SearchFilter;
use Austral\FormBundle\Field;
use Austral\ListBundle\Column\DateColumn;
use Austral\ListBundle\Column\ValueColumn;

final class RecipeAdmin extends Admin
{
  public function configureListMapper(ListAdminEvent $event): void
  {
    $event->getMapper()
      ->add(new ValueColumn('title'))
      ->add(new DateColumn('updated', ['date_format' => 'd/m/Y']));
  }

  public function configureFilterMapper(FilterAdminEvent $event): void
  {
    $event->getMapper()->filter()
      ->add(new SearchFilter('search', ['properties' => ['title', 'content']]));
  }

  public function configureFormMapper(FormAdminEvent $event): void
  {
    $event->getMapper()->addFieldset('recipe', 'fieldset.recipe')
      ->add(Field\TextField::create('title', ['required' => true]))
      ->add(Field\TextareaField::create('content'));
  }
}
```

### 2. Le module

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    name: Mes recettes
    modules:
        recipes:
            name:           Recettes
            picto:          austral-picto/book
            class:          App\Admin\RecipeAdmin
            entity_manager: App\EntityManager\RecipeEntityManager
            entity:         App\Entity\Recipe
```

### 3. Les textes

Tous les textes de l'administration sont dans le domaine `austral` :

```yaml
# translations/austral.fr.yaml
pages:
  names:
    recipes:
      singular: Recette
      plural: Recettes
fieldset:
  recipe: La recette
fields:
  title:
    entitled: Titre
  content:
    entitled: Préparation
  updated:
    entitled: Modifiée le
```

L'ordre des lignes se choisit dans [la requête](classe-admin.md#la-requête) : sans lui, la liste est triée par `id`.

Le module est prêt : menu, liste, recherche, création, modification, duplication et suppression, chacune avec sa confirmation et son jeton CSRF quand il le faut.

> `austral/maker-bundle` peut tout générer : `php bin/console austral:make:entity Recipe --admin`, ou `austral:make:admin Recipe` pour une entité qui existe.

## Place dans Austral

```
http, entity, form, list, filter, security, design  ←  admin-bundle  ←  seo-bundle, log-bundle, email-bundle…
```

admin-bundle fonctionne sans les bundles de droite. Quand ils sont installés, ils ajoutent eux-mêmes leurs modules.
