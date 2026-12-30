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
use Austral\WebsiteBundle\EntityManager\PageEntityManager;

/**
 * Page Languages.
 *
 * The translations of the pages created by the commands: a page has the languages of its names, and its address in each one.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class PageLanguages
{
  /**
   * PageLanguages constructor
   *
   * @param PageEntityManager $pages
   */
  public function __construct(private PageEntityManager $pages)
  {
  }

  /**
   * add
   * The languages that the page does not have. Those it has are not changed.
   *
   * @param Page                  $page
   * @param array<string, string> $names name of the page by language
   *
   * @return list<string> languages added
   */
  public function add(Page $page, array $names): array
  {
    $current = $page->getLanguageCurrent();
    $added = [];
    foreach ($names as $language => $name)
    {
      if (null === $page->getTranslateByLanguage($language))
      {
        $page->setCurrentLanguage($language);
        $page->createNewTranslateByLanguage();
        $page->setName($name);
        $added[] = $language;
      }
    }
    $page->setCurrentLanguage($current);
    if ([] !== $added)
    {
      $this->pages->update($page);
    }

    return $added;
  }
}
