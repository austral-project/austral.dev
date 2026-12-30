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
use App\Entity\RoadmapItem;
use App\Repository\RoadmapItemRepository;
use Austral\HttpBundle\Services\HttpRequest;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Roadmap.
 *
 * What is to come, in the language of the request.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class Roadmap
{
  /**
   * Roadmap constructor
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
   * items
   *
   * @param Bundle|null $bundle only its items
   *
   * @return array<string, list<RoadmapItem>> by status, from the nearest one, without the empty ones
   */
  #[AsTwigFunction('roadmap')]
  public function items(?Bundle $bundle = null): array
  {
    $repository = $this->entityManager->getRepository(RoadmapItem::class);
    \assert($repository instanceof RoadmapItemRepository);
    $items = array_fill_keys(RoadmapItem::STATUSES, []);
    foreach ($repository->selectPublished((string) $this->httpRequest->getLanguage(), $bundle) as $item)
    {
      $items[$item->getStatus()][] = $item;
    }

    return array_filter($items);
  }
}
