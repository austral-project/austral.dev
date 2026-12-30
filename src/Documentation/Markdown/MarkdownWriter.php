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

namespace App\Documentation\Markdown;

use App\Documentation\Exception\DocumentationException;
use App\Documentation\Model\Block;
use App\Documentation\Model\Document;

/**
 * Markdown Writer.
 *
 * Document => Markdown file, in one form only: a file written then read gives the same document. Each text is read
 * again by MarkdownReader: its special characters are escaped only when they would change it.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class MarkdownWriter
{
  /**
   * Blocks of HTML that a text can have, with the containers written by the editor of the back office.
   */
  private const array BLOCK_TAGS = ['p', 'ul', 'ol', 'div'];

  /**
   * MarkdownWriter constructor
   *
   * @param MarkdownReader $reader
   */
  public function __construct(private readonly MarkdownReader $reader)
  {
  }

  /**
   * write
   *
   * @param Document                        $document
   * @param string|null                     $summary  Text of the link to the table of contents, null for the README
   * @param (\Closure(string): string)|null $link     URL of a link of the site => URL in the file
   *
   * @return string
   *
   * @throws DocumentationException when a text has something that the Markdown of the documentation does not have
   */
  public function write(Document $document, ?string $summary = null, ?\Closure $link = null): string
  {
    $parts = ['# '.$document->title];
    if (null !== $summary)
    {
      $parts[] = '['.$summary.'](README.md)';
    }

    return implode("\n\n", [...$parts, ...$this->blocks($document->blocks, $link)])."\n";
  }

  /**
   * blocks
   *
   * @param list<Block>                     $blocks
   * @param (\Closure(string): string)|null $link
   *
   * @return list<string>
   *
   * @throws DocumentationException
   */
  private function blocks(array $blocks, ?\Closure $link): array
  {
    $parts = [];
    $step = 0;
    foreach ($blocks as $block)
    {
      $step = Block::STEP === $block->type ? $step + 1 : 0;
      $part = match ($block->type)
      {
        Block::TITLE => str_repeat('#', (int) substr($block->value('tag'), 1)).' '.$this->line($block->value('text')),
        Block::TEXT => $this->text($block->value('text'), $link),
        Block::CODE => $this->code($block),
        Block::TABLE => $this->table($block->value('table'), $link),
        Block::NOTICE => $this->indent($this->container($block, $link), '> ', '> '),
        Block::STEP => $this->indent($this->container($block, $link), $step.'. ', str_repeat(' ', \strlen($step.'. '))),
        Block::DETAILS => "<details>\n<summary>".htmlspecialchars($this->line($block->value('title')), \ENT_NOQUOTES)."</summary>\n\n".$this->container($block, $link)."\n\n</details>",
        default => throw new DocumentationException(\sprintf('The block "%s" has no Markdown.', $block->type)),
      };
      if ('' !== trim($part))
      {
        $parts[] = $part;
      }
    }

    return $parts;
  }

  /**
   * container
   *
   * @param Block                           $block
   * @param (\Closure(string): string)|null $link
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function container(Block $block, ?\Closure $link): string
  {
    return implode("\n\n", array_filter([$this->text($block->value('text'), $link), ...$this->blocks($block->blocks, $link)], static fn (string $part): bool => '' !== $part));
  }

  /**
   * indent
   *
   * @param string $markdown
   * @param string $first  start of the first line
   * @param string $others start of the other lines, without its last spaces on an empty line
   *
   * @return string
   */
  private function indent(string $markdown, string $first, string $others): string
  {
    $lines = explode("\n", $markdown);
    foreach ($lines as $i => $line)
    {
      $lines[$i] = '' === $line ? rtrim(0 === $i ? $first : $others) : (0 === $i ? $first : $others).$line;
    }

    return implode("\n", $lines);
  }

  /**
   * code
   *
   * @param Block $block
   *
   * @return string
   */
  private function code(Block $block): string
  {
    $code = $block->value('code');
    $fence = '```';
    while (str_contains($code, $fence))
    {
      $fence .= '`';
    }

    return $fence.('text' === $block->value('language') ? '' : $block->value('language'))."\n".$code."\n".$fence;
  }

  /**
   * text
   * Paragraphs and lists.
   *
   * @param string                          $html
   * @param (\Closure(string): string)|null $link
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function text(string $html, ?\Closure $link): string
  {
    $body = $this->body($html);

    return null !== $body ? implode("\n\n", $this->flow($body, $link)) : '';
  }

  /**
   * flow
   * The paragraphs and the lists of an element; the inline nodes out of a paragraph make one.
   *
   * @param \Dom\Element                    $element
   * @param (\Closure(string): string)|null $link
   * @param bool                            $isCell  the content of a cell of a table
   *
   * @return list<string>
   *
   * @throws DocumentationException
   */
  private function flow(\Dom\Element $element, ?\Closure $link, bool $isCell = false): array
  {
    $parts = [];
    $inlines = [];
    $flush = function () use (&$parts, &$inlines, $link, $isCell): void {
      $text = $this->inline($inlines, $link, $isCell);
      $inlines = [];
      if ('' !== $text)
      {
        $parts[] = $text;
      }
    };
    foreach ($element->childNodes as $node)
    {
      if (!$node instanceof \Dom\Element || !\in_array($node->localName, self::BLOCK_TAGS, true))
      {
        $inlines[] = $node;

        continue;
      }
      $flush();
      array_push($parts, ...match ($node->localName)
      {
        'ul', 'ol' => [$this->list($node, $link)],
        default => $this->flow($node, $link, $isCell),
      });
    }
    $flush();

    return $parts;
  }

  /**
   * list
   *
   * @param \Dom\Element                    $list
   * @param (\Closure(string): string)|null $link
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function list(\Dom\Element $list, ?\Closure $link): string
  {
    $items = [];
    $isLoose = false;
    foreach ($this->elements($list) as $item)
    {
      if ('li' !== $item->localName)
      {
        throw new DocumentationException(\sprintf('A list has a tag <%s> out of its items.', $item->localName));
      }
      $marker = 'ol' === $list->localName ? (\count($items) + 1).'. ' : '- ';
      $parts = $this->flow($item, $link);
      // An item with several paragraphs is written with empty lines, a list under its text is not
      $paragraphs = 0;
      foreach ($this->elements($item) as $child)
      {
        $paragraphs += 'p' === $child->localName ? 1 : 0;
      }
      $isLoose = $isLoose || $paragraphs > 1;
      $items[] = $this->indent(implode($paragraphs > 1 ? "\n\n" : "\n", $parts), $marker, str_repeat(' ', \strlen($marker)));
    }

    return implode($isLoose ? "\n\n" : "\n", $items);
  }

  /**
   * table
   *
   * @param string                          $html
   * @param (\Closure(string): string)|null $link
   *
   * @return string
   *
   * @throws DocumentationException when there is not one table, with the same number of cells in each row
   */
  private function table(string $html, ?\Closure $link): string
  {
    $body = $this->body($html);
    if (null === $body)
    {
      return '';
    }
    $rows = [];
    foreach ($body->querySelectorAll('tr') as $row)
    {
      $cells = [];
      foreach ($this->elements($row) as $cell)
      {
        if ($cell->hasAttribute('colspan') || $cell->hasAttribute('rowspan'))
        {
          throw new DocumentationException('A table has merged cells: Markdown has none.');
        }
        $cells[] = str_replace('|', '\|', implode(' ', $this->flow($cell, $link, true)));
      }
      $rows[] = $cells;
    }
    if ([] === $rows)
    {
      return '';
    }
    if (1 !== \count($body->querySelectorAll('table')) || 1 !== \count(array_unique(array_map(\count(...), $rows))))
    {
      throw new DocumentationException('A table must have the same number of cells in each row, without another table.');
    }
    $write = static fn (array $cells): string => '|'.implode('|', array_map(static fn (string $cell): string => '' === $cell ? ' ' : ' '.$cell.' ', $cells)).'|';
    $header = $write($rows[0]);
    if (str_contains(implode('', array_merge(...$rows)), "\n"))
    {
      throw new DocumentationException('A cell of a table has a line break: Markdown has none.');
    }
    $separator = '|'.implode('|', array_map(static fn (string $cell): string => str_repeat('-', max(3, mb_strlen($cell) + 2)), $rows[0])).'|';

    return implode("\n", [$header, $separator, ...array_map($write, \array_slice($rows, 1))]);
  }

  /**
   * inline
   * Markdown of inline nodes: the shortest one that is read as the same text.
   *
   * @param list<\Dom\Node>                 $nodes
   * @param (\Closure(string): string)|null $link
   * @param bool                            $isCell the text of a cell of a table
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function inline(array $nodes, ?\Closure $link, bool $isCell): string
  {
    $short = $this->trim($this->inlines($nodes, $link, false));
    $escaped = $this->trim($this->inlines($nodes, $link, true));

    // In a cell of a table, the start of the text has no meaning: "1. name" is not a list
    $start = $isCell ? 'x ' : '';

    if ($short === $escaped)
    {
      return $short;
    }
    $html = $this->reader->html($start.$escaped);
    try
    {
      return $html === $this->reader->html($start.$short) ? $short : $escaped;
    }
    catch (DocumentationException)
    {
      // Without its escapes, the text is refused: "<b>" written as a text
      return $escaped;
    }
  }

  /**
   * trim
   * Without the spaces and the line breaks around a text.
   *
   * @param string $markdown
   *
   * @return string
   */
  private function trim(string $markdown): string
  {
    return trim($markdown, " \n\t");
  }

  /**
   * inlines
   *
   * @param iterable<\Dom\Node>             $nodes
   * @param (\Closure(string): string)|null $link
   * @param bool                            $escape
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function inlines(iterable $nodes, ?\Closure $link, bool $escape): string
  {
    $markdown = '';
    foreach ($nodes as $node)
    {
      if ($node instanceof \Dom\Text)
      {
        // The editor of the back office writes some spaces as no-break spaces
        $text = preg_replace('/[ \t\r\n\x{00A0}]+/u', ' ', $node->data) ?? '';
        $markdown .= $escape ? preg_replace(['/[\\\\`*_\[\]<>&~#]/', '/^(\d+)([.)])/', '/^([-+])/'], ['\\\\$0', '$1\\\\$2', '\\\\$1'], $text) : $text;

        continue;
      }
      if (!$node instanceof \Dom\Element)
      {
        continue;
      }
      $markdown .= match ($node->localName)
      {
        'br' => "  \n",
        'code' => $this->codeSpan((string) $node->textContent),
        'strong', 'b' => $this->around($this->inlines($node->childNodes, $link, $escape), '**'),
        'em', 'i' => $this->around($this->inlines($node->childNodes, $link, $escape), '*'),
        'a' => $this->link($node, $link, $escape),
        // Tags without meaning in the documentation, written by the editor
        'span', 'u' => $this->inlines($node->childNodes, $link, $escape),
        default => throw new DocumentationException(\sprintf('The tag <%s> has no Markdown.', $node->localName)),
      };
    }

    return $markdown;
  }

  /**
   * around
   * A mark around a text; the spaces at its ends stay out of the mark.
   *
   * @param string $markdown
   * @param string $mark
   *
   * @return string
   */
  private function around(string $markdown, string $mark): string
  {
    $text = trim($markdown);
    if ('' === $text)
    {
      return $markdown;
    }
    [$before, $after] = explode($text, $markdown, 2) + ['', ''];

    return $before.$mark.$text.$mark.$after;
  }

  /**
   * link
   *
   * @param \Dom\Element                    $element
   * @param (\Closure(string): string)|null $link
   * @param bool                            $escape
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function link(\Dom\Element $element, ?\Closure $link, bool $escape): string
  {
    $text = $this->inlines($element->childNodes, $link, $escape);
    $url = (string) $element->getAttribute('href');
    if ('' === trim($text) || '' === $url)
    {
      return $text;
    }
    $url = null !== $link ? $link(rawurldecode($url)) : rawurldecode($url);

    return '['.$text.']('.(1 === preg_match('/[\s()<>]/', $url) ? '<'.strtr($url, ['<' => '%3C', '>' => '%3E', "\n" => '']).'>' : $url).')';
  }

  /**
   * codeSpan
   *
   * @param string $code
   *
   * @return string
   */
  private function codeSpan(string $code): string
  {
    if ('' === trim($code))
    {
      return $code;
    }
    $mark = '`';
    while (1 === preg_match('/(?<!`)'.$mark.'(?!`)/', $code))
    {
      $mark .= '`';
    }
    $space = str_starts_with($code, '`') || str_ends_with($code, '`') ? ' ' : '';

    return $mark.$space.$code.$space.$mark;
  }

  /**
   * line
   * A text on one line.
   *
   * @param string $text
   *
   * @return string
   */
  private function line(string $text): string
  {
    return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
  }

  /**
   * elements
   *
   * @param \Dom\Element $parent
   *
   * @return list<\Dom\Element>
   */
  private function elements(\Dom\Element $parent): array
  {
    return array_values(array_filter(iterator_to_array($parent->childNodes, false), static fn (\Dom\Node $node): bool => $node instanceof \Dom\Element));
  }

  /**
   * body
   *
   * @param string $html
   *
   * @return \Dom\Element|null null without content
   */
  private function body(string $html): ?\Dom\Element
  {
    return '' !== trim($html) ? \Dom\HTMLDocument::createFromString('<!DOCTYPE html><body>'.$html, \LIBXML_NOERROR, 'UTF-8')->body : null;
  }
}
