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

namespace App\JsonLd;

use App\Documentation\DocumentationSite;
use App\Entity\FaqQuestion;
use App\Website\Faq;
use Austral\SeoBundle\Context\UrlContext;
use Austral\SeoBundle\JsonLd\Variable\SiteVariableProviderInterface;
use Austral\SeoBundle\JsonLd\Variable\Variable;
use Austral\SeoBundle\JsonLd\Variable\VariableGroup;
use Austral\SeoBundle\JsonLd\Variable\VariableType;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Faq Variable Provider.
 *
 * The questions of the FAQ for the structured data of austral.dev: %site.questions%, with %item.question% and %item.answer%.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AutoconfigureTag(SiteVariableProviderInterface::TAG)]
final readonly class FaqVariableProvider implements SiteVariableProviderInterface
{
  /**
   * FaqVariableProvider constructor
   *
   * @param DocumentationSite $documentationSite
   * @param Faq               $faq
   */
  public function __construct(
    private DocumentationSite $documentationSite,
    private Faq $faq,
  ) {
  }

  /**
   * {@inheritDoc}
   */
  public function getSiteVariables(): array
  {
    return [new Variable('site.questions', VariableType::Collection, VariableGroup::Site, 'json_ld.variables.site.questions', itemClass: FaqQuestion::class)];
  }

  /**
   * {@inheritDoc}
   */
  public function getSiteValues(UrlContext $context): array
  {
    return $context->domainId !== $this->documentationSite->getId() ? ['site.questions' => $this->faq->questions()] : [];
  }
}
