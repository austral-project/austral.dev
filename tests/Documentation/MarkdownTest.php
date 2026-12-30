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

use App\Documentation\Exception\DocumentationException;
use App\Documentation\Markdown\MarkdownReader;
use App\Documentation\Markdown\MarkdownWriter;
use App\Documentation\Model\Block;
use App\Documentation\Model\Document;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Markdown => blocks => Markdown: the same file.
 */
#[CoversClass(MarkdownReader::class)]
#[CoversClass(MarkdownWriter::class)]
final class MarkdownTest extends TestCase
{
  /**
   * testAFileIsWrittenAsItWasRead
   *
   * @return void
   */
  public function testAFileIsWrittenAsItWasRead(): void
  {
    $markdown = <<<'MARKDOWN'
      # The rights

      [Contents](README.md)

      A text with **bold**, `code <b>` and a [link](https://www.austral.test/).

      - one
      - two

      ## In PHP

      ```php
      $a = '<p>100%</p>';

      return $a;
      ```

      | Name | Role |
      |------|------|
      | `a` | First |

      > Good to know.

      ### The `next` title

      1. first
      2. second

      MARKDOWN;
    $reader = new MarkdownReader();
    $document = $reader->read($markdown);

    self::assertSame('The rights', $document->title);
    self::assertSame([Block::TEXT, Block::TITLE, Block::CODE, Block::TABLE, Block::NOTICE, Block::TITLE, Block::TEXT], array_map(static fn (Block $block): string => $block->type, $document->blocks));
    self::assertSame('php', $document->blocks[2]->value('language'));
    self::assertSame("\$a = '<p>100%</p>';\n\nreturn \$a;", $document->blocks[2]->value('code'));
    self::assertSame($markdown, new MarkdownWriter($reader)->write($document, 'Contents'));
  }

  /**
   * testTheTextOfTheSiteIsNotMarkdown
   * What is typed in the editor is read again as the same text.
   *
   * @param string $text
   *
   * @return void
   */
  #[DataProvider('provideTexts')]
  public function testTheTextOfTheSiteIsNotMarkdown(string $text): void
  {
    $reader = new MarkdownReader();
    $html = '<p>'.htmlspecialchars($text, \ENT_NOQUOTES).'</p>';
    $markdown = new MarkdownWriter($reader)->write(new Document('Title', [new Block(Block::TEXT, ['text' => $html])]));
    $read = $reader->read($markdown)->blocks;

    self::assertCount(1, $read);
    self::assertSame($text, trim(html_entity_decode(strip_tags($read[0]->value('text')), \ENT_QUOTES | \ENT_HTML5)));
  }

  /**
   * provideTexts
   *
   * @return iterable<string, array{string}>
   */
  public static function provideTexts(): iterable
  {
    yield 'tag' => ['A tag <b> as a text'];
    yield 'emphasis' => ['2 * 3 * 4 and _name_'];
    yield 'list' => ['- not a list'];
    yield 'number' => ['1. not a list'];
    yield 'title' => ['# not a title'];
    yield 'link' => ['[not](a-link)'];
    yield 'entity' => ['&amp; is an entity'];
    yield 'code' => ['`not a code'];
  }

  /**
   * testWhatHasNoBlockIsRefused
   *
   * @param string $markdown
   *
   * @return void
   */
  #[DataProvider('provideRefused')]
  public function testWhatHasNoBlockIsRefused(string $markdown): void
  {
    $this->expectException(DocumentationException::class);

    new MarkdownReader()->read($markdown);
  }

  /**
   * provideRefused
   *
   * @return iterable<string, array{string}>
   */
  public static function provideRefused(): iterable
  {
    yield 'no title' => ['A text'];
    yield 'image' => ["# Title\n\n![image](image.png)"];
    yield 'html' => ["# Title\n\n<div>html</div>"];
  }
}
