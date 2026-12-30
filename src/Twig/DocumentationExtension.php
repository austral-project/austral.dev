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

namespace App\Twig;

use App\Documentation\Anchors;
use App\Documentation\DocumentationContent;
use App\Documentation\DocumentationRenderer;
use App\Entity\Bundle;
use App\Entity\BundleStatus;
use App\Entity\FaqQuestion;
use App\Entity\Interfaces\DocumentInterface;
use App\Website\Faq;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * Documentation Extension.
 *
 * Filters and functions of the templates of the documentation.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class DocumentationExtension
{
  /**
   * DocumentationExtension constructor
   *
   * @param DocumentationRenderer $renderer
   * @param Faq                   $faq
   */
  public function __construct(
    private DocumentationRenderer $renderer,
    private Faq $faq,
  ) {
  }

  /**
   * inline
   * A title: its code between backticks becomes <code>.
   *
   * @param string|null $text
   *
   * @return string
   */
  #[AsTwigFilter('documentation_inline', isSafe: ['html'])]
  public function inline(?string $text): string
  {
    return preg_replace('/`([^`]+)`/', '<code>$1</code>', htmlspecialchars((string) $text, \ENT_QUOTES | \ENT_SUBSTITUTE)) ?? '';
  }

  /**
   * anchor
   * Anchor of a title.
   *
   * @param string|null $text
   *
   * @return string
   */
  #[AsTwigFilter('documentation_anchor')]
  public function anchor(?string $text): string
  {
    return Anchors::fromTitle((string) $text);
  }

  /**
   * content
   * The content blocks of a page and its titles.
   *
   * @param string|\Stringable $html
   *
   * @return DocumentationContent
   */
  #[AsTwigFilter('documentation_content', preEscape: 'html')]
  public function content(string|\Stringable $html): DocumentationContent
  {
    return DocumentationContent::fromHtml((string) $html);
  }

  /**
   * menu
   *
   * @param object|null $page the current page: a document or a page of the site
   *
   * @return string
   */
  #[AsTwigFunction('documentation_menu', isSafe: ['html'])]
  public function menu(?object $page = null): string
  {
    return $this->renderer->menu($page instanceof DocumentInterface ? $page : null);
  }

  /**
   * pager
   *
   * @param DocumentInterface $document
   *
   * @return string
   */
  #[AsTwigFunction('documentation_pager', isSafe: ['html'])]
  public function pager(DocumentInterface $document): string
  {
    return $this->renderer->pager($document);
  }

  /**
   * faq
   *
   * @param Bundle $bundle
   *
   * @return list<FaqQuestion>
   */
  #[AsTwigFunction('documentation_faq')]
  public function faq(Bundle $bundle): array
  {
    return $this->faq->bundleQuestions($bundle);
  }

  /**
   * bundleStatus
   *
   * @param Bundle $bundle
   *
   * @return BundleStatus|null
   */
  #[AsTwigFunction('documentation_bundle_status')]
  public function bundleStatus(Bundle $bundle): ?BundleStatus
  {
    return $this->renderer->status($bundle);
  }

  /**
   * overview
   *
   * @return string
   */
  #[AsTwigFunction('documentation_overview', isSafe: ['html'])]
  public function overview(): string
  {
    return $this->renderer->overview();
  }
}
