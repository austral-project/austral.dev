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

namespace App\Entity\Traits;

use App\Entity\Interfaces\DocumentTranslateInterface;
use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait;
use Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateMasterTrait;
use Austral\SeoBundle\Entity\Traits\TreePageParentTrait;
use Austral\SeoBundle\Entity\Traits\UrlParameterTrait;
use Austral\WebsiteBundle\Entity\Interfaces\PageInterface;
use Doctrine\ORM\Mapping as ORM;

/**
 * Document Trait.
 *
 * What a bundle and a page of the documentation have in common: their key, their order, the site of their URLs and the
 * access to their translations.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
trait DocumentTrait
{
  use EntityTimestampableTrait;

  /** @use EntityTranslateMasterTrait<object> */
  use EntityTranslateMasterTrait;

  /** @use TreePageParentTrait<object> */
  use TreePageParentTrait;

  use UrlParameterTrait;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'keyname', type: 'string', length: 128, unique: true, nullable: false)]
  protected ?string $keyname = null;

  /**
   * @var int
   */
  #[ORM\Column(name: 'position', type: 'integer', nullable: false)]
  protected int $position = 0;

  /**
   * Sites of its URLs: doc.austral.dev, given by DocumentEntityManagerTrait. In this form (and not domainId), the
   * module of the back office has one list, without a tile by site.
   *
   * @var list<string>
   */
  #[ORM\Column(name: 'domain_ids', type: 'json', nullable: false)]
  protected array $domainIds = [];

  /**
   * getKeyname
   *
   * @return string|null
   */
  public function getKeyname(): ?string
  {
    return $this->keyname;
  }

  /**
   * setKeyname
   *
   * @param string|null $keyname
   *
   * @return $this
   */
  public function setKeyname(?string $keyname): static
  {
    $this->keyname = $keyname;

    return $this;
  }

  /**
   * getPosition
   *
   * @return int
   */
  public function getPosition(): int
  {
    return $this->position;
  }

  /**
   * setPosition
   *
   * @param int $position
   *
   * @return $this
   */
  public function setPosition(int $position): static
  {
    $this->position = $position;

    return $this;
  }

  /**
   * getDomainIds
   *
   * @return list<string>
   */
  public function getDomainIds(): array
  {
    return $this->domainIds;
  }

  /**
   * setDomainIds
   *
   * @param list<string> $domainIds
   *
   * @return $this
   */
  public function setDomainIds(array $domainIds): static
  {
    $this->domainIds = $domainIds;

    return $this;
  }

  /**
   * getTitle
   * Title in the current language, the referent one without translation in it.
   *
   * @return string|null
   */
  public function getTitle(): ?string
  {
    return $this->currentDocumentTranslate()?->getTitle();
  }

  /**
   * getSummary
   *
   * @return string|null
   */
  public function getSummary(): ?string
  {
    return $this->currentDocumentTranslate()?->getSummary();
  }

  /**
   * setTitle
   *
   * @param string|null $title
   *
   * @return $this
   */
  public function setTitle(?string $title): static
  {
    $this->documentTranslateForWrite()->setTitle($title);

    return $this;
  }

  /**
   * setSummary
   *
   * @param string|null $summary
   *
   * @return $this
   */
  public function setSummary(?string $summary): static
  {
    $this->documentTranslateForWrite()->setSummary($summary);

    return $this;
  }

  /**
   * getDocumentTranslate
   *
   * @param string $language
   *
   * @return DocumentTranslateInterface|null
   */
  public function getDocumentTranslate(string $language): ?DocumentTranslateInterface
  {
    $translate = $this->getTranslateByLanguage($language);

    return $translate instanceof DocumentTranslateInterface ? $translate : null;
  }

  /**
   * getTemplate
   * Template of its page (austral_website.templates).
   *
   * @return string
   */
  public function getTemplate(): string
  {
    return 'documentation';
  }

  /**
   * checkTreePageParent
   * Every page of the site that lists its class can be its parent.
   *
   * @param PageInterface $page
   *
   * @return bool
   */
  public function checkTreePageParent(PageInterface $page): bool
  {
    return true;
  }

  /**
   * createNewTranslateByLanguage
   * A new translation in the current language, the referent when it is the first one.
   *
   * @return TranslateChildInterface<object>
   */
  public function createNewTranslateByLanguage(): TranslateChildInterface
  {
    $class = $this->getTranslateClassname();
    $translate = new $class();
    $translate->setMaster($this);
    $translate->setIsReferent(0 === \count($this->getTranslatesByLanguage()));
    $translate->setLanguage($this->getLanguageCurrent());
    $this->setTranslateCurrent($translate);

    return $translate;
  }

  /**
   * documentTranslateForWrite
   *
   * @return DocumentTranslateInterface
   *
   * @throws \LogicException when the class of the translations is not a document
   */
  private function documentTranslateForWrite(): DocumentTranslateInterface
  {
    $translate = $this->getTranslateForWrite();

    return $translate instanceof DocumentTranslateInterface ? $translate : throw new \LogicException(\sprintf('The translation of "%s" must implement %s.', static::class, DocumentTranslateInterface::class));
  }

  /**
   * currentDocumentTranslate
   *
   * @return DocumentTranslateInterface|null
   */
  private function currentDocumentTranslate(): ?DocumentTranslateInterface
  {
    $translate = $this->getTranslateCurrent() ?? $this->getTranslateReferent();

    return $translate instanceof DocumentTranslateInterface ? $translate : null;
  }
}
