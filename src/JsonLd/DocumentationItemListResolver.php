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

namespace App\JsonLd;

use App\Documentation\DocumentationNavigation;
use App\Documentation\DocumentationSite;
use App\Entity\Interfaces\DocumentInterface;
use Austral\SeoBundle\JsonLd\JsonLdContext;
use Austral\SeoBundle\JsonLd\Mapping\ItemListResolverInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Documentation Item List Resolver.
 *
 * The objects of the type ItemList on doc.austral.dev: the guides and the bundles on the homepage, the pages of a guide or of a
 * bundle on its first page.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AutoconfigureTag(ItemListResolverInterface::TAG)]
final readonly class DocumentationItemListResolver implements ItemListResolverInterface
{
  /**
   * DocumentationItemListResolver constructor
   *
   * @param DocumentationSite       $site
   * @param DocumentationNavigation $navigation
   */
  public function __construct(
    private DocumentationSite $site,
    private DocumentationNavigation $navigation,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public function resolve(JsonLdContext $context, int $limit): ?iterable
  {
    if ($context->urlContext->domainId !== $this->site->getId())
    {
      return null;
    }
    if ($context->isHomepage)
    {
      return [...$this->navigation->guides(), ...array_merge(...array_values($this->navigation->categories()))];
    }
    $document = $context->getObject();

    return $document instanceof DocumentInterface ? $this->navigation->pagesOf($document) : null;
  }
}
