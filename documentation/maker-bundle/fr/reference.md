# Référence

[Sommaire](README.md)

Le bundle n'a ni configuration, ni route, ni événement, ni service public. Il n'existe que dans l'environnement `dev`.

## austral:make:entity

`austral:make:entity [options] [<nom>]`

| Option | Sans l'option | Rôle |
|--------|---------------|------|
| `--timestampable` | Demandé | Dates de création et de modification |
| `--translate` | Demandé | Entité de traduction |
| `--file` | Demandé | Fichiers |
| `--cropper` | Demandé si `--file` | Recadrage des images |
| `--domain` | Demandé | Filtre par domaine |
| `--domain-auto-id` | Demandé si `--domain`, oui | Un domaine par élément |
| `--domain-for-all` | Demandé si `--domain`, non | Commun à tous les domaines |
| `--domain-auto-attachement` | Demandé si `--domain`, oui | Rattachement au domaine courant |
| `--components` | Demandé | Blocs de contenu |
| `--fields` | Demandé | Lancer `make:entity` à la fin. Sans effet avec `-n` |
| `--admin` | Non | Lancer `austral:make:admin` à la fin |

Toutes, sauf `--admin`, ont une forme négative : `--no-translate`. Une question non posée avec `-n` vaut non, sauf les deux options de domaine notées « oui ».

Seules les capacités des bundles installés sont proposées. `--help` donne la liste de votre projet.

## austral:make:admin

`austral:make:admin [options] [<entité>]`

| Option | Par défaut | Rôle |
|--------|------------|------|
| `--key` | Le nom de l'entité : `BlogPost` donne `blog-post` | Clé du module |
| `--parent` | Demandé, aucun avec `-n` | Clés du parent, séparées par `/` |

La clé des traductions suit le chemin : `--parent=cooking --key=recipes` donne `pages.names.cookingRecipes`.

## Messages d'erreur

| Message | Cause |
|---------|-------|
| `The file "…" can't be generated because it already exists.` | La classe existe. Rien n'a été écrit |
| `The capability "cropper" needs the capability "file"` | Ajoutez `--file` |
| `The entity "…" must be in the namespace "App" of the application.` | Donnez un nom sans namespace étranger |
| `The entity "…" does not exist` | Le nom est faux, ou l'entité n'est pas créée |
| `"…" is not an entity managed by Doctrine.` | La classe n'est pas dans les dossiers lus par Doctrine |
| `The entity manager "…" does not exist` | Écrivez `App\EntityManager\<Nom>EntityManager` : voir [entity-bundle](../../entity-bundle/fr/README.md#premier-exemple) |
| `The table "…" of the entity "…" is already the one of "…"` | Une autre entité a cette table. Changez le nom de la nouvelle |
| `The key "…" of the module must contain only…` | Clé refusée : lettres, chiffres, `_` et `-` seulement |
| `The key "…" is the one of a page of the admin` | Clé réservée. Donnez-en une autre avec `--key` |
| `The parent "…" is not a module of the admin` | Le parent n'existe pas. Le message donne la liste des modules |
| `The admin has already a module "…"` | Clé déjà prise à cet endroit |
| `…: the file could not be changed safely. Add:` | Le fichier de traduction n'a pas pu être modifié. Copiez-y le texte affiché |

## Changer le préfixe des tables

`app_` est le préfixe par défaut. Pour un autre, redéfinissez ce service :

```yaml
# config/services.yaml
when@dev:
    services:
        Austral\MakerBundle\Entity\EntityContextFactory:
            arguments:
                $capabilities: '@Austral\MakerBundle\Capability\CapabilityRegistry'
                $tablePrefix: 'shop_'
```

Les modèles de fichiers du bundle ne se remplacent pas.

## Ajouter une question

> Partie destinée aux auteurs de bundles et de thèmes.

Une capacité est un service qui implémente `Austral\MakerBundle\Capability\CapabilityInterface`. Elle devient une question et une option de `austral:make:entity`. Ici, un champ `slug` :

```php
<?php

declare(strict_types=1);

namespace App\Maker;

use Austral\MakerBundle\Capability\CapabilityInterface;
use Austral\MakerBundle\Entity\EntityContext;

final class SlugCapability implements CapabilityInterface
{
  public function getName(): string
  {
    return 'slug';
  }

  public function getQuestion(): string
  {
    return 'Does the entity have a slug?';
  }

  public function getRequires(): array
  {
    return [];
  }

  public function getOptions(): array
  {
    return ['slug-unique' => ['question' => 'Is the slug unique?', 'default' => true]];
  }

  public function isAvailable(): bool
  {
    return true;
  }

  public function apply(EntityContext $context): void
  {
    $unique = $context->getOption('slug-unique', true) ? 'true' : 'false';
    $context->getMaster()
      ->addProperty(<<<PHP
          #[ORM\\Column(length: 190, unique: {$unique})]
          private ?string \$slug = null;
        PHP)
      ->addMethod(<<<'PHP'
          public function getSlug(): ?string
          {
            return $this->slug;
          }
        PHP)
      ->addMethod(<<<'PHP'
          public function setSlug(string $slug): static
          {
            $this->slug = $slug;

            return $this;
          }
        PHP);
  }

  public function getNextSteps(EntityContext $context): array
  {
    return ['Fill the slug before the entity is saved.'];
  }
}
```

Le bundle n'existe pas en production : déclarez la classe pour `dev` seulement, et sortez son dossier du chargement automatique.

```yaml
# config/services.yaml
services:
    App\:
        resource: '../src/'
        exclude: [ '../src/Entity/', '../src/Kernel.php', '../src/Maker/' ]

when@dev:
    services:
        App\Maker\SlugCapability:
            tags:
                - { name: austral_maker.capability, priority: 50 }
```

| Méthode | Rôle |
|---------|------|
| `getRequires()` | Noms des capacités nécessaires, comme `file` pour `cropper` |
| `getOptions()` | Questions posées seulement si la capacité est acceptée |
| `isAvailable()` | `false` : la question n'est pas proposée |
| `apply()` | Modifie les classes générées |
| `getNextSteps()` | Conseils affichés à la fin |

`$context->getMaster()` est l'entité, `$context->getTranslate()` sa traduction, ou `null`. Sur chacune : `addUse()`, `addInterface()`, `addTrait()`, `addClassAttribute()`, `addProperty()`, `addConstructorLine()`, `addMethod()` et `setToString()`.

La priorité donne l'ordre des questions. Celles du bundle vont de 500 (dates) à 100 (domaines). Une capacité passe après celles dont elle a besoin.
