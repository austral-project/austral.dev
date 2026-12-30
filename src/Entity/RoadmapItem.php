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
use App\Repository\RoadmapItemRepository;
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
 * Roadmap Item Entity.
 *
 * Something to come in Austral: on the homepage of austral.dev and of the documentation, and in the documentation of its bundles.
 *
 * @extends Entity<object>
 *
 * @implements TranslateMasterInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'app_roadmap_item')]
#[ORM\Entity(repositoryClass: RoadmapItemRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[Translate(relationClass: RoadmapItemTranslate::class)]
class RoadmapItem extends Entity implements TranslateMasterInterface, TrashableInterface
{
  use SortedTranslateTrait;

  /**
   * From the nearest one: translation keys choices.roadmap_status.<status>.
   */
  public const array STATUSES = ['in_progress', 'planned', 'considered'];

  /**
   * @var string
   */
  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  /**
   * @var Collection<int, Bundle> shown at the end of their documentation
   */
  #[ORM\ManyToMany(targetEntity: Bundle::class)]
  #[ORM\JoinTable(name: 'app_roadmap_item_bundle')]
  #[ORM\JoinColumn(name: 'item_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
  #[ORM\InverseJoinColumn(name: 'bundle_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
  protected Collection $bundles;

  /**
   * @var string
   */
  #[ORM\Column(name: 'status', type: 'string', length: 32, nullable: false)]
  protected string $status = 'planned';

  /**
   * @var bool
   */
  #[ORM\Column(name: 'is_published', type: 'boolean', nullable: false)]
  protected bool $isPublished = true;

  /**
   * @var Collection<int, TranslateChildInterface<object>>
   */
  #[ORM\OneToMany(targetEntity: RoadmapItemTranslate::class, mappedBy: 'master', cascade: ['persist', 'remove'])]
  protected Collection $translates;

  /**
   * RoadmapItem constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
    $this->bundles = new ArrayCollection();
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
   * @return class-string<RoadmapItemTranslate>
   */
  public function getTranslateClassname(): string
  {
    return RoadmapItemTranslate::class;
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

    return $translate instanceof RoadmapItemTranslate ? $translate->getTitle() : null;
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
    \assert($translate instanceof RoadmapItemTranslate);
    $translate->setTitle($title);

    return $this;
  }

  /**
   * getText
   * In the current language, in the referent one without translation.
   *
   * @return string|null
   */
  public function getText(): ?string
  {
    $translate = $this->getTranslateCurrent() ?? $this->getTranslateReferent();

    return $translate instanceof RoadmapItemTranslate ? $translate->getText() : null;
  }

  /**
   * setText
   *
   * @param string|null $text
   *
   * @return $this
   */
  public function setText(?string $text): static
  {
    $translate = $this->getTranslateForWrite('text');
    \assert($translate instanceof RoadmapItemTranslate);
    $translate->setText($text);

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
   * getStatus
   *
   * @return string
   */
  public function getStatus(): string
  {
    return $this->status;
  }

  /**
   * setStatus
   *
   * @param string $status one of STATUSES
   *
   * @return $this
   */
  public function setStatus(string $status): static
  {
    $this->status = $status;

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
