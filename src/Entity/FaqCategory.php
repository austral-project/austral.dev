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

use App\Entity\Traits\SortedTranslateTrait;
use App\Repository\FaqCategoryRepository;
use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityTranslateBundle\Attribute\Translate;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Faq Category Entity.
 *
 * A theme of the FAQ of austral.dev. Its questions stay without category when it is deleted.
 *
 * @extends Entity<object>
 *
 * @implements TranslateMasterInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'app_faq_category')]
#[ORM\Entity(repositoryClass: FaqCategoryRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[Translate(relationClass: FaqCategoryTranslate::class)]
class FaqCategory extends Entity implements TranslateMasterInterface
{
  use SortedTranslateTrait;

  /**
   * @var string
   */
  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  /**
   * @var Collection<int, TranslateChildInterface<object>>
   */
  #[ORM\OneToMany(targetEntity: FaqCategoryTranslate::class, mappedBy: 'master', cascade: ['persist', 'remove'])]
  protected Collection $translates;

  /**
   * FaqCategory constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
    $this->translates = new ArrayCollection();
  }

  /**
   * __toString
   *
   * @return string
   */
  public function __toString(): string
  {
    return (string) $this->getTitle();
  }

  /**
   * getTranslateClassname
   *
   * @return class-string<FaqCategoryTranslate>
   */
  public function getTranslateClassname(): string
  {
    return FaqCategoryTranslate::class;
  }

  /**
   * getTitle
   * In the current language, in the referent one without translation.
   *
   * @return string|null
   */
  public function getTitle(): ?string
  {
    $translate = $this->getTranslateCurrent() ?? $this->getTranslateReferent();

    return $translate instanceof FaqCategoryTranslate ? $translate->getTitle() : null;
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
    $translate = $this->getTranslateForWrite('title');
    \assert($translate instanceof FaqCategoryTranslate);
    $translate->setTitle($title);

    return $this;
  }
}
