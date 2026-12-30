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

namespace App\Controller;

use App\Documentation\DocumentationSite;
use App\Documentation\Search\DocumentationSearch;
use Austral\DomainBundle\Services\DomainsManagement;
use Austral\SeoBundle\Seo\SeoMetadata;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Documentation Search Controller.
 *
 * The search of doc.austral.dev: the list of results alone for the search window (XMLHttpRequest), a page otherwise.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final class DocumentationSearchController extends AbstractController
{
  /**
   * DocumentationSearchController constructor
   *
   * @param DocumentationSearch $documentationSearch
   * @param DocumentationSite   $documentationSite
   * @param DomainsManagement   $domainsManagement
   * @param SeoMetadata         $seoMetadata
   * @param TranslatorInterface $translator
   */
  public function __construct(
    private readonly DocumentationSearch $documentationSearch,
    private readonly DocumentationSite $documentationSite,
    private readonly DomainsManagement $domainsManagement,
    private readonly SeoMetadata $seoMetadata,
    private readonly TranslatorInterface $translator,
  ) {
  }

  /**
   * __invoke
   *
   * @param Request $request
   *
   * @return Response
   *
   * @throws NotFoundHttpException on the other site
   */
  #[Route('/{_locale}/search', name: 'app_documentation_search', requirements: ['_locale' => 'fr|en'], methods: ['GET'])]
  public function __invoke(Request $request): Response
  {
    if ($this->documentationSite->getId() !== $this->domainsManagement->getCurrentDomain()?->getId())
    {
      throw new NotFoundHttpException('The search is on the site of the documentation.');
    }
    $query = trim($request->query->getString('q'));
    $context = ['query' => $query, 'isSearched' => mb_strlen($query) >= DocumentationSearch::MIN_LENGTH, 'results' => $this->documentationSearch->search($query)];
    if ($request->isXmlHttpRequest())
    {
      $response = $this->render('documentation/search/results.html.twig', $context);
    }
    else
    {
      $this->seoMetadata->setTitle($this->translator->trans('documentation.search.entitled', domain: 'austral').' - Austral Docs');
      $response = $this->render('documentation/search/page.html.twig', $context);
    }
    $response->headers->set('X-Robots-Tag', 'noindex');
    $response->setVary('X-Requested-With');

    return $response;
  }
}
