# entity-translate-bundle

`austral/entity-translate-bundle` permet d'avoir une entité en plusieurs langues. Une page garde une seule fiche, et ses textes existent en français, en anglais, etc.

## Le principe

Une entité traduite est faite de **deux classes** :

| Classe | Nom employé ici | Contient | Lignes en base |
|--------|-----------------|----------|----------------|
| `Page` | le **maître** | Ce qui ne change pas selon la langue : publication, date, position | Une par page |
| `PageTranslate` | la **traduction** | Ce qui change : titre, résumé | Une par page **et par langue** |

Dans le code et dans Twig, vous manipulez surtout le maître. Demandez-lui un titre, il le prend dans la bonne traduction :

```twig
{{ page.title }}
```

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, créer une entité traduite |
| [Lire dans la bonne langue](lire.md) | Intégrateurs, développeurs | Langue courante, langue de référence, Twig |
| [Créer et modifier les traductions](modifier.md) | Développeurs | Ajouter une langue, écrire, supprimer |
| [Requêtes et attributs](requetes-et-attributs.md) | Développeurs | Repository, attributs Austral, fichiers |
| [Référence](reference.md) | Tous | Méthodes, événements, erreurs fréquentes |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4, Doctrine ORM 3

## Installation

```bash
composer require austral/entity-translate-bundle
```

Sans Symfony Flex, déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\EntityTranslateBundle\AustralEntityTranslateBundle::class => ['all' => true],
];
```

Il n'a aucune configuration.

## Créer une entité traduite

Avec maker-bundle, la commande de création d'entité pose la question et écrit les deux classes. Voici ce qu'elles contiennent.

### Le maître

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PageRepository;
use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityTranslateBundle\Attribute\Translate;
use Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateMasterTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

#[Translate(relationClass: PageTranslate::class)]
#[ORM\Table(name: 'app_page')]
#[ORM\Entity(repositoryClass: PageRepository::class)]
class Page extends Entity implements TranslateMasterInterface
{
  use EntityTranslateMasterTrait;

  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  #[ORM\Column(name: 'is_published', type: 'boolean')]
  protected bool $isPublished = false;

  /**
   * @var Collection<int, TranslateChildInterface<object>>
   */
  #[ORM\OneToMany(targetEntity: PageTranslate::class, mappedBy: 'master', cascade: ['persist', 'remove'])]
  protected Collection $translates;

  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
    $this->translates = new ArrayCollection();
  }

  public function getTranslateClassname(): string
  {
    return PageTranslate::class;
  }

  public function createNewTranslateByLanguage(): PageTranslate
  {
    $translate = new PageTranslate();
    $translate->setMaster($this);
    $translate->setIsReferent(0 === \count($this->getTranslatesByLanguage()));
    $translate->setLanguage($this->getLanguageCurrent());
    $this->setTranslateCurrent($translate);

    return $translate;
  }

  public function getIsPublished(): bool
  {
    return $this->isPublished;
  }

  public function setIsPublished(bool $isPublished): self
  {
    $this->isPublished = $isPublished;

    return $this;
  }
}
```

| Élément | Rôle |
|---------|------|
| `#[Translate(relationClass: …)]` | Désigne la classe des traductions |
| `TranslateMasterInterface` et `EntityTranslateMasterTrait` | Gèrent la langue et vont chercher les champs traduits |
| `$translates` | La relation vers les traductions. À initialiser dans le constructeur |
| `getTranslateClassname()` | La classe des traductions |
| `createNewTranslateByLanguage()` | Crée une traduction dans la langue courante |

`cascade: ['persist', 'remove']` est nécessaire : les traductions sont enregistrées et supprimées avec la page.

### La traduction

```php
<?php

declare(strict_types=1);

namespace App\Entity;

use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateChildTrait;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

#[ORM\Table(name: 'app_page_translate')]
#[ORM\UniqueConstraint(name: 'page_language', columns: ['master_id', 'language'])]
#[ORM\Entity]
class PageTranslate extends Entity implements TranslateChildInterface
{
  use EntityTranslateChildTrait;

  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  #[ORM\ManyToOne(targetEntity: Page::class, inversedBy: 'translates')]
  #[ORM\JoinColumn(name: 'master_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
  protected TranslateMasterInterface $master;

  #[ORM\Column(name: 'title', type: 'string', length: 255, nullable: true)]
  protected ?string $title = null;

  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  public function getTitle(): ?string
  {
    return $this->title;
  }

  public function setTitle(?string $title): self
  {
    $this->title = $title;

    return $this;
  }
}
```

Le trait ajoute deux colonnes : `language` (20 caractères : `fr`, `fr_FR`, `zh_Hant_TW`) et `is_referent`.

> La contrainte d'unicité est à écrire vous-même. Sans elle, rien n'empêche deux traductions françaises de la même page.

Créez ensuite la migration : `php bin/console doctrine:migrations:diff`.

### Premier essai

```php
$page = $this->pages->create();
$page->setIsPublished(true);

$page->setCurrentLanguage('fr');
$page->title = 'Bonjour';

$this->pages->update($page);
```

`$this->pages` est un [EntityManager Austral](../../entity-bundle/fr/entity-manager.md). La première écriture crée la traduction française, qui devient la [langue de référence](lire.md#la-langue-de-référence).

## Place dans Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  entity-translate-bundle
```

L'administration, le SEO, les blocs de contenu et les emails d'Austral savent travailler avec ces entités.
