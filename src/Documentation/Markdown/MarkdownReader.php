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
use Austral\ContentBlockBundle\Value\Code;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ListItem;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code as InlineCode;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;

/**
 * Markdown Reader.
 *
 * Markdown file of the documentation => Document. The Markdown accepted is the one that MarkdownWriter writes: titles,
 * paragraphs, lists, code, tables, quotes (notices), ordered lists with code (steps) and <details>. Anything else (an
 * image, HTML...) is refused with its reason: nothing is lost in silence.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class MarkdownReader
{
  /**
   * @var MarkdownParser
   */
  private readonly MarkdownParser $parser;

  /**
   * @var HtmlRenderer
   */
  private readonly HtmlRenderer $renderer;

  /**
   * MarkdownReader constructor
   */
  public function __construct()
  {
    $environment = new Environment(['max_nesting_level' => 20]);
    $environment->addExtension(new CommonMarkCoreExtension());
    $environment->addExtension(new TableExtension());
    $this->parser = new MarkdownParser($environment);
    $this->renderer = new HtmlRenderer($environment);
  }

  /**
   * read
   *
   * @param string                        $markdown
   * @param (\Closure(string): string)|null $link    URL of a link of the file => URL on the site
   *
   * @return Document
   *
   * @throws DocumentationException when the file has no title, or something that the site cannot have
   */
  public function read(string $markdown, ?\Closure $link = null): Document
  {
    $document = $this->parser->parse($markdown);
    $title = $document->firstChild();
    if (!$title instanceof Heading || 1 !== $title->getLevel())
    {
      throw new DocumentationException('The file must start with its title: "# Title".');
    }
    $nodes = \array_slice(iterator_to_array($document->children(), false), 1);
    // The link to the table of contents, second line of every file but the README: given by the menu on the site
    if ([] !== $nodes && $this->isSummaryLink($nodes[0]))
    {
      array_shift($nodes);
    }
    $this->changeLinks($document, $link);

    return new Document($this->inlineText($title), $this->blocks($nodes));
  }

  /**
   * html
   * HTML of paragraphs and lists, as it is in the blocks. Used by MarkdownWriter to check what it writes.
   *
   * @param string $markdown
   *
   * @return string
   */
  public function html(string $markdown): string
  {
    return $this->render(iterator_to_array($this->parser->parse($markdown)->children(), false));
  }

  /**
   * blocks
   *
   * @param list<Node> $nodes
   *
   * @return list<Block>
   *
   * @throws DocumentationException
   */
  private function blocks(array $nodes): array
  {
    $blocks = [];
    $texts = [];
    $flush = function () use (&$blocks, &$texts): void {
      if ([] !== $texts)
      {
        $blocks[] = new Block(Block::TEXT, ['text' => $this->render($texts)]);
        $texts = [];
      }
    };
    for ($i = 0, $count = \count($nodes); $i < $count; ++$i)
    {
      $node = $nodes[$i];
      if ($this->isText($node))
      {
        $texts[] = $node;

        continue;
      }
      $flush();
      if ($node instanceof HtmlBlock)
      {
        [$details, $i] = $this->details($nodes, $i);
        $blocks[] = $details;

        continue;
      }
      array_push($blocks, ...$this->block($node));
    }
    $flush();

    return $blocks;
  }

  /**
   * block
   * The blocks of a node that is not a text: one, or one by item for the steps.
   *
   * @param Node $node
   *
   * @return list<Block>
   *
   * @throws DocumentationException
   */
  private function block(Node $node): array
  {
    if ($node instanceof Heading)
    {
      if ($node->getLevel() < 2 || $node->getLevel() > 4)
      {
        throw $this->refused($node, 'a title is of level 2 to 4 (one title of level 1 by file)');
      }

      return [new Block(Block::TITLE, ['text' => $this->inlineText($node), 'tag' => 'h'.$node->getLevel()])];
    }
    if ($node instanceof FencedCode)
    {
      $language = $node->getInfoWords()[0] ?? '';
      $language = '' === $language ? 'text' : $language;
      if (!\in_array($language, Code::LANGUAGES, true))
      {
        throw $this->refused($node, \sprintf('the language "%s" is unknown (%s)', $language, implode(', ', Code::LANGUAGES)));
      }

      return [new Block(Block::CODE, ['code' => preg_replace('/\n$/', '', $node->getLiteral()) ?? '', 'language' => $language])];
    }
    if ($node instanceof Table)
    {
      $this->checkInlines($node);

      return [new Block(Block::TABLE, ['table' => $this->compact($this->renderer->renderNodes([$node]))])];
    }
    if ($node instanceof BlockQuote)
    {
      return [$this->container(Block::NOTICE, iterator_to_array($node->children(), false))];
    }
    if ($node instanceof ListBlock && ListBlock::TYPE_ORDERED === $node->getListData()->type)
    {
      if (1 !== ($node->getListData()->start ?? 1))
      {
        throw $this->refused($node, 'the steps start at 1');
      }

      return array_map(fn (Node $item): Block => $this->container(Block::STEP, iterator_to_array($item->children(), false)), iterator_to_array($node->children(), false));
    }

    throw $this->refused($node, 'the site has no block for it');
  }

  /**
   * container
   * A block with a text (its first paragraphs and lists), then other blocks.
   *
   * @param string                $type
   * @param list<Node>            $nodes
   * @param array<string, string> $values
   *
   * @return Block
   *
   * @throws DocumentationException
   */
  private function container(string $type, array $nodes, array $values = []): Block
  {
    $blocks = $this->blocks($nodes);
    $text = '';
    if ([] !== $blocks && Block::TEXT === $blocks[0]->type)
    {
      $text = array_shift($blocks)->value('text');
    }

    return new Block($type, $values + ['text' => $text], $blocks);
  }

  /**
   * details
   * <details> and its <summary>, up to </details>.
   *
   * @param list<Node> $nodes
   * @param int        $start
   *
   * @return array{Block, int} the block and the index of its last node
   *
   * @throws DocumentationException
   */
  private function details(array $nodes, int $start): array
  {
    $node = $nodes[$start];
    if (!$node instanceof HtmlBlock || 1 !== preg_match('#^<details>\s*<summary>([^<]*)</summary>\s*$#', $node->getLiteral(), $matches))
    {
      throw $this->refused($node, 'the only HTML accepted is <details>, with its <summary> on the next line');
    }
    for ($end = $start + 1; $end < \count($nodes); ++$end)
    {
      $last = $nodes[$end];
      if ($last instanceof HtmlBlock && '</details>' === trim($last->getLiteral()))
      {
        $title = html_entity_decode($matches[1], \ENT_QUOTES | \ENT_HTML5);

        return [$this->container(Block::DETAILS, \array_slice($nodes, $start + 1, $end - $start - 1), ['title' => $title]), $end];
      }
    }

    throw $this->refused($node, '</details> is missing');
  }

  /**
   * isText
   * A paragraph, or a list that has only paragraphs and lists.
   *
   * @param Node $node
   *
   * @return bool
   */
  private function isText(Node $node): bool
  {
    if ($node instanceof Paragraph)
    {
      return true;
    }
    if (!$node instanceof ListBlock && !$node instanceof ListItem)
    {
      return false;
    }

    return array_all(iterator_to_array($node->children(), false), fn (Node $child): bool => $this->isText($child));
  }

  /**
   * render
   *
   * @param list<Node> $nodes paragraphs and lists
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function render(array $nodes): string
  {
    array_walk($nodes, $this->checkInlines(...));

    return $this->compact($this->renderer->renderNodes($nodes));
  }

  /**
   * compact
   * Without the line breaks between the tags: the HTML of the editor of the back office has none.
   *
   * @param string $html
   *
   * @return string
   */
  private function compact(string $html): string
  {
    $html = str_replace(['<br />', '<br>'."\n"], '<br>', $html);
    $html = preg_replace(['#\s*\n\s*(?=</?(?:p|ul|ol|li|table|thead|tbody|tr|th|td)\b)#', '#(</?(?:p|ul|ol|li|table|thead|tbody|tr|th|td)\b[^>]*>)\s*\n\s*#', '#<br>\s+#'], ['', '$1', '<br>'], $html) ?? $html;
    $html = preg_replace('#<(th|td) align="[a-z]+">#', '<$1>', $html) ?? $html;

    return trim(str_replace(['&quot;', "\n"], ['"', ' '], $html));
  }

  /**
   * checkInlines
   *
   * @param Node $node
   *
   * @return void
   *
   * @throws DocumentationException for an image or an HTML tag: the texts of the site would lose it
   */
  private function checkInlines(Node $node): void
  {
    foreach ($node->iterator() as $child)
    {
      if ($child instanceof Image || $child instanceof HtmlInline)
      {
        throw $this->refused($node, $child instanceof Image ? 'the site has no block for an image' : 'the HTML tags are not accepted in a text');
      }
    }
  }

  /**
   * changeLinks
   *
   * @param Node                            $document
   * @param (\Closure(string): string)|null $link
   *
   * @return void
   */
  private function changeLinks(Node $document, ?\Closure $link): void
  {
    if (null === $link)
    {
      return;
    }
    foreach ($document->iterator() as $node)
    {
      if ($node instanceof Link)
      {
        $node->setUrl($link(rawurldecode($node->getUrl())));
      }
    }
  }

  /**
   * isSummaryLink
   * "[Sommaire](README.md)" alone in its paragraph.
   *
   * @param Node $node
   *
   * @return bool
   */
  private function isSummaryLink(Node $node): bool
  {
    $link = $node->firstChild();

    return $node instanceof Paragraph && $link instanceof Link && $link === $node->lastChild() && 'README.md' === $link->getUrl();
  }

  /**
   * inlineText
   * Text of a title: only texts and code spans, kept between backticks.
   *
   * @param Node $node
   *
   * @return string
   *
   * @throws DocumentationException
   */
  private function inlineText(Node $node): string
  {
    $text = '';
    foreach ($node->children() as $child)
    {
      $text .= match (true)
      {
        $child instanceof Text => $child->getLiteral(),
        $child instanceof InlineCode => '`'.$child->getLiteral().'`',
        default => throw $this->refused($node, 'a title has only text and code'),
      };
    }

    return $text;
  }

  /**
   * refused
   *
   * @param Node   $node
   * @param string $reason
   *
   * @return DocumentationException
   */
  private function refused(Node $node, string $reason): DocumentationException
  {
    $line = $node instanceof \League\CommonMark\Node\Block\AbstractBlock ? $node->getStartLine() : null;

    return new DocumentationException(\sprintf('%s: %s.', null !== $line ? 'Line '.$line : 'The file', $reason));
  }
}
