<?php

/*
 * This file is part of the austral.dev project.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Interfaces\DocumentInterface;
use App\Entity\Traits\DocumentTrait;
use App\Repository\DocumentationPageRepository;
use Austral\ContentBlockBundle\Attribute\ContentBlockTarget;
use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\DomainBundle\Attribute\DomainFilter;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityTranslateBundle\Attribute\Translate;
use Austral\SeoBundle\Attribute\JsonLd;
use Austral\SeoBundle\Attribute\UrlParameterObject;
use Austral\SeoBundle\Entity\Interfaces\TreePageInterface;
use Austral\WebsiteBundle\Entity\Interfaces\WebsitePageParentInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

/**
 * Documentation Page Entity.
 *
 * A page of the documentation: of a bundle (/4.0/admin-bundle/droits), or of a guide, which is a page without bundle nor
 * parent (/4.0/demarrer, the README.md of its folder) whose pages have it as parent (/4.0/demarrer/installer).
 *
 * @extends Entity<object>
 *
 * @implements WebsitePageParentInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'app_documentation_page')]
#[ORM\Entity(repositoryClass: DocumentationPageRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[Translate(relationClass: DocumentationPageTranslate::class)]
#[UrlParameterObject(methodGenerateLastPath: 'getPathSource', methodUrlName: 'getTitle')]
#[JsonLd('TechArticle', [
  'headline' => '%object.title%',
  'description' => '%page.description%',
  'dateModified' => '%object.updated%',
  'author' => 'Austral',
  'publisher' => 'Austral',
  'about.name' => '%object.bundle.package%',
  'about.codeRepository' => '%object.bundle.repositoryUrl%',
])]
#[JsonLd('breadcrumb_list')]
#[JsonLd('item_list')]
#[DomainFilter]
#[ContentBlockTarget(label: 'pages.names.documentationPage.singular', object: true, link: true, orderBy: 'position')]
#[UniqueEntity(fields: ['keyname'])]
class DocumentationPage extends Entity implements DocumentInterface, WebsitePageParentInterface
{
  use DocumentTrait {
    getTreePageParent as private getWebsitePageParent;
  }

  /**
   * Language of the keys, those of the files (App\Documentation\DocumentationFiles).
   */
  private const string KEYNAME_LANGUAGE = 'fr';

  /**
   * @var string
   */
  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  /**
   * @var Bundle|null
   */
  #[ORM\ManyToOne(targetEntity: Bundle::class, inversedBy: 'pages')]
  #[ORM\JoinColumn(name: 'bundle_id', referencedColumnName: 'id', nullable: true, onDelete: 'CASCADE')]
  protected ?Bundle $bundle = null;

  /**
   * @var DocumentationPage|null
   */
  #[ORM\ManyToOne(targetEntity: self::class, inversedBy: 'children')]
  #[ORM\JoinColumn(name: 'parent_id', referencedColumnName: 'id', nullable: true, onDelete: 'CASCADE')]
  protected ?DocumentationPage $parent = null;

  /**
   * @var Collection<int, DocumentationPage>
   */
  #[ORM\OneToMany(targetEntity: self::class, mappedBy: 'parent', cascade: ['remove'])]
  #[ORM\OrderBy(['position' => 'ASC'])]
  protected Collection $children;

  /**
   * @var Collection<int, TranslateChildInterface<object>>
   */
  #[ORM\OneToMany(targetEntity: DocumentationPageTranslate::class, mappedBy: 'master', cascade: ['persist', 'remove'])]
  protected Collection $translates;

  /**
   * DocumentationPage constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
    $this->translates = new ArrayCollection();
    $this->children = new ArrayCollection();
  }

  /**
   * __toString
   *
   * @return string
   */
  public function __toString(): string
  {
    return (string) ($this->getTitle() ?? $this->keyname);
  }

  /**
   * getTranslateClassname
   *
   * @return class-string<DocumentationPageTranslate>
   */
  public function getTranslateClassname(): string
  {
    return DocumentationPageTranslate::class;
  }

  /**
   * getBundle
   *
   * @return Bundle|null
   */
  public function getBundle(): ?Bundle
  {
    return $this->bundle;
  }

  /**
   * setBundle
   *
   * @param Bundle|null $bundle
   *
   * @return $this
   */
  public function setBundle(?Bundle $bundle): static
  {
    $this->bundle = $bundle;

    return $this;
  }

  /**
   * getParent
   *
   * @return DocumentationPage|null the guide of the page
   */
  public function getParent(): ?self
  {
    return $this->parent;
  }

  /**
   * setParent
   *
   * @param DocumentationPage|null $parent
   *
   * @return $this
   */
  public function setParent(?self $parent): static
  {
    $this->parent = $parent;

    return $this;
  }

  /**
   * getChildren
   *
   * @return Collection<int, DocumentationPage>
   */
  public function getChildren(): Collection
  {
    return $this->children;
  }

  /**
   * getPathSource
   * Last segment of its URL: the end of its key ("admin-bundle/droits"), as the name of its file. The keys are in French: in
   * another language, its title.
   *
   * @return string
   */
  public function getPathSource(): string
  {
    return self::KEYNAME_LANGUAGE === ($this->getLanguageCurrent() ?? self::KEYNAME_LANGUAGE) ? basename((string) $this->keyname) : (string) $this->getTitle();
  }

  /**
   * {@inheritDoc}
   */
  public function getTreePageParent(?string $domainId = null): ?TreePageInterface
  {
    return $this->bundle ?? $this->parent ?? $this->getWebsitePageParent($domainId);
  }

  /**
   * {@inheritDoc}
   */
  public function getFolder(): string
  {
    return $this->bundle?->getFolder() ?? $this->parent?->getFolder() ?? (string) $this->keyname;
  }

  /**
   * {@inheritDoc}
   */
  public function isFolderIndex(): bool
  {
    return null === $this->bundle && null === $this->parent;
  }
}
