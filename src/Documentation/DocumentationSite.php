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

use App\Documentation\Exception\DocumentationException;
use Austral\DomainBundle\Services\DomainsManagement;
use Austral\HttpBundle\Services\HttpRequest;
use Austral\SeoBundle\Context\UrlContext;
use Austral\SeoBundle\Routing\UrlGenerator;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;

/**
 * Documentation Site.
 *
 * The site doc.austral.dev among the domains, created by app:install.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class DocumentationSite
{
  /**
   * Keyname of the domain.
   */
  public const string KEYNAME = 'documentation';

  /**
   * DocumentationSite constructor
   *
   * @param DomainsManagement<object> $domainsManagement
   * @param UrlGenerator              $urlGenerator
   * @param PageEntityManager         $pages
   * @param HttpRequest               $httpRequest
   */
  public function __construct(
    private DomainsManagement $domainsManagement,
    private UrlGenerator $urlGenerator,
    private PageEntityManager $pages,
    private HttpRequest $httpRequest,
  ) {
  }

  /**
   * getId
   *
   * @return string
   *
   * @throws DocumentationException when the site does not exist
   */
  public function getId(): string
  {
    $domain = $this->domainsManagement->getDomainById(self::KEYNAME);

    return null !== $domain ? (string) $domain->getId() : throw new DocumentationException('The site of the documentation does not exist: run "php bin/console app:install".');
  }

  /**
   * context
   * Its URLs in the language of the request, whatever the current site.
   *
   * @return UrlContext
   */
  public function context(): UrlContext
  {
    return new UrlContext($this->getId(), (string) $this->httpRequest->getLanguage());
  }

  /**
   * url
   * Absolute URL of a document, or of the homepage.
   *
   * @param object|null $document
   *
   * @return string|null
   */
  public function url(?object $document = null): ?string
  {
    $document ??= $this->pages->getRepository()?->retrieveHomepage([$this->getId()]);

    return null !== $document ? $this->urlGenerator->url($document, context: $this->context()) : null;
  }
}
