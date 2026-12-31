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

use App\Entity\Austral\WebsiteBundle\Page;
use Austral\SeoBundle\Index\IndexedUrl;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;

/**
 * Guides.
 *
 * The pages of austral.dev on one subject each, whose key starts with "guide-": the footer and the section "Guides" show those
 * that are published in the current language (App\Website\Sitemap), in their order.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class Guides
{
  /**
   * Start of the key of these pages.
   */
  public const string PREFIX = 'guide-';

  /**
   * Guides constructor
   *
   * @param Sitemap           $sitemap
   * @param PageEntityManager $pages
   */
  public function __construct(
    private Sitemap $sitemap,
    private PageEntityManager $pages,
  ) {
  }

  /**
   * all
   *
   * @return list<Page>
   */
  public function all(): array
  {
    $published = array_map(static fn (IndexedUrl $url): string => $url->objectId, $this->sitemap->urls());
    $pages = $this->pages->getRepository()?->findBy(['id' => $published], ['position' => 'ASC']) ?? [];

    return array_values(array_filter($pages, static fn (object $page): bool => $page instanceof Page && str_starts_with((string) $page->getKeyname(), self::PREFIX)));
  }
}
