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

use App\Documentation\Exception\DocumentationException;
use App\Documentation\Model\Block;
use App\Entity\Austral\ContentBlockBundle\Component;
use App\Entity\Austral\ContentBlockBundle\ComponentValue;
use App\Entity\Bundle;
use App\Entity\DocumentationPage;
use App\Entity\Interfaces\DocumentInterface;
use Austral\CacheBundle\Cache\CacheTag;
use Austral\CacheBundle\Cache\RenderCache;
use Austral\HttpBundle\Services\HttpRequest;
use Symfony\Component\String\TruncateMode;
use Symfony\Component\String\UnicodeString;

/**
 * Document Excerpt.
 *
 * The summary of a document, then its first texts, on one line: its description for the search engines. Kept in the cache until
 * the document changes.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class DocumentExcerpt
{
  /**
   * Length that the search engines show.
   */
  public const int LENGTH = 160;

  /**
   * DocumentExcerpt constructor
   *
   * @param BlockStore  $blockStore
   * @param RenderCache $renderCache
   * @param HttpRequest $httpRequest
   */
  public function __construct(
    private BlockStore $blockStore,
    private RenderCache $renderCache,
    private HttpRequest $httpRequest,
  ) {
  }

  /**
   * of
   *
   * @param DocumentInterface $document
   *
   * @return string empty without text
   */
  public function of(DocumentInterface $document): string
  {
    return $this->renderCache->get(
      'documentation_excerpt',
      (string) $document->getId(),
      fn (): string => $this->read($document),
      tags: array_map(CacheTag::forClass(...), [Bundle::class, DocumentationPage::class, Component::class, ComponentValue::class]),
    );
  }

  /**
   * read
   *
   * @param DocumentInterface $document
   *
   * @return string
   */
  private function read(DocumentInterface $document): string
  {
    $translate = $document->getDocumentTranslate((string) $this->httpRequest->getLanguage());
    try
    {
      $blocks = null !== $translate ? $this->blockStore->read($translate) : [];
    }
    catch (DocumentationException)
    {
      // A block that is not one of the documentation: the summary only
      $blocks = [];
    }
    $text = trim((string) $translate?->getSummary());
    foreach ($blocks as $block)
    {
      if (Block::TEXT === $block->type && mb_strlen($text) < self::LENGTH)
      {
        $html = preg_replace('~</?(?:p|ul|ol|li|br)\b[^>]*>~', ' ', $block->value('text')) ?? '';
        $text = trim($text.' '.html_entity_decode(strip_tags($html), \ENT_QUOTES | \ENT_HTML5));
      }
    }

    return new UnicodeString($text)->collapseWhitespace()->truncate(self::LENGTH, '…', TruncateMode::WordBefore)->toString();
  }
}
