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

use App\Entity\Bundle;
use App\Entity\DocumentationPage;
use App\Entity\Interfaces\DocumentInterface;
use Austral\HttpBundle\Services\HttpRequest;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Documentation Navigation.
 *
 * The documents published in the language of the request, in the order of the documentation: the guides, the bundles by
 * category, and the pages of each one.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class DocumentationNavigation implements ResetInterface
{
  /**
   * @var list<Bundle>|null
   */
  private ?array $bundles = null;

  /**
   * @var list<DocumentationPage>|null
   */
  private ?array $pages = null;

  /**
   * DocumentationNavigation constructor
   *
   * @param EntityManagerInterface $entityManager
   * @param HttpRequest            $httpRequest
   * @param DocumentationSite      $documentationSite
   */
  public function __construct(
    private readonly EntityManagerInterface $entityManager,
    private readonly HttpRequest $httpRequest,
    private readonly DocumentationSite $documentationSite,
  ) {
  }

  /**
   * documents
   *
   * @return list<DocumentInterface>
   */
  public function documents(): array
  {
    $documents = [];
    foreach ([...$this->guides(), ...$this->bundles()] as $index)
    {
      array_push($documents, $index, ...$this->pagesOf($index));
    }

    return $documents;
  }

  /**
   * guides
   * The first page of each guide.
   *
   * @return list<DocumentationPage>
   */
  public function guides(): array
  {
    return array_values(array_filter($this->pages(), static fn (DocumentationPage $page): bool => $page->isFolderIndex()));
  }

  /**
   * categories
   *
   * @return array<string, list<Bundle>> bundles by category, without the empty ones
   */
  public function categories(): array
  {
    $categories = [];
    foreach (Bundle::CATEGORIES as $category)
    {
      $categories[$category] = array_values(array_filter($this->bundles(), static fn (Bundle $bundle): bool => $category === $bundle->getCategory()));
    }

    return array_filter($categories);
  }

  /**
   * index
   * First page of the folder of a document: its bundle, or the first page of its guide.
   *
   * @param DocumentInterface $document
   *
   * @return DocumentInterface
   */
  public function index(DocumentInterface $document): DocumentInterface
  {
    return $document instanceof DocumentationPage ? ($document->getBundle() ?? $document->getParent() ?? $document) : $document;
  }

  /**
   * pagesOf
   *
   * @param DocumentInterface $index a bundle or the first page of a guide
   *
   * @return list<DocumentationPage>
   */
  public function pagesOf(DocumentInterface $index): array
  {
    return array_values(array_filter($this->pages(), static fn (DocumentationPage $page): bool => $index === ($page->getBundle() ?? $page->getParent())));
  }

  /**
   * siblings
   * The documents before and after a document, in its folder.
   *
   * @param DocumentInterface $document
   *
   * @return array{previous: DocumentInterface|null, next: DocumentInterface|null}
   */
  public function siblings(DocumentInterface $document): array
  {
    $index = $this->index($document);
    $documents = [$index, ...$this->pagesOf($index)];
    $position = array_search($document, $documents, true);

    return [
      'previous' => \is_int($position) && $position > 0 ? $documents[$position - 1] : null,
      'next' => \is_int($position) ? $documents[$position + 1] ?? null : null,
    ];
  }

  /**
   * {@inheritDoc}
   */
  public function reset(): void
  {
    $this->bundles = $this->pages = null;
  }

  /**
   * bundles
   *
   * @return list<Bundle>
   */
  private function bundles(): array
  {
    return $this->bundles ??= array_values(array_filter($this->entityManager->getRepository(Bundle::class)->selectDocuments(), $this->isShown(...)));
  }

  /**
   * pages
   *
   * @return list<DocumentationPage>
   */
  private function pages(): array
  {
    return $this->pages ??= array_values(array_filter($this->entityManager->getRepository(DocumentationPage::class)->selectDocuments(), $this->isShown(...)));
  }

  /**
   * isShown
   *
   * @param DocumentInterface $document
   *
   * @return bool
   */
  private function isShown(DocumentInterface $document): bool
  {
    return null !== $document->getDocumentTranslate((string) $this->httpRequest->getLanguage()) && true === $document->getUrlParameter($this->documentationSite->context())?->isPublished();
  }
}
