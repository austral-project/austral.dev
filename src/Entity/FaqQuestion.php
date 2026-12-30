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
use App\Repository\FaqQuestionRepository;
use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\Contracts\Trash\TrashableInterface;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityTranslateBundle\Attribute\Translate;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Faq Question Entity.
 *
 * A question of the FAQ of austral.dev and its answer. The highlighted ones are on the homepage, all of them on the page of the
 * FAQ, and those of a bundle at the end of its documentation.
 *
 * @extends Entity<object>
 *
 * @implements TranslateMasterInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'app_faq_question')]
#[ORM\Entity(repositoryClass: FaqQuestionRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[Translate(relationClass: FaqQuestionTranslate::class)]
class FaqQuestion extends Entity implements TranslateMasterInterface, TrashableInterface
{
  use SortedTranslateTrait;

  /**
   * @var string
   */
  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  /**
   * @var FaqCategory|null
   */
  #[ORM\ManyToOne(targetEntity: FaqCategory::class)]
  #[ORM\JoinColumn(name: 'category_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
  protected ?FaqCategory $category = null;

  /**
   * @var Collection<int, Bundle> shown at the end of their documentation
   */
  #[ORM\ManyToMany(targetEntity: Bundle::class)]
  #[ORM\JoinTable(name: 'app_faq_question_bundle')]
  #[ORM\JoinColumn(name: 'question_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
  #[ORM\InverseJoinColumn(name: 'bundle_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
  protected Collection $bundles;

  /**
   * Pages of the documentation that detail the answer, linked under it.
   *
   * @var Collection<int, DocumentationPage>
   */
  #[ORM\ManyToMany(targetEntity: DocumentationPage::class)]
  #[ORM\JoinTable(name: 'app_faq_question_page')]
  #[ORM\JoinColumn(name: 'question_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
  #[ORM\InverseJoinColumn(name: 'page_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
  protected Collection $pages;

  /**
   * @var bool on the homepage
   */
  #[ORM\Column(name: 'is_highlighted', type: 'boolean', nullable: false)]
  protected bool $isHighlighted = false;

  /**
   * @var bool
   */
  #[ORM\Column(name: 'is_published', type: 'boolean', nullable: false)]
  protected bool $isPublished = true;

  /**
   * @var Collection<int, TranslateChildInterface<object>>
   */
  #[ORM\OneToMany(targetEntity: FaqQuestionTranslate::class, mappedBy: 'master', cascade: ['persist', 'remove'])]
  protected Collection $translates;

  /**
   * FaqQuestion constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
    $this->bundles = new ArrayCollection();
    $this->pages = new ArrayCollection();
    $this->translates = new ArrayCollection();
  }

  /**
   * __toString
   *
   * @return string
   */
  public function __toString(): string
  {
    return (string) $this->getQuestion();
  }

  /**
   * getTranslateClassname
   *
   * @return class-string<FaqQuestionTranslate>
   */
  public function getTranslateClassname(): string
  {
    return FaqQuestionTranslate::class;
  }

  /**
   * getQuestion
   * In the current language, in the referent one without translation.
   *
   * @return string|null
   */
  public function getQuestion(): ?string
  {
    $translate = $this->getTranslateCurrent() ?? $this->getTranslateReferent();

    return $translate instanceof FaqQuestionTranslate ? $translate->getQuestion() : null;
  }

  /**
   * setQuestion
   *
   * @param string|null $question
   *
   * @return $this
   */
  public function setQuestion(?string $question): static
  {
    $translate = $this->getTranslateForWrite('question');
    \assert($translate instanceof FaqQuestionTranslate);
    $translate->setQuestion($question);

    return $this;
  }

  /**
   * getAnswer
   * In the current language, in the referent one without translation.
   *
   * @return string|null
   */
  public function getAnswer(): ?string
  {
    $translate = $this->getTranslateCurrent() ?? $this->getTranslateReferent();

    return $translate instanceof FaqQuestionTranslate ? $translate->getAnswer() : null;
  }

  /**
   * setAnswer
   *
   * @param string|null $answer
   *
   * @return $this
   */
  public function setAnswer(?string $answer): static
  {
    $translate = $this->getTranslateForWrite('answer');
    \assert($translate instanceof FaqQuestionTranslate);
    $translate->setAnswer($answer);

    return $this;
  }

  /**
   * getCategory
   *
   * @return FaqCategory|null
   */
  public function getCategory(): ?FaqCategory
  {
    return $this->category;
  }

  /**
   * setCategory
   *
   * @param FaqCategory|null $category
   *
   * @return $this
   */
  public function setCategory(?FaqCategory $category): static
  {
    $this->category = $category;

    return $this;
  }

  /**
   * getBundles
   *
   * @return Collection<int, Bundle>
   */
  public function getBundles(): Collection
  {
    return $this->bundles;
  }

  /**
   * addBundle
   *
   * @param Bundle $bundle
   *
   * @return $this
   */
  public function addBundle(Bundle $bundle): static
  {
    if (!$this->bundles->contains($bundle))
    {
      $this->bundles->add($bundle);
    }

    return $this;
  }

  /**
   * removeBundle
   *
   * @param Bundle $bundle
   *
   * @return $this
   */
  public function removeBundle(Bundle $bundle): static
  {
    $this->bundles->removeElement($bundle);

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
   * addPage
   *
   * @param DocumentationPage $page
   *
   * @return static
   */
  public function addPage(DocumentationPage $page): static
  {
    if (!$this->pages->contains($page))
    {
      $this->pages->add($page);
    }

    return $this;
  }

  /**
   * removePage
   *
   * @param DocumentationPage $page
   *
   * @return static
   */
  public function removePage(DocumentationPage $page): static
  {
    $this->pages->removeElement($page);

    return $this;
  }

  /**
   * getIsHighlighted
   *
   * @return bool
   */
  public function getIsHighlighted(): bool
  {
    return $this->isHighlighted;
  }

  /**
   * setIsHighlighted
   *
   * @param bool $isHighlighted
   *
   * @return $this
   */
  public function setIsHighlighted(bool $isHighlighted): static
  {
    $this->isHighlighted = $isHighlighted;

    return $this;
  }

  /**
   * getIsPublished
   *
   * @return bool
   */
  public function getIsPublished(): bool
  {
    return $this->isPublished;
  }

  /**
   * setIsPublished
   *
   * @param bool $isPublished
   *
   * @return $this
   */
  public function setIsPublished(bool $isPublished): static
  {
    $this->isPublished = $isPublished;

    return $this;
  }
}
