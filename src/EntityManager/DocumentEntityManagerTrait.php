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

namespace App\EntityManager;

use App\Documentation\DocumentationSite;
use App\Entity\Interfaces\DocumentInterface;
use Austral\Contracts\Entity\EntityInterface;

/**
 * Document Entity Manager Trait.
 *
 * A new document of the documentation belongs to the site doc.austral.dev, after the others.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
trait DocumentEntityManagerTrait
{
  /**
   * documentationSite
   *
   * @return DocumentationSite
   */
  abstract protected function documentationSite(): DocumentationSite;

  /**
   * create
   *
   * @param array<string, mixed> $values
   *
   * @return EntityInterface<object>
   */
  public function create(array $values = []): EntityInterface
  {
    $document = parent::create($values);
    if ($document instanceof DocumentInterface && method_exists($document, 'setDomainIds') && method_exists($document, 'setPosition'))
    {
      $document->setDomainIds([$this->documentationSite()->getId()]);
      $document->setPosition($this->countAll() + 1);
    }

    return $document;
  }
}
