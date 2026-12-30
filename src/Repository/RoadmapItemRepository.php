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

use App\Entity\Bundle;
use App\Entity\RoadmapItem;
use Austral\EntityBundle\Repository\EntityRepository;

/**
 * Roadmap Item Repository.
 *
 * @extends EntityRepository<RoadmapItem>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class RoadmapItemRepository extends EntityRepository
{
  /**
   * selectPublished
   *
   * @param string      $language only the items translated in it
   * @param Bundle|null $bundle   only the items linked to it
   *
   * @return list<RoadmapItem>
   */
  public function selectPublished(string $language, ?Bundle $bundle = null): array
  {
    $queryBuilder = $this->createQueryBuilder('root')
      ->innerJoin('root.translates', 'translate', 'WITH', 'translate.language = :language')
      ->leftJoin('root.translates', 'translates')->addSelect('translates')
      ->where('root.isPublished = true')
      ->setParameter('language', $language)
      ->orderBy('root.position', 'ASC');
    if (null !== $bundle)
    {
      $queryBuilder->andWhere(':bundle MEMBER OF root.bundles')->setParameter('bundle', $bundle);
    }

    return $queryBuilder->getQuery()->getResult();
  }
}
