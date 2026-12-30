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

namespace App\Entity\Interfaces;

use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\Contracts\Translate\TranslateChildInterface;

/**
 * Document Translate Interface.
 *
 * The text of a document of the documentation in one language: its title, its summary, and the owner of its blocks.
 *
 * @extends TranslateChildInterface<object>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
interface DocumentTranslateInterface extends TranslateChildInterface, ComponentsInterface
{
  /**
   * getTitle
   *
   * @return string|null
   */
  public function getTitle(): ?string;

  /**
   * setTitle
   *
   * @param string|null $title
   *
   * @return $this
   */
  public function setTitle(?string $title): static;

  /**
   * getSummary
   *
   * @return string|null
   */
  public function getSummary(): ?string;

  /**
   * setSummary
   *
   * @param string|null $summary
   *
   * @return $this
   */
  public function setSummary(?string $summary): static;
}
