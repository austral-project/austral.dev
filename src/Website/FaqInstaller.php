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
use App\Entity\DocumentationPage;
use App\Entity\FaqCategory;
use App\Entity\FaqQuestion;
use App\EntityManager\FaqCategoryEntityManager;
use App\EntityManager\FaqQuestionEntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

/**
 * Faq Installer.
 *
 * The first questions of the FAQ, from config/website/questions.<language>.yaml. As soon as there is a question or a category,
 * the FAQ is the one of the back office: nothing is added.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
final readonly class FaqInstaller
{
  /**
   * FaqInstaller constructor
   *
   * @param FaqCategoryEntityManager $categories
   * @param FaqQuestionEntityManager $questions
   * @param EntityManagerInterface   $entityManager
   * @param string                   $directory
   */
  public function __construct(
    private FaqCategoryEntityManager $categories,
    private FaqQuestionEntityManager $questions,
    private EntityManagerInterface $entityManager,
    #[Autowire('%kernel.project_dir%/config/website')] private string $directory,
  ) {
  }

  /**
   * clear
   * Deletes the categories and the questions, when there is a file to create them again.
   *
   * @param string $language
   *
   * @return void
   */
  public function clear(string $language): void
  {
    if (!is_file(\sprintf('%s/questions.%s.yaml', $this->directory, $language)))
    {
      return;
    }
    foreach ($this->entityManager->getRepository(FaqQuestion::class)->findAll() as $question)
    {
      $this->entityManager->remove($question);
    }
    foreach ($this->entityManager->getRepository(FaqCategory::class)->findAll() as $category)
    {
      $this->entityManager->remove($category);
    }
    $this->entityManager->flush();
  }

  /**
   * install
   *
   * @param string $language
   *
   * @return int number of questions created
   */
  public function install(string $language): int
  {
    $file = \sprintf('%s/questions.%s.yaml', $this->directory, $language);
    if (!is_file($file) || $this->categories->countAll() + $this->questions->countAll() > 0)
    {
      return 0;
    }
    $position = 0;
    foreach (Yaml::parseFile($file) as $index => $group)
    {
      $category = new FaqCategory();
      $category->setCurrentLanguage($language);
      $category->createNewTranslateByLanguage();
      $category->setTitle($group['category'])->setPosition($index + 1);
      $this->categories->update($category);
      foreach ($group['questions'] as $row)
      {
        $question = new FaqQuestion();
        $question->setCurrentLanguage($language);
        $question->createNewTranslateByLanguage();
        $question->setQuestion($row['question'])
          ->setAnswer($row['answer'])
          ->setCategory($category)
          ->setIsHighlighted($row['highlighted'] ?? false)
          ->setPosition(++$position);
        $bundles = $this->entityManager->getRepository(Bundle::class)->findBy(['keyname' => $row['bundles'] ?? []]);
        array_walk($bundles, static fn (Bundle $bundle): FaqQuestion => $question->addBundle($bundle));
        $pages = $this->entityManager->getRepository(DocumentationPage::class)->findBy(['keyname' => $row['pages'] ?? []]);
        array_walk($pages, static fn (DocumentationPage $page): FaqQuestion => $question->addPage($page));
        $this->questions->update($question);
      }
    }

    return $position;
  }
}
