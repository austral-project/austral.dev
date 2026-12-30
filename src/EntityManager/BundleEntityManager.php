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
use App\Entity\Bundle;
use Austral\EntityBundle\EntityManager\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Bundle Entity Manager.
 *
 * @extends EntityManager<Bundle>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class BundleEntityManager extends EntityManager
{
  use DocumentEntityManagerTrait;

  /**
   * BundleEntityManager constructor
   *
   * @param EntityManagerInterface   $doctrineEntityManager
   * @param EventDispatcherInterface $eventDispatcher
   * @param DocumentationSite        $documentationSite
   */
  public function __construct(EntityManagerInterface $doctrineEntityManager, EventDispatcherInterface $eventDispatcher, private readonly DocumentationSite $documentationSite)
  {
    parent::__construct($doctrineEntityManager, $eventDispatcher, Bundle::class);
  }

  /**
   * {@inheritDoc}
   */
  protected function documentationSite(): DocumentationSite
  {
    return $this->documentationSite;
  }
}
