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
use App\EntityManager\RoadmapItemEntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

/**
 * Roadmap Installer.
 *
 * Creates the first items to come from config/website/roadmap.<language>.yaml, then changed in the back office.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class RoadmapInstaller
{
  /**
   * RoadmapInstaller constructor
   *
   * @param RoadmapItemEntityManager $items
   * @param EntityManagerInterface   $entityManager
   * @param string                   $directory
   */
  public function __construct(
    private RoadmapItemEntityManager $items,
    private EntityManagerInterface $entityManager,
    #[Autowire('%kernel.project_dir%/config/website')] private string $directory,
  ) {
  }

  /**
   * clear
   * Deletes the items, when there is a file to create them again.
   *
   * @param string $language
   *
   * @return void
   */
  public function clear(string $language): void
  {
    if (!is_file(\sprintf('%s/roadmap.%s.yaml', $this->directory, $language)))
    {
      return;
    }
    foreach ($this->entityManager->getRepository(RoadmapItem::class)->findAll() as $item)
    {
      $this->entityManager->remove($item);
    }
    $this->entityManager->flush();
  }

  /**
   * install
   *
   * @param string $language
   *
   * @return int number of items created, 0 when there are items already or no file in this language
   */
  public function install(string $language): int
  {
    $file = \sprintf('%s/roadmap.%s.yaml', $this->directory, $language);
    if (!is_file($file) || $this->items->countAll() > 0)
    {
      return 0;
    }
    $position = 0;
    foreach (Yaml::parseFile($file) as $status => $rows)
    {
      foreach ($rows as $row)
      {
        $item = new RoadmapItem();
        $item->setCurrentLanguage($language);
        $item->createNewTranslateByLanguage();
        $item->setTitle($row['title'])->setText($row['text'])->setStatus($status)->setPosition(++$position);
        $bundles = $this->entityManager->getRepository(Bundle::class)->findBy(['keyname' => $row['bundles'] ?? []]);
        array_walk($bundles, static fn (Bundle $bundle): RoadmapItem => $item->addBundle($bundle));
        $this->items->update($item);
      }
    }

    return $position;
  }
}
