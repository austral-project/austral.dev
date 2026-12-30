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

namespace App\Documentation\Model;

/**
 * Document Model.
 *
 * A documentation page in one language: its title (H1) and its blocks.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class Document
{
  /**
   * Document constructor
   *
   * @param string      $title
   * @param list<Block> $blocks
   */
  public function __construct(
    public string $title,
    public array $blocks,
  ) {
  }
}
