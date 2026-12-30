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
 * Creates the first items to come from config/website/roadmap.<language>.yaml, then changed in the back office. The
 * files have the same items in the same order: another language is given to those that exist, as long as there are as many of
 * them as in its file.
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
   * @return int number of items created or translated, 0 without file in this language
   */
  public function install(string $language): int
  {
    $file = \sprintf('%s/roadmap.%s.yaml', $this->directory, $language);
    if (!is_file($file))
    {
      return 0;
    }
    $groups = Yaml::parseFile($file);
    if ($this->items->countAll() > 0)
    {
      return $this->translate(array_merge([], ...array_values($groups)), $language);
    }
    $position = 0;
    foreach ($groups as $status => $rows)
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
  /**
   * translate
   *
   * @param list<array{title: string, text: string}> $rows
   * @param string                                   $language
   *
   * @return int number of items translated, 0 when they are not those of the file any more
   */
  private function translate(array $rows, string $language): int
  {
    $items = $this->entityManager->getRepository(RoadmapItem::class)->findBy([], ['position' => 'ASC']);
    if (\count($rows) !== \count($items))
    {
      return 0;
    }
    $translated = 0;
    foreach ($items as $index => $item)
    {
      if (null === $item->getTranslateByLanguage($language))
      {
        $item->setCurrentLanguage($language);
        $item->createNewTranslateByLanguage();
        $this->items->update($item->setTitle($rows[$index]['title'])->setText($rows[$index]['text']));
        ++$translated;
      }
    }

    return $translated;
  }
}
