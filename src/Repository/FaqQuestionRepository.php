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
use App\Entity\FaqQuestion;
use Austral\EntityBundle\Repository\EntityRepository;

/**
 * Faq Question Repository.
 *
 * @extends EntityRepository<FaqQuestion>
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
class FaqQuestionRepository extends EntityRepository
{
  /**
   * selectPublished
   * The questions published that have a translation in the language, by position.
   *
   * @param string      $language
   * @param bool        $isHighlighted those of the homepage only
   * @param Bundle|null $bundle        those of a bundle only
   *
   * @return list<FaqQuestion>
   */
  public function selectPublished(string $language, bool $isHighlighted = false, ?Bundle $bundle = null): array
  {
    $queryBuilder = $this->createQueryBuilder('root')
      ->innerJoin('root.translates', 'translate', 'WITH', 'translate.language = :language')
      ->leftJoin('root.translates', 'translates')->addSelect('translates')
      ->leftJoin('root.category', 'category')->addSelect('category')
      ->leftJoin('category.translates', 'categoryTranslates')->addSelect('categoryTranslates')
      ->leftJoin('root.bundles', 'bundles')->addSelect('bundles')
      ->leftJoin('bundles.translates', 'bundlesTranslates')->addSelect('bundlesTranslates')
      ->leftJoin('root.pages', 'pages')->addSelect('pages')
      ->leftJoin('pages.translates', 'pagesTranslates')->addSelect('pagesTranslates')
      ->where('root.isPublished = true')
      ->setParameter('language', $language)
      ->orderBy('root.position', 'ASC');
    if ($isHighlighted)
    {
      $queryBuilder->andWhere('root.isHighlighted = true');
    }
    if (null !== $bundle)
    {
      $queryBuilder->andWhere(':bundle MEMBER OF root.bundles')->setParameter('bundle', $bundle);
    }

    return $queryBuilder->getQuery()->getResult();
  }
}
