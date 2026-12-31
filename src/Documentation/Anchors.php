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

namespace App\Documentation;

use Symfony\Component\String\UnicodeString;

/**
 * Anchors.
 *
 * The anchors of the titles of one page, the ones of GitHub: the links between the Markdown files work on the site too.
 * A title already used in the page, or that is the id of a part of the layout, gets "-1", "-2"...
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class Anchors
{
  /**
   * The id of the title of the page, in its templates.
   */
  public const string PAGE_TITLE = 'document-title';

  /**
   * @var array<string, int> number of uses by anchor, first those of the templates of the pages (templates/documentation)
   */
  private array $uses = ['content' => 1, 'menu' => 1, 'search' => 1, self::PAGE_TITLE => 1];

  /**
   * fromTitle
   *
   * @param string $title
   *
   * @return string
   */
  public static function fromTitle(string $title): string
  {
    $title = new UnicodeString($title)->lower()->trim()->toString();

    return str_replace(' ', '-', preg_replace('/[^\p{L}\p{N}\p{M} _-]+/u', '', $title) ?? '');
  }

  /**
   * unique
   *
   * @param string $anchor
   *
   * @return string
   */
  public function unique(string $anchor): string
  {
    $uses = $this->uses[$anchor] ?? 0;
    $this->uses[$anchor] = $uses + 1;

    return 0 === $uses ? $anchor : $anchor.'-'.$uses;
  }
}
