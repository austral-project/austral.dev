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
 * the FAQ is the one of the back office: no question is added. The files have the same questions in the same order: another
 * language is given to those that exist, as long as there are as many of them as in its file.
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
   * @return int number of questions created or translated
   */
  public function install(string $language): int
  {
    $file = \sprintf('%s/questions.%s.yaml', $this->directory, $language);
    if (!is_file($file))
    {
      return 0;
    }
    $groups = Yaml::parseFile($file);
    if ($this->categories->countAll() + $this->questions->countAll() > 0)
    {
      return $this->translate($groups, $language);
    }
    $position = 0;
    foreach ($groups as $index => $group)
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
  /**
   * translate
   *
   * @param list<array{category: string, questions: list<array{question: string, answer: string}>}> $groups
   * @param string                                                                                  $language
   *
   * @return int number of questions translated, 0 when they are not those of the file any more
   */
  private function translate(array $groups, string $language): int
  {
    $categories = $this->entityManager->getRepository(FaqCategory::class)->findBy([], ['position' => 'ASC']);
    $questions = $this->entityManager->getRepository(FaqQuestion::class)->findBy([], ['position' => 'ASC']);
    $rows = array_merge([], ...array_column($groups, 'questions'));
    if (\count($groups) !== \count($categories) || \count($rows) !== \count($questions))
    {
      return 0;
    }
    foreach ($categories as $index => $category)
    {
      if (null === $category->getTranslateByLanguage($language))
      {
        $category->setCurrentLanguage($language);
        $category->createNewTranslateByLanguage();
        $this->categories->update($category->setTitle($groups[$index]['category']));
      }
    }
    $translated = 0;
    foreach ($questions as $index => $question)
    {
      if (null === $question->getTranslateByLanguage($language))
      {
        $question->setCurrentLanguage($language);
        $question->createNewTranslateByLanguage();
        $this->questions->update($question->setQuestion($rows[$index]['question'])->setAnswer($rows[$index]['answer']));
        ++$translated;
      }
    }

    return $translated;
  }
}
