# entity-translate-bundle

`austral/entity-translate-bundle` lets you have an entity in several languages. A page keeps a single record, and its texts exist in French, in English, etc.

## The principle

A translated entity is made of **two classes**:

| Class | Name used here | Contains | Rows in the database |
|--------|-----------------|----------|----------------|
| `Page` | the **master** | What does not change with the language: publication, date, position | One per page |
| `PageTranslate` | the **translation** | What changes: title, summary | One per page **and per language** |

In the code and in Twig, you mostly handle the master. Ask it for a title, it takes it from the right translation:

```twig
{{ page.title }}
```

## Contents

| Page | For whom | Content |
|------|----------|---------|
| This page | Everyone | Installation, create a translated entity |
| [Read in the right language](lire.md) | Front-end developers, developers | Current language, reference language, Twig |
| [Create and edit translations](modifier.md) | Developers | Add a language, write, delete |
| [Queries and attributes](requetes-et-attributs.md) | Developers | Repository, Austral attributes, files |
| [Reference](reference.md) | Everyone | Methods, events, common errors |

## Requirements

- PHP 8.4 or later
- Symfony 7.4, Doctrine ORM 3

## Installation

```bash
composer require austral/entity-translate-bundle
```

Without Symfony Flex, declare the bundle in `config/bundles.php`:

```php
return [
    // ...
    Austral\EntityTranslateBundle\AustralEntityTranslateBundle::class => ['all' => true],
];
```

It has no configuration.

## Create a translated entity

With maker-bundle, the command that creates an entity asks the question and writes both classes. Here is what they contain.

### The master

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

| Element | Role |
|---------|------|
| `#[Translate(relationClass: …)]` | Names the class of the translations |
| `TranslateMasterInterface` and `EntityTranslateMasterTrait` | Handle the language and fetch the translated fields |
| `$translates` | The relation to the translations. To initialize in the constructor |
| `getTranslateClassname()` | The class of the translations |
| `createNewTranslateByLanguage()` | Creates a translation in the current language |

`cascade: ['persist', 'remove']` is necessary: the translations are saved and deleted with the page.

### The translation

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

The trait adds two columns: `language` (20 characters: `fr`, `fr_FR`, `zh_Hant_TW`) and `is_referent`.

> You have to write the uniqueness constraint yourself. Without it, nothing prevents two French translations of the same page.

Then create the migration: `php bin/console doctrine:migrations:diff`.

### First try

```php
$page = $this->pages->create();
$page->setIsPublished(true);

$page->setCurrentLanguage('fr');
$page->title = 'Bonjour';

$this->pages->update($page);
```

`$this->pages` is an [Austral EntityManager](../../entity-bundle/en/entity-manager.md). The first write creates the French translation, which becomes the [reference language](lire.md#the-reference-language).

## Place in Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  entity-translate-bundle
```

The back office, the SEO, the content blocks and the emails of Austral know how to work with these entities.
