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

use Austral\DomainBundle\Services\DomainsManagement;
use Austral\SeoBundle\Context\UrlContext;
use Austral\SeoBundle\Routing\UrlGenerator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Social Image.
 *
 * The image shown when a page is shared, for the pages that have none in the back office: one by site and by language,
 * public/images/social/<keyname of the site>-<language>.png.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class SocialImage
{
  /**
   * Size of the images, the one that the social networks ask for.
   */
  public const int WIDTH = 1200;

  public const int HEIGHT = 630;

  /**
   * SocialImage constructor
   *
   * @param DomainsManagement<object> $domainsManagement
   * @param UrlGenerator              $urlGenerator
   * @param string                    $directory
   */
  public function __construct(
    private DomainsManagement $domainsManagement,
    private UrlGenerator $urlGenerator,
    #[Autowire('%kernel.project_dir%/public')] private string $directory,
  ) {
  }

  /**
   * url
   *
   * @param UrlContext $context
   *
   * @return string|null absolute URL, null without image for this site in this language
   */
  public function url(UrlContext $context): ?string
  {
    $site = $this->domainsManagement->getDomainByIdOrMaster($context->domainId)?->getKeyname();
    $path = \sprintf('images/social/%s-%s.png', $site, $context->language);
    if (null === $site || !is_file($this->directory.'/'.$path))
    {
      return null;
    }

    // The social networks keep an image by address: another address when it changes
    return $this->urlGenerator->absolute($path, $context).'?v='.substr((string) hash_file('xxh128', $this->directory.'/'.$path), 0, 8);
  }
}
