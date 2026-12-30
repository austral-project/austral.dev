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
 * Software Source Code Type.
 *
 * SoftwareSourceCode, the code of a bundle: a type of the project in the catalog of seo-bundle.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AutoconfigureTag(JsonLdTypeInterface::TAG)]
final class SoftwareSourceCodeType extends AbstractJsonLdType
{
  /**
   * {@inheritDoc}
   */
  public function getKey(): string
  {
    return 'software_source_code';
  }

  /**
   * {@inheritDoc}
   */
  public function getSchemaType(): string
  {
    return 'SoftwareSourceCode';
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
  protected function properties(): array
  {
    return [
      JsonLdProperty::text('name', required: true, default: '%page.name%'),
      JsonLdProperty::text('description', default: '%page.description%'),
      JsonLdProperty::url('codeRepository'),
      JsonLdProperty::text('programmingLanguage'),
      JsonLdProperty::text('runtimePlatform'),
      JsonLdProperty::url('license'),
      JsonLdProperty::organization('author', default: '%site.name%'),
      JsonLdProperty::url('url', default: '%page.url%'),
    ];
  }
}
