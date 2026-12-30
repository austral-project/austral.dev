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

use App\Entity\Austral\SeoBundle\UrlParameter;
use App\Entity\Bundle;
use App\Entity\BundleStatus;
use App\Entity\DocumentationPage;
use App\Entity\Interfaces\DocumentInterface;
use Austral\CacheBundle\Cache\CacheTag;
use Austral\CacheBundle\Cache\RenderCache;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Environment;

/**
 * Documentation Renderer.
 *
 * The parts of the pages that show other documents: the menu, the previous and next pages, the overview of the
 * homepage. They are kept in the cache until a document or a URL changes.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class DocumentationRenderer
{
  /**
   * DocumentationRenderer constructor
   *
   * @param DocumentationNavigation $navigation
   * @param RenderCache             $renderCache
   * @param Environment             $twig
   * @param EntityManagerInterface  $entityManager
   */
  public function __construct(
    private DocumentationNavigation $navigation,
    private RenderCache $renderCache,
    private Environment $twig,
    private EntityManagerInterface $entityManager,
  ) {
  }

  /**
   * menu
   *
   * @param DocumentInterface|null $document the current one
   *
   * @return string
   */
  public function menu(?DocumentInterface $document): string
  {
    return $this->render('menu', $document, fn (): array => [
      'current' => $document,
      'navigation' => $this->navigation,
    ]);
  }

  /**
   * pager
   *
   * @param DocumentInterface $document
   *
   * @return string
   */
  public function pager(DocumentInterface $document): string
  {
    return $this->render('pager', $document, fn (): array => $this->navigation->siblings($document));
  }

  /**
   * overview
   *
   * @return string
   */
  public function overview(): string
  {
    return $this->render('overview', null, fn (): array => ['navigation' => $this->navigation]);
  }

  /**
   * bundles
   * Every bundle, for austral.dev.
   *
   * @return string
   */
  public function bundles(): string
  {
    return $this->render('bundles', null, fn (): array => ['navigation' => $this->navigation, 'statuses' => $this->statuses()], [CacheTag::forClass(BundleStatus::class)]);
  }

  /**
   * status
   *
   * @param Bundle $bundle
   *
   * @return BundleStatus|null null before the first app:bundles:refresh
   */
  public function status(Bundle $bundle): ?BundleStatus
  {
    return $this->entityManager->find(BundleStatus::class, (string) $bundle->getKeyname());
  }

  /**
   * statuses
   *
   * @return array<string, BundleStatus> by key of the bundle
   */
  private function statuses(): array
  {
    $statuses = $this->entityManager->getRepository(BundleStatus::class)->findAll();

    return array_combine(array_map(static fn (BundleStatus $status): string => $status->getKeyname(), $statuses), $statuses);
  }

  /**
   * render
   *
   * @param string                           $name
   * @param DocumentInterface|null           $document
   * @param \Closure(): array<string, mixed> $context  called without cache only
   * @param list<string>                     $tags     cache tags of this part only
   *
   * @return string
   */
  private function render(string $name, ?DocumentInterface $document, \Closure $context, array $tags = []): string
  {
    return $this->renderCache->get(
      'documentation_'.$name,
      $document?->getId() ?? 'home',
      fn (): string => $this->twig->render(\sprintf('documentation/%1$s/%1$s.html.twig', $name), $context()),
      tags: [CacheTag::forClass(Bundle::class), CacheTag::forClass(DocumentationPage::class), CacheTag::forClass(UrlParameter::class), ...$tags],
    );
  }
}
