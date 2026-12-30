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

namespace App\Design;

use Austral\SeoBundle\Entity\Interfaces\UrlParameterInterface;
use Austral\SeoBundle\Seo\SeoMetadata;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

/**
 * Site Languages.
 *
 * The links of a page to the same page in the other languages, those given to the search engines (hreflang).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class SiteLanguages
{
  /**
   * SiteLanguages constructor
   *
   * @param SeoMetadata<UrlParameterInterface<object>> $seoMetadata
   * @param RequestStack                               $requestStack
   */
  public function __construct(
    private SeoMetadata $seoMetadata,
    private RequestStack $requestStack,
  ) {
  }

  /**
   * links
   *
   * @return array<string, string> addresses by language, without the current one; none when the page has no other language
   */
  #[AsTwigFunction('site_languages')]
  public function links(): array
  {
    $links = array_column($this->seoMetadata->getAlternates(), 'url', 'hreflang');
    unset($links['x-default'], $links[(string) $this->requestStack->getMainRequest()?->getLocale()]);

    return $links;
  }
}
