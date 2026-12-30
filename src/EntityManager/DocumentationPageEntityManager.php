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
use App\Entity\DocumentationPage;
use Austral\EntityBundle\EntityManager\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

/**
 * Documentation Page Entity Manager.
 *
 * @extends EntityManager<DocumentationPage>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class DocumentationPageEntityManager extends EntityManager
{
  use DocumentEntityManagerTrait;

  /**
   * DocumentationPageEntityManager constructor
   *
   * @param EntityManagerInterface   $doctrineEntityManager
   * @param EventDispatcherInterface $eventDispatcher
   * @param DocumentationSite        $documentationSite
   */
  public function __construct(EntityManagerInterface $doctrineEntityManager, EventDispatcherInterface $eventDispatcher, private readonly DocumentationSite $documentationSite)
  {
    parent::__construct($doctrineEntityManager, $eventDispatcher, DocumentationPage::class);
  }

  /**
   * {@inheritDoc}
   */
  protected function documentationSite(): DocumentationSite
  {
    return $this->documentationSite;
  }
}
