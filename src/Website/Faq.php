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

namespace App\Website;

use App\Entity\Bundle;
use App\Entity\FaqCategory;
use App\Entity\FaqQuestion;
use App\Repository\FaqQuestionRepository;
use Austral\HttpBundle\Services\HttpRequest;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Faq.
 *
 * The questions of austral.dev and of the documentation of the bundles, in the language of the request.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class Faq
{
  /**
   * Scopes of the section "faq": the highlighted questions, or all of them by category.
   */
  public const string HIGHLIGHTED = 'highlighted';
  public const string ALL = 'all';

  /**
   * Faq constructor
   *
   * @param EntityManagerInterface $entityManager
   * @param HttpRequest            $httpRequest
   */
  public function __construct(
    private EntityManagerInterface $entityManager,
    private HttpRequest $httpRequest,
  ) {
  }

  /**
   * questions
   *
   * @param string $scope
   *
   * @return list<FaqQuestion>
   */
  public function questions(string $scope = self::ALL): array
  {
    return $this->repository()->selectPublished((string) $this->httpRequest->getLanguage(), self::HIGHLIGHTED === $scope);
  }

  /**
   * bundleQuestions
   *
   * @param Bundle $bundle
   *
   * @return list<FaqQuestion>
   */
  public function bundleQuestions(Bundle $bundle): array
  {
    return $this->repository()->selectPublished((string) $this->httpRequest->getLanguage(), bundle: $bundle);
  }

  /**
   * groups
   * Every question by category, in the order of the categories; those without category at the end.
   *
   * @return list<array{category: FaqCategory|null, questions: non-empty-list<FaqQuestion>}>
   */
  public function groups(): array
  {
    $groups = [];
    foreach ($this->questions() as $question)
    {
      $category = $question->getCategory();
      $groups[$category?->getId() ?? '']['category'] = $category;
      $groups[$category?->getId() ?? '']['questions'][] = $question;
    }
    usort($groups, static fn (array $first, array $second): int => ($first['category']?->getPosition() ?? \PHP_INT_MAX) <=> ($second['category']?->getPosition() ?? \PHP_INT_MAX));

    return $groups;
  }

  /**
   * repository
   *
   * @return FaqQuestionRepository
   */
  private function repository(): FaqQuestionRepository
  {
    $repository = $this->entityManager->getRepository(FaqQuestion::class);
    \assert($repository instanceof FaqQuestionRepository);

    return $repository;
  }
}
