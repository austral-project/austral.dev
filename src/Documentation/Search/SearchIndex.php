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

namespace App\Documentation\Search;

use App\Documentation\Anchors;
use App\Documentation\BlockStore;
use App\Documentation\DocumentationNavigation;
use App\Documentation\Exception\DocumentationException;
use App\Documentation\Model\Block;
use App\Entity\Austral\ContentBlockBundle\Component;
use App\Entity\Austral\ContentBlockBundle\ComponentValue;
use App\Entity\Austral\SeoBundle\UrlParameter;
use App\Entity\Bundle;
use App\Entity\DocumentationPage;
use App\Entity\Interfaces\DocumentInterface;
use Austral\CacheBundle\Cache\CacheTag;
use Austral\CacheBundle\Cache\RenderCache;
use Austral\HttpBundle\Services\HttpRequest;
use Austral\SeoBundle\Routing\UrlGenerator;

/**
 * Search Index.
 *
 * The text of the documentation, by section (a title and what follows it), in the language of the request. It is read
 * from the content blocks, then kept in the cache until one of them changes: no search server is needed.
 *
 * The protected pages are not in it.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class SearchIndex
{
  /**
   * SearchIndex constructor
   *
   * @param DocumentationNavigation $navigation
   * @param BlockStore              $blockStore
   * @param RenderCache             $renderCache
   * @param UrlGenerator            $urlGenerator
   * @param HttpRequest             $httpRequest
   */
  public function __construct(
    private DocumentationNavigation $navigation,
    private BlockStore $blockStore,
    private RenderCache $renderCache,
    private UrlGenerator $urlGenerator,
    private HttpRequest $httpRequest,
  ) {
  }

  /**
   * sections
   *
   * @return list<array{path: string, folder: string, title: string, heading: string|null, text: string}>
   *
   * @throws \JsonException
   */
  public function sections(): array
  {
    $sections = $this->renderCache->get(
      'documentation_search',
      'index',
      fn (): string => json_encode($this->read(), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
      tags: array_map(CacheTag::forClass(...), [Bundle::class, DocumentationPage::class, UrlParameter::class, Component::class, ComponentValue::class]),
    );

    return json_decode($sections, true, flags: \JSON_THROW_ON_ERROR);
  }

  /**
   * read
   *
   * @return list<array{path: string, folder: string, title: string, heading: string|null, text: string}>
   */
  private function read(): array
  {
    $sections = [];
    foreach ($this->navigation->documents() as $document)
    {
      $path = $this->urlGenerator->path($document);
      if (null === $path || true === $document->getUrlParameter()?->isProtected())
      {
        continue;
      }
      $page = ['path' => $path, 'folder' => $this->title($this->navigation->index($document)), 'title' => $this->title($document)];
      foreach ($this->split($document) as ['heading' => $heading, 'anchor' => $anchor, 'text' => $text])
      {
        $sections[] = ['path' => $path.(null !== $anchor ? '#'.$anchor : ''), 'heading' => $heading, 'text' => $text] + $page;
      }
    }

    return $sections;
  }

  /**
   * split
   * The sections of a document; the first one, without title, is always there.
   *
   * @param DocumentInterface $document
   *
   * @return list<array{heading: string|null, anchor: string|null, text: string}>
   */
  private function split(DocumentInterface $document): array
  {
    $sections = [['heading' => null, 'anchor' => null, 'text' => '']];
    $translate = $document->getDocumentTranslate((string) $this->httpRequest->getLanguage());
    try
    {
      $blocks = null !== $translate ? $this->blockStore->read($translate) : [];
    }
    catch (DocumentationException)
    {
      // A block that is not one of the documentation: the page is found by its title
      return $sections;
    }
    $anchors = new Anchors();
    foreach ($blocks as $block)
    {
      if (Block::TITLE === $block->type)
      {
        $sections[] = [
          'heading' => str_replace('`', '', $block->value('text')),
          'anchor' => $anchors->unique(Anchors::fromTitle($block->value('text'))),
          'text' => '',
        ];

        continue;
      }
      $last = array_key_last($sections);
      $sections[$last]['text'] = trim($sections[$last]['text'].' '.$this->text($block));
    }

    return $sections;
  }

  /**
   * text
   *
   * @param Block $block
   *
   * @return string
   */
  private function text(Block $block): string
  {
    $texts = [$block->value('title'), $block->value('code')];
    foreach (['text', 'table'] as $name)
    {
      // A space between the blocks: "</li><li>", but not around <code> or <strong>
      $html = preg_replace('~</?(?:p|ul|ol|li|table|thead|tbody|tr|th|td|br|div|h[1-6])\b[^>]*>~', ' ', $block->value($name)) ?? '';
      $texts[] = html_entity_decode(strip_tags($html), \ENT_QUOTES | \ENT_HTML5);
    }
    array_push($texts, ...array_map($this->text(...), $block->blocks));

    return trim(preg_replace('/\s+/u', ' ', implode(' ', $texts)) ?? '');
  }

  /**
   * title
   *
   * @param DocumentInterface $document
   *
   * @return string
   */
  private function title(DocumentInterface $document): string
  {
    return str_replace('`', '', (string) $document->getTitle());
  }
}
