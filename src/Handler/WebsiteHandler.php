<?php

/*
 * This file is part of the Austral Website Bundle package.
 *
 * (c) Austral <support@austral.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Handler;

use App\Documentation\DocumentExcerpt;
use App\Entity\Austral\WebsiteBundle\Page;
use App\Entity\Bundle;
use App\Entity\DocumentationPage;
use Austral\SeoBundle\Context\UrlContextProviderInterface;
use Austral\SeoBundle\Seo\SeoMetadata;
use Austral\ToolsBundle\Services\Debug;
use Austral\WebsiteBundle\Config\ConfigVariable;
use Austral\WebsiteBundle\Configuration\WebsiteConfiguration;
use Austral\WebsiteBundle\Handler\WebsiteHandler as BaseWebsiteHandler;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Austral Website Handler of the application.
 *
 * Set in austral_website.handler. For a page: pageBefore(), initPageEntity<short class name of the object>() when it
 * exists (initPageEntityPage() for a Page), init(), then pageAfter(). The dependencies come by the constructor, after
 * the arguments of the parent; a state of the request is forgotten in reset() (call parent::reset()).
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class WebsiteHandler extends BaseWebsiteHandler
{
  /**
   * WebsiteHandler constructor
   *
   * @param EventDispatcherInterface           $dispatcher
   * @param TranslatorInterface                $translator
   * @param RouterInterface                    $router
   * @param RequestStack                       $requestStack
   * @param string                             $environment          kernel.environment
   * @param Debug|null                         $debug
   * @param AuthorizationCheckerInterface|null $authorizationChecker
   * @param WebsiteConfiguration               $websiteConfiguration
   * @param ConfigVariable                     $configVariable
   * @param SeoMetadata<object>                $seoMetadata
   * @param UrlContextProviderInterface        $urlContextProvider
   * @param DocumentExcerpt                    $documentExcerpt
   */
  public function __construct(
    EventDispatcherInterface $dispatcher,
    TranslatorInterface $translator,
    RouterInterface $router,
    RequestStack $requestStack,
    string $environment,
    ?Debug $debug,
    ?AuthorizationCheckerInterface $authorizationChecker,
    WebsiteConfiguration $websiteConfiguration,
    ConfigVariable $configVariable,
    private readonly SeoMetadata $seoMetadata,
    private readonly UrlContextProviderInterface $urlContextProvider,
    private readonly DocumentExcerpt $documentExcerpt,
  ) {
    parent::__construct($dispatcher, $translator, $router, $requestStack, $environment, $debug, $authorizationChecker, $websiteConfiguration, $configVariable);
  }

  /**
   * pageBefore
   * First step of every page.
   *
   * @return void
   */
  protected function pageBefore(): void
  {
  }

  /**
   * initPageEntityPage
   * Step of the pages whose object is a Page.
   *
   * @return void
   */
  protected function initPageEntityPage(): void
  {
  }

  /**
   * initPageEntityDocumentationPage
   * Step of the pages of the documentation: the name of the bundle or of the guide is in the title of its pages, unless a
   * title is given to the URL.
   *
   * @return void
   */
  protected function initPageEntityDocumentationPage(): void
  {
    $page = $this->page;
    $index = $page instanceof DocumentationPage ? $page->getBundle() ?? $page->getParent() : null;
    if (null === $page || null === $index || null === $this->urlParameter || '' !== trim((string) $this->urlParameter->getSeoTitle()))
    {
      return;
    }
    $suffix = $this->urlContextProvider->getSettings($this->urlParameter->getContext())->titleSuffix;
    $this->seoMetadata->setTitle(str_replace('`', '', trim(\sprintf('%s - %s %s', $page, $index, $suffix))));
  }

  /**
   * init
   * Step of every page, after initPageEntity<class>(): the description of a page without description in its URL is its summary,
   * followed by the start of its text in the documentation.
   *
   * @return void
   */
  protected function init(): void
  {
    if (null === $this->urlParameter || '' !== trim((string) $this->urlParameter->getSeoDescription()))
    {
      return;
    }
    $description = match (true)
    {
      $this->page instanceof Bundle || $this->page instanceof DocumentationPage => $this->documentExcerpt->of($this->page),
      $this->page instanceof Page => trim((string) $this->page->getSummary()),
      default => '',
    };
    if ('' !== $description)
    {
      $this->seoMetadata->setDescription($description);
    }
  }

  /**
   * pageAfter
   * Last step of every page.
   *
   * @return void
   */
  protected function pageAfter(): void
  {
  }
}
