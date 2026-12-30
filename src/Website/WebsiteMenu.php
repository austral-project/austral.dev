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

use Austral\ContentBlockBundle\Entity\Interfaces\ComponentsInterface;
use Austral\ContentBlockBundle\Loader\ComponentLoader;
use Austral\HttpBundle\Services\HttpRequest;
use Austral\WebsiteBundle\Entity\Interfaces\PageInterface;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;

/**
 * Website Menu.
 *
 * The entries of the menu of austral.dev: the sections of the homepage that have an anchor and a name for the menu, on every page
 * of the site.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class WebsiteMenu
{
  /**
   * WebsiteMenu constructor
   *
   * @param ComponentLoader   $componentLoader
   * @param HttpRequest       $httpRequest
   * @param PageEntityManager $pages
   */
  public function __construct(
    private ComponentLoader $componentLoader,
    private HttpRequest $httpRequest,
    private PageEntityManager $pages,
  ) {
  }

  /**
   * entries
   *
   * @param PageInterface $page
   *
   * @return array<string, string> names by anchor
   */
  public function entries(PageInterface $page): array
  {
    $entries = [];
    $homepage = $page->getIsHomepage() ? $page : $this->pages->getRepository()?->retrieveHomepage([(string) $page->getDomainId()]);
    $translate = $homepage?->getTranslateByLanguage((string) $this->httpRequest->getLanguage());
    foreach ($translate instanceof ComponentsInterface ? $this->componentLoader->loadArea($translate)->blocks : [] as $block)
    {
      $name = $block->values['menu'] ?? null;
      if (null !== $block->anchor && \is_string($name) && '' !== $name)
      {
        $entries[$block->anchor] = $name;
      }
    }

    return $entries;
  }
}
