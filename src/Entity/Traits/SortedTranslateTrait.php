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

use Austral\Contracts\Translate\TranslateChildInterface;
use Austral\EntityBundle\Entity\Traits\EntityTimestampableTrait;
use Austral\EntityTranslateBundle\Entity\Traits\EntityTranslateMasterTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Sorted Translate Trait.
 *
 * What the translated entities sorted by hand have in common (FAQ, roadmap): their position and their translations.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
trait SortedTranslateTrait
{
  /** @use EntityTranslateMasterTrait<object> */
  use EntityTranslateMasterTrait;

  use EntityTimestampableTrait;

  /**
   * @var int
   */
  #[ORM\Column(name: 'position', type: 'integer', nullable: false)]
  protected int $position = 0;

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
}
