# Organiser le projet

[Sommaire](README.md)

Austral ne change pas l'organisation d'un projet Symfony. Cette page dit où vont les fichiers en plus.

## Où mettre quoi

```
assets/                     styles et scripts de votre site
  svg/                      vos pictos : ils remplacent ceux d'Austral de même nom
config/
  packages/austral_*.yaml   un fichier par bundle
  packages/security.yaml    vos firewalls
  routes.yaml               vos routes, puis celles du site en dernier
migrations/
src/
  Admin/                    une classe par module
  Entity/                   vos entités
  Entity/Austral/           les entités des bundles, à compléter si besoin
  EntityManager/            un par entité
  Handler/                  préparation des pages du site
  Repository/               vos requêtes
templates/
  website/                  modèles des pages
  content-block/            templates des blocs de contenu
translations/
  austral.fr.yaml           textes de l'administration
```

| Vous voulez | Fichier |
|-------------|---------|
| Changer une liste ou un formulaire | `src/Admin/` |
| Ajouter une requête | Le repository, puis une méthode de l'entity manager |
| Ajouter une règle à l'enregistrement, valable partout | Un [événement de l'entity manager](../entity-bundle/fr/evenements.md) |
| Ajouter une règle dans l'administration seulement | [`getEvents()`](../admin-bundle/fr/classe-admin.md#réagir-aux-actions) de la classe Admin |
| Ajouter un champ aux utilisateurs | `src/Entity/Austral/SecurityBundle/User.php`, puis une migration |
| Changer une option d'un bundle | `config/packages/austral_<bundle>.yaml` |
| Changer les couleurs de l'administration | [Le thème](../design-bundle/fr/theme.md) |
| Modifier un module fourni par un bundle | [Sa clé dans `austral_admin.yaml`](../admin-bundle/fr/modules.md#modifier-un-module-dun-bundle) |

## Conventions utiles

- **Une entité, un entity manager, une classe Admin**, avec le même nom : `Recipe`, `RecipeEntityManager`, `RecipeAdmin`.
- **Enregistrez avec l'entity manager d'Austral**, pas avec celui de Doctrine : ses événements partent, et le mot de passe d'un utilisateur est haché.
- **Un module par attribut** pour votre code, le YAML pour les conteneurs et les modules des bundles.
- **Des clés de traduction**, jamais de texte dans les classes Admin.
- **Ne modifiez rien dans `vendor/`.** Un template se remplace dans `templates/bundles/`, un service se décore.

Le projet est réglé sur 2 espaces, dans `.editorconfig` et `.php-cs-fixer.dist.php`, comme le code généré par `austral:make:*`. `make:entity` et les fichiers créés par Symfony en utilisent 4 : `composer cs-fix` les met au même style.

> Vous préférez 4 espaces ? Changez ces deux fichiers avant de lancer `composer cs-fix` : la commande réécrit tout `src/` et `tests/`.

## Les environnements

Deux réglages différents, à ne pas confondre :

| Variable | Valeurs | Rôle |
|----------|---------|------|
| `APP_ENV` | `dev`, `test`, `prod` | Le mode de Symfony : cache, affichage des erreurs |
| `AUSTRAL_HTTP_ENV` | `prod`, ou un nom à vous | Le rôle du site. Seul `prod` est ouvert aux moteurs de recherche |

| Site | `APP_ENV` | `AUSTRAL_HTTP_ENV` |
|------|-----------|--------------------|
| Votre poste | `dev` | `local` |
| Préproduction | `prod` | `preprod` |
| Production | `prod` | `prod` |

Les autres noms sont libres. Une adresse par environnement se règle dans [domain-bundle](../domain-bundle/fr/domaines.md#les-environnements).

## Ce qu'il faut commiter

| Commitez | Ne commitez pas |
|----------|-----------------|
| `composer.lock`, `symfony.lock`, `package-lock.json` | `vendor/`, `node_modules/` |
| `config/`, avec `reference.php` que Symfony met à jour | `.env.local`, `.env.docker.local` |
| `migrations/`, `src/Entity/Austral/` | `public/build/`, `public/bundles/` |
| `.env`, `.env.docker`, `.env.test`, sans secret | `public/uploads/`, `public/thumbnail/`, `storage/` |

Le `.gitignore` du projet contient déjà tout cela. `public/uploads/`, `public/thumbnail/` et `storage/` sont les fichiers envoyés dans l'administration : sauvegardez-les.

Le `README.md` du projet de départ parle d'Austral, pas de votre projet : remplacez-le.

## Mettre à jour

```bash
composer update "austral/*" --with-dependencies
composer recipes                                # recettes à mettre à jour
php bin/console doctrine:migrations:diff        # si un bundle a changé ses tables
php bin/console doctrine:migrations:migrate
php bin/console austral:admin:roles             # droits des nouveaux modules
npm install && npm run build
```

Lisez le `CHANGELOG.md` de chaque bundle mis à jour : il est dans `vendor/austral/<bundle>/`. `composer recipes:update <paquet>` applique les changements d'une recette à vos fichiers, que vous relisez avant de commiter.

## Tester

PHPUnit est installé. Pour tester des pages, ajoutez :

```bash
composer require --dev symfony/browser-kit symfony/css-selector
```

Donnez une base aux tests dans `.env.test`. `.env.local` n'est pas lu en environnement `test` :

```dotenv
DATABASE_URL="sqlite:///%kernel.project_dir%/var/test.db"
```

```php
<?php

declare(strict_types=1);

namespace App\Tests;

use App\EntityManager\RecipeEntityManager;
use Austral\SecurityBundle\Entity\Interfaces\UserInterface;
use Austral\SecurityBundle\EntityManager\Interfaces\UserEntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class RecipeAdminTest extends WebTestCase
{
  private KernelBrowser $client;

  protected function setUp(): void
  {
    $this->client = self::createClient();
  }

  public function testAnonymousIsSentToTheLogin(): void
  {
    $this->client->request('GET', '/austral-admin/recipe');

    self::assertResponseRedirects('http://localhost/austral-admin/login');
  }

  public function testRecipeIsCreated(): void
  {
    $this->client->loginUser($this->root(), 'austral_admin');
    $this->client->request('GET', '/austral-admin/recipe/new');
    $title = 'Tarte '.uniqid();
    $this->client->submitForm('_save', ['form[title]' => $title, 'form[servings]' => 6]);

    self::assertResponseRedirects();
    self::assertNotNull(self::getContainer()->get(RecipeEntityManager::class)->retrieveByKey('title', $title));
  }

  private function root(): UserInterface
  {
    $users = self::getContainer()->get(UserEntityManagerInterface::class);
    $user = $users->create(['email' => uniqid().'@example.com', 'username' => uniqid()]);
    $user->setTypeUser(UserInterface::USER_TYPE_ROOT)->setPlainPassword('test')->setIsActive(true);
    $users->updateUser($user);

    return $user;
  }
}
```

```bash
php bin/console doctrine:migrations:migrate --env=test --no-interaction
npm run build               # les pages de l'administration en ont besoin
composer test
```

`austral_admin` est le nom du firewall. Les champs d'un formulaire de l'administration s'appellent `form[<champ>]`.

`composer check` lance PHP-CS-Fixer, PHPStan et les tests. Le niveau de PHPStan se règle dans `phpstan.dist.neon`, 5 au départ.
