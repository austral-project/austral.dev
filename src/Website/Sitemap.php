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

namespace App\Website;

use Austral\SeoBundle\Context\UrlContextProviderInterface;
use Austral\SeoBundle\EntityManager\UrlParameterEntityManager;
use Austral\SeoBundle\Index\IndexedUrl;
use Austral\SeoBundle\Index\UrlIndex;
use Austral\SeoBundle\Sitemap\SitemapBuilder;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;

/**
 * Sitemap.
 *
 * The pages of the current site for its page "sitemap": those of sitemap.xml (published, indexed, in the sitemap and not
 * protected), with the sections of the homepage.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class Sitemap
{
  /**
   * Sitemap constructor
   *
   * @param UrlContextProviderInterface       $urlContextProvider
   * @param UrlParameterEntityManager<object> $urlParameters
   * @param UrlIndex<object>                  $urlIndex
   * @param PageEntityManager                 $pages
   * @param WebsiteMenu                       $websiteMenu
   */
  public function __construct(
    private UrlContextProviderInterface $urlContextProvider,
    private UrlParameterEntityManager $urlParameters,
    private UrlIndex $urlIndex,
    private PageEntityManager $pages,
    private WebsiteMenu $websiteMenu,
  ) {
  }

  /**
   * urls
   *
   * @return list<IndexedUrl> by path, the homepage first
   */
  public function urls(): array
  {
    $context = $this->urlContextProvider->getCurrentContext();
    $urls = array_map(fn (array $row): ?IndexedUrl => $this->urlIndex->findById($row['id'], $context), $this->urlParameters->getRepository()?->selectSitemapRows($context, 0, SitemapBuilder::MAX_URLS) ?? []);

    return array_values(array_filter($urls, static fn (?IndexedUrl $url): bool => null !== $url && !$url->isProtected()));
  }

  /**
   * sections
   *
   * @return array<string, string> names of the sections of the homepage, by anchor
   */
  public function sections(): array
  {
    $homepage = $this->pages->getRepository()?->retrieveHomepage([(string) $this->urlContextProvider->getCurrentContext()->domainId]);

    return null !== $homepage ? $this->websiteMenu->entries($homepage) : [];
  }
}
