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

namespace App\Repository;

use App\Entity\DocumentationPage;
use Austral\EntityBundle\Repository\EntityRepository;

/**
 * Documentation Page Repository.
 *
 * @extends EntityRepository<DocumentationPage>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class DocumentationPageRepository extends EntityRepository
{
  /**
   * selectDocuments
   * All of them with their translations, by position.
   *
   * @return list<DocumentationPage>
   */
  public function selectDocuments(): array
  {
    return $this->createQueryBuilder('root')
      ->leftJoin('root.translates', 'translates')->addSelect('translates')
      ->orderBy('root.position', 'ASC')
      ->getQuery()
      ->getResult();
  }
}
