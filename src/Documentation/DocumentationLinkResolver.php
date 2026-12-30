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

use App\Entity\Austral\WebsiteBundle\Page;
use App\Entity\Bundle;
use App\Entity\DocumentationPage;
use Austral\Contracts\Link\LinkResolverInterface;
use Austral\Contracts\Link\ResolvedLink;
use Austral\HttpBundle\Services\HttpRequest;
use Austral\SeoBundle\Context\UrlContext;
use Austral\SeoBundle\Routing\UrlGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Documentation Link Resolver.
 *
 * The internal links to a page of the documentation work on austral.dev too, and those to a page of a site on the other one:
 * seo-bundle resolves the links of the current site only.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsDecorator(LinkResolverInterface::class)]
final readonly class DocumentationLinkResolver implements LinkResolverInterface
{
  /**
   * Classes of the documents, by their name in a link.
   */
  private const array CLASSES = ['Bundle' => Bundle::class, 'DocumentationPage' => DocumentationPage::class];

  /**
   * DocumentationLinkResolver constructor
   *
   * @param LinkResolverInterface  $inner
   * @param DocumentationSite      $documentationSite
   * @param EntityManagerInterface $entityManager
   * @param UrlGenerator           $urlGenerator
   * @param HttpRequest            $httpRequest
   * @param string                 $defaultLanguage
   */
  public function __construct(
    private LinkResolverInterface $inner,
    private DocumentationSite $documentationSite,
    private EntityManagerInterface $entityManager,
    private UrlGenerator $urlGenerator,
    private HttpRequest $httpRequest,
    #[Autowire('%kernel.default_locale%')] private string $defaultLanguage,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public function resolve(string $entityClass, string $id): ?ResolvedLink
  {
    $link = $this->inner->resolve($entityClass, $id);
    $class = self::CLASSES[$entityClass] ?? null;
    if (null !== $link || (null === $class && 'Page' !== $entityClass))
    {
      return $link;
    }
    if (null === $class)
    {
      return $this->page($id);
    }
    $document = $this->entityManager->find($class, $id);
    if (true !== $document?->getUrlParameter($this->documentationSite->context())?->isPublished())
    {
      return null;
    }

    return new ResolvedLink($this->documentationSite->url($document), $document->getTitle(), $document);
  }

  /**
   * page
   * A page of a site, in the language of the request, or in the default one when it is not translated.
   *
   * @param string $id
   *
   * @return ResolvedLink|null null when it is not published
   */
  private function page(string $id): ?ResolvedLink
  {
    $page = $this->entityManager->find(Page::class, $id);
    foreach (null !== $page ? array_unique([(string) $this->httpRequest->getLanguage(), $this->defaultLanguage]) : [] as $language)
    {
      $context = new UrlContext($page->getDomainId(), $language);
      if (true === $page->getUrlParameter($context)?->isPublished())
      {
        return new ResolvedLink($this->urlGenerator->url($page, context: $context), $page->getName(), $page);
      }
    }

    return null;
  }
}
