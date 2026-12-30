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

use Austral\ContentBlockBundle\Entity\Traits\EntityComponentsTrait;
use Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateChildTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Document Translate Trait.
 *
 * Fields of a translation of a document (DocumentTranslateInterface).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
trait DocumentTranslateTrait
{
  /** @use EntityTranslateChildTrait<object> */
  use EntityTranslateChildTrait;

  use EntityComponentsTrait;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'title', type: 'string', length: 255, nullable: false)]
  protected ?string $title = null;

  /**
   * @var string|null
   */
  #[ORM\Column(name: 'summary', type: 'text', nullable: true)]
  protected ?string $summary = null;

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
   * getSummary
   *
   * @return string|null
   */
  public function getSummary(): ?string
  {
    return $this->summary;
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
    $this->summary = $summary;

    return $this;
  }
}
