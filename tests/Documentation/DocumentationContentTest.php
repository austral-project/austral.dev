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

namespace App\Tests\Documentation;

use App\Documentation\Anchors;
use App\Documentation\DocumentationContent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The HTML of a page and its titles.
 */
#[CoversClass(DocumentationContent::class)]
#[CoversClass(Anchors::class)]
final class DocumentationContentTest extends TestCase
{
  /**
   * testTheAnchorsAreUnique
   *
   * @return void
   */
  public function testTheAnchorsAreUnique(): void
  {
    $content = DocumentationContent::fromHtml(''.$this->title('h2', 'Use').'<p>100% %site.name%</p>'.$this->title('h3', 'Use <code>a</code>').'<h2>Without id</h2>');

    self::assertSame([
      ['tag' => 'h2', 'anchor' => 'use', 'title' => 'Use'],
      ['tag' => 'h3', 'anchor' => 'use-1', 'title' => 'Use <code>a</code>'],
    ], $content->titles);
    self::assertStringContainsString('id="use-1"', $content->html);
    self::assertStringContainsString('100&#37; &#37;site.name&#37;', $content->html);
    self::assertStringContainsString('<h2>Without id</h2>', $content->html);
  }

  /**
   * testATitleNeverHasTheIdOfAPartOfTheLayout
   *
   * @return void
   */
  public function testATitleNeverHasTheIdOfAPartOfTheLayout(): void
  {
    $anchors = new Anchors();

    self::assertSame(['content-1', 'content-2', 'menu-1', 'search-1', Anchors::PAGE_TITLE.'-1', 'use'], array_map($anchors->unique(...), ['content', 'content', 'menu', 'search', Anchors::PAGE_TITLE, 'use']));
  }

  /**
   * testTheHeadersOfTheTablesHaveAScope
   *
   * @return void
   */
  public function testTheHeadersOfTheTablesHaveAScope(): void
  {
    $content = DocumentationContent::fromHtml('<table><thead><tr><th>Name</th><th class="wide">Use</th></tr></thead><tbody><tr><th class="name" scope="row">a</th><td>b</td></tr></tbody></table>');

    self::assertSame('<table><thead><tr><th scope="col">Name</th><th scope="col" class="wide">Use</th></tr></thead><tbody><tr><th class="name" scope="row">a</th><td>b</td></tr></tbody></table>', $content->html);
  }

  /**
   * testTheFirstCellOfARowIsItsHeader
   * A header without text, or a first cell without text, is a cell.
   *
   * @return void
   */
  public function testTheFirstCellOfARowIsItsHeader(): void
  {
    $content = DocumentationContent::fromHtml("<table><thead><tr><th></th><th>PHP</th></tr></thead><tbody><tr><td><code>a</code></td><td>b</td></tr>\n<tr>\n<td class=\"name\">c</td><td></td></tr><tr><td></td><td>d</td></tr></tbody></table>");

    self::assertSame("<table><thead><tr><td></td><th scope=\"col\">PHP</th></tr></thead><tbody><tr><th scope=\"row\"><code>a</code></th><td>b</td></tr>\n<tr>\n<th scope=\"row\" class=\"name\">c</th><td></td></tr><tr><td></td><td>d</td></tr></tbody></table>", $content->html);
  }

  /**
   * testTheTablesAndTheExtractsOfCodeHaveTheNameOfTheirTitle
   * Those above the first title have the one of the page.
   *
   * @return void
   */
  public function testTheTablesAndTheExtractsOfCodeHaveTheNameOfTheirTitle(): void
  {
    $table = '<div class="documentation-table text-area" role="group" aria-label="Table"><table></table></div>';
    $code = '<pre tabindex="0" role="group" aria-label="Code"><code>&lt;pre aria-label="a"&gt;</code></pre>';
    $content = DocumentationContent::fromHtml($code.$this->title('h2', 'Use').$table.$code.$this->title('h3', 'Use').$table);

    self::assertSame(4, preg_match_all('~ id="([^"]+)" aria-labelledby="\1 ([^"]+)" aria-label="(Table|Code)"~', $content->html, $matches));
    self::assertSame(['extract', 'extract-1', 'extract-2', 'extract-3'], $matches[1]);
    self::assertSame([Anchors::PAGE_TITLE, 'use', 'use', 'use-1'], $matches[2]);
    self::assertSame(['Code', 'Table', 'Code', 'Table'], $matches[3]);
  }

  /**
   * title
   * As Austral:Title writes it.
   *
   * @param string $tag
   * @param string $title
   *
   * @return string
   */
  private function title(string $tag, string $title): string
  {
    return \sprintf("<div id=\"use\" class=\"documentation-title title-area\">\n  <%1\$s class=\"title\">\n    <span class=\"value\">%2\$s</span>\n  </%1\$s>\n</div>", $tag, $title);
  }
}
