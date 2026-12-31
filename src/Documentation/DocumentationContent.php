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

/**
 * Documentation Content.
 *
 * The HTML of the content blocks of a page, ready to be shown, and its titles for the summary "On this page":
 *
 * - the anchor of each title is unique in the page;
 * - the headers of the tables have a scope, the one of their column by default, and the first cell of a row is its header:
 *   Markdown has headers of columns only;
 * - the tables and the extracts of code are named by the title above them, or by the one of the page, after their own name: "Table
 *   Use";
 * - the "%" are not the ones of a variable of the site: the documentation explains them (%site.name%).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class DocumentationContent
{
  /**
   * Titles written by templates/content-block/documentation/title.html.twig (Austral:Title): attributes of the area, tag, value.
   */
  private const string TITLE_PATTERN = '~<div (?=[^>]*\bdocumentation-title\b)([^>]*\bid=")([^"]*)("[^>]*>\s*<(h[234])\b.*?<span class="value">)(.*?)(</span>\s*</\4>)~s';

  /**
   * Headers of the tables without scope (never <thead>).
   */
  private const string HEADER_PATTERN = '~<th(?=[\s>])(?![^>]*\sscope=)~i';

  /**
   * Header without text, above the headers of the rows: a cell.
   */
  private const string EMPTY_HEADER_PATTERN = '~<th(?:\s[^>]*)?>\s*</th>~i';

  /**
   * First cell of a row, unless it is empty.
   */
  private const string ROW_HEADER_PATTERN = '~(<tr(?:\s[^>]*)?>\s*)<td((?:\s[^>]*)?)>(?!\s*</td>)(.*?)</td>~is';

  /**
   * A title (its anchor), or the start of a table or of an extract of code, up to its name: templates/content-block/documentation.
   */
  private const string NAME_PATTERN = '~<div (?=[^>]*\bdocumentation-title\b)[^>]*\bid="([^"]*)"|<(?:div class="documentation-table|pre)\b[^>]*(?=\saria-label=)~';

  /**
   * DocumentationContent constructor
   *
   * @param string                                                 $html
   * @param list<array{tag: string, anchor: string, title: string}> $titles their title is HTML (its <code>)
   */
  private function __construct(public string $html, public array $titles)
  {
  }

  /**
   * fromHtml
   *
   * @param string $html
   *
   * @return self
   */
  public static function fromHtml(string $html): self
  {
    $anchors = new Anchors();
    $titles = [];
    $html = preg_replace_callback(self::TITLE_PATTERN, static function (array $matches) use ($anchors, &$titles): string {
      [, $start, $anchor, $middle, $tag, $title, $end] = $matches;
      $anchor = $anchors->unique($anchor);
      $titles[] = ['tag' => $tag, 'anchor' => $anchor, 'title' => $title];

      return \sprintf('<div %1$s%2$s%3$s%4$s<a class="documentation-anchor" href="#%2$s" aria-hidden="true" tabindex="-1">#</a>%5$s', $start, $anchor, $middle, $title, $end);
    }, $html) ?? $html;
    $html = preg_replace(self::ROW_HEADER_PATTERN, '$1<th scope="row"$2>$3</th>', $html) ?? $html;
    $html = preg_replace([self::EMPTY_HEADER_PATTERN, self::HEADER_PATTERN], ['<td></td>', '<th scope="col"'], $html) ?? $html;
    $title = Anchors::PAGE_TITLE;
    $html = preg_replace_callback(self::NAME_PATTERN, static function (array $matches) use ($anchors, &$title): string {
      $title = $matches[1] ?? $title;
      if (isset($matches[1]))
      {
        return $matches[0];
      }

      return \sprintf('%1$s id="%2$s" aria-labelledby="%2$s %3$s"', $matches[0], $anchors->unique('extract'), $title);
    }, $html) ?? $html;

    return new self(str_replace('%', '&#37;', $html), $titles);
  }
}
