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

use Austral\SeoBundle\JsonLd\Catalog\AbstractJsonLdType;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdProperty;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdTypeGroup;
use Austral\SeoBundle\JsonLd\Catalog\JsonLdTypeInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Tech Article Type.
 *
 * TechArticle, the page of a documentation: a type of the project in the catalog of seo-bundle.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AutoconfigureTag(JsonLdTypeInterface::TAG)]
final class TechArticleType extends AbstractJsonLdType
{
  /**
   * {@inheritDoc}
   */
  public function getKey(): string
  {
    return 'tech_article';
  }

  /**
   * {@inheritDoc}
   */
  public function getSchemaType(): string
  {
    return 'TechArticle';
  }

  /**
   * {@inheritDoc}
   */
  public function getGroup(): JsonLdTypeGroup
  {
    return JsonLdTypeGroup::Ai;
  }

  /**
   * {@inheritDoc}
   */
  public function getNestedTypes(): array
  {
    return ['about' => 'SoftwareSourceCode'];
  }

  /**
   * {@inheritDoc}
   */
  protected function properties(): array
  {
    return [
      JsonLdProperty::text('headline', required: true, default: '%page.title%'),
      JsonLdProperty::text('description', default: '%page.description%'),
      JsonLdProperty::image('image', default: '%page.image%'),
      JsonLdProperty::date('dateModified'),
      JsonLdProperty::organization('author', default: '%site.name%'),
      JsonLdProperty::organization('publisher', default: '%site.name%'),
      JsonLdProperty::text('about.name'),
      JsonLdProperty::url('about.codeRepository'),
      JsonLdProperty::url('url', default: '%page.url%'),
      JsonLdProperty::text('inLanguage', default: '%page.language%'),
    ];
  }
}
