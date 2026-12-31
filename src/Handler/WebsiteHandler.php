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
use App\Documentation\DocumentSeo;
use App\Entity\Austral\WebsiteBundle\Page;
use App\Entity\DocumentationPage;
use App\Entity\Interfaces\DocumentInterface;
use App\Website\SocialImage;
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
   * @param DocumentSeo                        $documentSeo
   * @param SocialImage                        $socialImage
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
    private readonly DocumentSeo $documentSeo,
    private readonly SocialImage $socialImage,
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
   * initPageEntityBundle
   * Step of the pages of the bundles.
   *
   * @return void
   */
  protected function initPageEntityBundle(): void
  {
    $this->initDocumentTitle();
  }

  /**
   * initPageEntityDocumentationPage
   * Step of the pages of the documentation.
   *
   * @return void
   */
  protected function initPageEntityDocumentationPage(): void
  {
    $this->initDocumentTitle();
  }

  /**
   * init
   * Step of every page, after initPageEntity<class>(): its description and its image, unless they are given to its URL.
   *
   * @return void
   */
  protected function init(): void
  {
    if (null === $this->urlParameter)
    {
      return;
    }
    if ('' === trim((string) $this->urlParameter->getSeoDescription()))
    {
      $this->initDescription();
    }
    if (null === $this->seoMetadata->getImage() && null !== $image = $this->socialImage->url($this->urlParameter->getContext()))
    {
      $this->seoMetadata->setImage($image);
      $this->templateParameters?->addParameters('socialImage', ['width' => SocialImage::WIDTH, 'height' => SocialImage::HEIGHT]);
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

  /**
   * initDocumentTitle
   * The title of a document (App\Documentation\DocumentSeo), or its name with the one of its bundle or of its guide, unless a
   * title is given to its URL.
   *
   * @return void
   */
  private function initDocumentTitle(): void
  {
    if (!$this->page instanceof DocumentInterface || null === $this->urlParameter || '' !== trim((string) $this->urlParameter->getSeoTitle()))
    {
      return;
    }
    $context = $this->urlParameter->getContext();
    $index = $this->page instanceof DocumentationPage ? $this->page->getBundle() ?? $this->page->getParent() : null;
    $title = $this->documentSeo->title($this->page, $context->language) ?? (null !== $index ? \sprintf('%s - %s', $this->page, $index) : null);
    if (null !== $title)
    {
      $this->seoMetadata->setTitle(str_replace('`', '', trim($title.' '.$this->urlContextProvider->getSettings($context)->titleSuffix)));
    }
  }

  /**
   * initDescription
   * The one of a document (App\Documentation\DocumentSeo), or its summary followed by the start of its text; the summary of
   * another page.
   *
   * @return void
   */
  private function initDescription(): void
  {
    $description = match (true)
    {
      $this->page instanceof DocumentInterface => $this->documentSeo->description($this->page, (string) $this->urlParameter?->getContext()->language) ?? $this->documentExcerpt->of($this->page),
      $this->page instanceof Page => trim((string) $this->page->getSummary()),
      default => '',
    };
    if ('' !== $description)
    {
      $this->seoMetadata->setDescription($description);
    }
  }
}
