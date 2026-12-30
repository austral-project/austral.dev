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
use App\Repository\BundleRepository;
use Austral\ContentBlockBundle\Attribute\ContentBlockTarget;
use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\DomainBundle\Attribute\DomainFilter;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityTranslateBundle\Attribute\Translate;
use Austral\SeoBundle\Attribute\JsonLd;
use Austral\SeoBundle\Attribute\UrlParameterObject;
use Austral\WebsiteBundle\Entity\Interfaces\WebsitePageParentInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

/**
 * Bundle Entity.
 *
 * An Austral bundle: what describes it (category, picto, repository, package) and the first page of its documentation
 * (the README.md of its folder), under the page of doc.austral.dev that lists this class (/4.0/admin-bundle). Its other
 * pages are DocumentationPage.
 *
 * @extends Entity<object>
 *
 * @implements WebsitePageParentInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'app_bundle')]
#[ORM\Entity(repositoryClass: BundleRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[Translate(relationClass: BundleTranslate::class)]
#[UrlParameterObject(methodGenerateLastPath: 'getKeyname', methodUrlName: 'getTitle')]
#[JsonLd('TechArticle', [
  'headline' => '%object.title%',
  'description' => '%page.description%',
  'dateModified' => '%object.updated%',
  'author' => 'Austral',
  'publisher' => 'Austral',
  'about.name' => '%object.package%',
  'about.codeRepository' => '%object.repositoryUrl%',
])]
#[JsonLd('SoftwareSourceCode', [
  'name' => '%object.package%',
  'description' => '%page.description%',
  'codeRepository' => '%object.repositoryUrl%',
  'programmingLanguage' => 'PHP',
  'runtimePlatform' => 'PHP 8.4',
  'license' => 'https://opensource.org/license/mit',
  'author' => 'Austral',
])]
#[JsonLd('breadcrumb_list')]
#[JsonLd('item_list')]
#[DomainFilter]
#[ContentBlockTarget(label: 'pages.names.documentationBundle.singular', object: true, link: true, orderBy: 'position')]
#[UniqueEntity(fields: ['keyname'])]
class Bundle extends Entity implements DocumentInterface, WebsitePageParentInterface
{
  use DocumentTrait;

  /**
   * Categories, from the lowest layer to the highest one: translation keys choices.bundle_category.<category>.
   */
  public const array CATEGORIES = ['base', 'data', 'interface', 'service', 'admin', 'website', 'development'];

  /**
   * @var string
   */
  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  /**
   * @var string
   */
  #[ORM\Column(name: 'category', type: 'string', length: 32, nullable: false)]
  protected string $category = 'service';

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'picto', type: 'string', length: 255, nullable: true)]
  protected ?string $picto = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'package', type: 'string', length: 128, nullable: true)]
  protected ?string $package = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'repository_url', type: 'string', length: 255, nullable: true)]
  protected ?string $repositoryUrl = null;

  /**
   * @var Collection<int, TranslateChildInterface<object>>
   */
  #[ORM\OneToMany(targetEntity: BundleTranslate::class, mappedBy: 'master', cascade: ['persist', 'remove'])]
  protected Collection $translates;

  /**
   * @var Collection<int, DocumentationPage>
   */
  #[ORM\OneToMany(targetEntity: DocumentationPage::class, mappedBy: 'bundle', cascade: ['remove'])]
  #[ORM\OrderBy(['position' => 'ASC'])]
  protected Collection $pages;

  /**
   * Bundle constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
    $this->translates = new ArrayCollection();
    $this->pages = new ArrayCollection();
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
   * @return class-string<BundleTranslate>
   */
  public function getTranslateClassname(): string
  {
    return BundleTranslate::class;
  }

  /**
   * getCategory
   *
   * @return string
   */
  public function getCategory(): string
  {
    return $this->category;
  }

  /**
   * setCategory
   *
   * @param string $category one of CATEGORIES
   *
   * @return $this
   */
  public function setCategory(string $category): static
  {
    $this->category = $category;

    return $this;
  }

  /**
   * getPicto
   *
   * @return string|null
   */
  public function getPicto(): ?string
  {
    return $this->picto;
  }

  /**
   * setPicto
   *
   * @param string|null $picto
   *
   * @return $this
   */
  public function setPicto(?string $picto): static
  {
    $this->picto = $picto;

    return $this;
  }

  /**
   * getPackage
   *
   * @return string|null name of the Composer package
   */
  public function getPackage(): ?string
  {
    return $this->package;
  }

  /**
   * setPackage
   *
   * @param string|null $package
   *
   * @return $this
   */
  public function setPackage(?string $package): static
  {
    $this->package = $package;

    return $this;
  }

  /**
   * getRepositoryUrl
   *
   * @return string|null
   */
  public function getRepositoryUrl(): ?string
  {
    return $this->repositoryUrl;
  }

  /**
   * setRepositoryUrl
   *
   * @param string|null $repositoryUrl
   *
   * @return $this
   */
  public function setRepositoryUrl(?string $repositoryUrl): static
  {
    $this->repositoryUrl = $repositoryUrl;

    return $this;
  }

  /**
   * getPages
   *
   * @return Collection<int, DocumentationPage>
   */
  public function getPages(): Collection
  {
    return $this->pages;
  }

  /**
   * {@inheritDoc}
   */
  public function getFolder(): string
  {
    return (string) $this->keyname;
  }

  /**
   * {@inheritDoc}
   */
  public function isFolderIndex(): bool
  {
    return true;
  }
}
