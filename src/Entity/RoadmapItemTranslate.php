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

use App\Repository\RoadmapItemTranslateRepository;
use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\Contracts\Translate\TranslateMasterInterface;
use Austral\EntityBundle\Entity\Entity;
use Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateChildTrait;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;

/**
 * Roadmap Item Translate Entity.
 *
 * The title and the text of an item in a language.
 *
 * @extends Entity<object>
 *
 * @implements TranslateChildInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[ORM\Table(name: 'app_roadmap_item_translate')]
#[ORM\Entity(repositoryClass: RoadmapItemTranslateRepository::class)]
class RoadmapItemTranslate extends Entity implements TranslateChildInterface
{
  /** @use EntityTranslateChildTrait<object> */
  use EntityTranslateChildTrait;

  /**
   * @var string
   */
  #[ORM\Id]
  #[ORM\Column(name: 'id', type: 'string', length: 40)]
  protected string $id;

  /**
   * @var TranslateMasterInterface<object>
   */
  #[ORM\ManyToOne(targetEntity: RoadmapItem::class, inversedBy: 'translates')]
  #[ORM\JoinColumn(name: 'master_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
  protected TranslateMasterInterface $master;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'title', type: 'string', length: 255, nullable: false)]
  protected ?string $title = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'text', type: 'text', nullable: true)]
  protected ?string $text = null;

  /**
   * RoadmapItemTranslate constructor
   */
  public function __construct()
  {
    parent::__construct();
    $this->id = Uuid::uuid4()->toString();
  }

  /**
   * __toString
   *
   * @return string
   */
  public function __toString(): string
  {
    return (string) $this->title;
  }

  /**
   * getTitle
   *
   * @return string|null
   */
  public function getTitle(): ?string
  {
    return $this->title;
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
    $this->title = $title;

    return $this;
  }

  /**
   * getText
   *
   * @return string|null
   */
  public function getText(): ?string
  {
    return $this->text;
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
    $this->text = $text;

    return $this;
  }
}
