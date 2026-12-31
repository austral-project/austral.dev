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

namespace App\Tests\Command;

use App\Command\InstallCommand;
use App\Command\WebsiteInstallCommand;
use App\Entity\Austral\ContentBlockBundle\Component;
use App\Entity\Austral\ContentBlockBundle\ComponentValue;
use App\Entity\Austral\ContentBlockBundle\EditorComponent;
use App\Entity\Austral\ContentBlockBundle\EditorComponentType;
use App\Entity\FaqQuestion;
use App\Entity\RoadmapItem;
use App\Website\ComponentInstaller;
use App\Website\ContentInstaller;
use App\Website\FaqInstaller;
use App\Website\RoadmapInstaller;
use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Yaml\Yaml;

/**
 * The installation of the page of austral.dev: created once, then left to the back office.
 */
#[CoversClass(WebsiteInstallCommand::class)]
#[CoversClass(ComponentInstaller::class)]
#[CoversClass(ContentInstaller::class)]
#[CoversClass(FaqInstaller::class)]
#[CoversClass(RoadmapInstaller::class)]
final class WebsiteInstallCommandTest extends KernelTestCase
{
  /**
   * {@inheritDoc}
   */
  protected function setUp(): void
  {
    self::bootKernel();
    $entityManager = $this->entityManager();
    $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
    new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
  }

  /**
   * {@inheritDoc}
   */
  protected function tearDown(): void
  {
    // The captures uploaded are deleted with their blocks
    foreach ($this->entityManager()->getRepository(Component::class)->findAll() as $component)
    {
      $this->entityManager()->remove($component);
    }
    $this->entityManager()->flush();
    parent::tearDown();
  }

  /**
   * testTheSiteIsNeeded
   *
   * @return void
   */
  public function testTheSiteIsNeeded(): void
  {
    self::assertSame(Command::FAILURE, new CommandTester(self::getContainer()->get(WebsiteInstallCommand::class))->execute([]));
  }

  /**
   * testTheContentIsCreatedOnce
   *
   * @return void
   */
  public function testTheContentIsCreatedOnce(): void
  {
    $directory = self::getContainer()->getParameter('kernel.project_dir').'/config/website';
    new CommandTester(self::getContainer()->get(InstallCommand::class))->execute([]);
    $this->install();
    self::assertSame(\count(Yaml::parseFile($directory.'/components.yaml')), $this->entityManager()->getRepository(EditorComponent::class)->count([]));
    $sections = array_sum(array_map(static fn (string $file): int => \count(Yaml::parseFile("{$directory}/{$file}.yaml")), ['homepage.fr', 'homepage.en', 'faq.fr', 'faq.en']));
    $questions = $this->entityManager()->getRepository(FaqQuestion::class);
    self::assertSame(array_sum(array_map(static fn (array $group): int => \count($group['questions']), Yaml::parseFile($directory.'/questions.fr.yaml'))), $questions->count([]));
    self::assertSame($sections, $this->entityManager()->getRepository(Component::class)->count([]));

    // Changed in the back office: kept
    $title = $this->entityManager()->getRepository(ComponentValue::class)->findOneBy(['content' => 'Votre première administration']);
    self::assertNotNull($title);
    $title->setContent('Another title');
    $this->entityManager()->remove($questions->findOneBy(['position' => 1]) ?? self::fail());
    $this->entityManager()->flush();
    $count = $questions->count([]);
    $this->install(['--add-missing' => true]);
    self::assertSame($count, $questions->count([]));
    self::assertSame($sections, $this->entityManager()->getRepository(Component::class)->count([]));
    self::assertSame(1, $this->entityManager()->getRepository(ComponentValue::class)->count(['content' => 'Another title']));

    // Every field of the content exists: nothing is lost, and the captures are uploaded
    self::assertSame(substr_count(file_get_contents($directory.'/homepage.fr.yaml').file_get_contents($directory.'/homepage.en.yaml'), 'file: '), \count(array_filter($this->entityManager()->getRepository(ComponentValue::class)->findAll(), static fn (ComponentValue $value): bool => null !== $value->getImage())));
  }

  /**
   * testTheLanguagesHaveTheSameContent
   * The questions and the items have one record and a translation by language: the files must have them in the same order.
   *
   * @return void
   */
  public function testTheLanguagesHaveTheSameContent(): void
  {
    $directory = self::getContainer()->getParameter('kernel.project_dir').'/config/website';
    $withoutTexts = static function (string $name, array $texts) use ($directory): void {
      [$french, $english] = array_map(static fn (string $language): array => Yaml::parseFile("{$directory}/{$name}.{$language}.yaml"), ['fr', 'en']);
      $structure = static function (array $rows) use (&$structure, $texts): array {
        return array_map(static fn (mixed $row): mixed => \is_array($row) ? $structure($row) : $row, array_diff_key($rows, array_flip($texts)));
      };
      self::assertSame($structure($french), $structure($english), $name);
    };
    $withoutTexts('questions', ['category', 'question', 'answer']);
    $withoutTexts('roadmap', ['title', 'text']);
    $withoutTexts('homepage', ['anchor', 'menu', 'title', 'text', 'label', 'alt', 'file', 'code', 'files']);
    // A reader never sees a capture of the other language
    self::assertSame(0, preg_match('/file: (?!en\/)/', (string) file_get_contents($directory.'/homepage.en.yaml')));
    self::assertStringNotContainsString('file: en/', (string) file_get_contents($directory.'/homepage.fr.yaml'));
  }

  /**
   * testALanguageIsAddedToTheContentThatExists
   *
   * @return void
   */
  public function testALanguageIsAddedToTheContentThatExists(): void
  {
    new CommandTester(self::getContainer()->get(InstallCommand::class))->execute([]);
    self::assertGreaterThan(0, self::getContainer()->get(FaqInstaller::class)->install('fr'));
    self::assertGreaterThan(0, self::getContainer()->get(RoadmapInstaller::class)->install('fr'));
    $questions = $this->entityManager()->getRepository(FaqQuestion::class);
    $items = $this->entityManager()->getRepository(RoadmapItem::class);
    $counts = [$questions->count([]), $items->count([])];
    $this->install();

    self::assertSame($counts, [$questions->count([]), $items->count([])]);
    $question = $questions->findOneBy(['position' => 1]) ?? self::fail();
    self::assertSame("Combien coûte Austral\u{A0}?", $question->setCurrentLanguage('fr')->getQuestion());
    self::assertSame('How much does Austral cost?', $question->setCurrentLanguage('en')->getQuestion());
    self::assertSame('Discover Austral', $question->getCategory()?->setCurrentLanguage('en')->getTitle());
    self::assertSame('Accessibility', $items->findOneBy(['position' => 1])?->setCurrentLanguage('en')->getTitle());
    $faq = self::getContainer()->get(PageEntityManager::class)->getRepository()?->findOneBy(['keyname' => 'austral-faq']);
    self::assertSame(['en', 'fr'], array_keys($faq?->getTranslatesByLanguage() ?? []));
    self::assertSame(0, self::getContainer()->get(FaqInstaller::class)->install('en'));
  }

  /**
   * testTheQuestionsChangedInTheBackOfficeAreNotTranslated
   * Their order is not the one of the file any more.
   *
   * @return void
   */
  public function testTheQuestionsChangedInTheBackOfficeAreNotTranslated(): void
  {
    foreach ([[FaqInstaller::class, FaqQuestion::class], [RoadmapInstaller::class, RoadmapItem::class]] as [$installer, $class])
    {
      self::getContainer()->get($installer)->install('fr');
      $this->entityManager()->remove($this->entityManager()->getRepository($class)->findOneBy(['position' => 2]) ?? self::fail());
      $this->entityManager()->flush();
      self::assertSame(0, self::getContainer()->get($installer)->install('en'));
    }
  }

  /**
   * testTheMissingSectionsAreAdded
   *
   * @return void
   */
  public function testTheMissingSectionsAreAdded(): void
  {
    $file = self::getContainer()->getParameter('kernel.project_dir').'/config/website/homepage.fr.yaml';
    new CommandTester(self::getContainer()->get(InstallCommand::class))->execute([]);
    $this->install();
    $components = $this->entityManager()->getRepository(Component::class);
    $site = self::getContainer()->get(DomainEntityManager::class)->getRepository()?->findOneBy(['keyname' => 'austral']);
    $homepage = self::getContainer()->get(PageEntityManager::class)->getRepository()?->retrieveHomepage([(string) $site?->getId()])?->getTranslateByLanguage('fr');
    $order = static fn (): array => array_map(static fn (Component $component): ?string => $component->getAnchor(), $components->findBy(['objectId' => $homepage?->getId()], ['position' => 'ASC']));
    $expected = array_map(static fn (array $section): ?string => $section['anchor'] ?? null, Yaml::parseFile($file));
    self::assertSame($expected, $order());

    // An older page: two sections and a scene of the tiles did not exist, a title was changed
    foreach (['listes', 'questions'] as $anchor)
    {
      $this->entityManager()->remove($components->findOneBy(['anchor' => $anchor, 'objectId' => $homepage?->getId()]) ?? self::fail());
    }
    $tiles = $this->entityManager()->getRepository(EditorComponent::class)->findOneBy(['keyname' => 'site-tiles']);
    $scene = $this->entityManager()->getRepository(EditorComponentType::class)->findOneBy(['keyname' => 'scene', 'editorComponent' => $tiles]);
    $scene?->setOptions(['choices' => ['code' => 'My name']]);
    $title = $this->entityManager()->getRepository(ComponentValue::class)->findOneBy(['content' => 'Votre première administration']);
    $title?->setContent('Another title');
    $this->entityManager()->flush();

    $this->install();
    self::assertNotSame($expected, $order());
    $this->install(['--add-missing' => true]);
    self::assertSame($expected, $order());
    self::assertSame('My name', $scene?->getOption('choices')['code']);
    self::assertArrayHasKey('robots', $scene->getOption('choices'));
    self::assertSame('Another title', $title?->getContent());

    $this->install(['--add-missing' => true]);
    self::assertSame($expected, $order());
  }

  /**
   * testTheMissingFieldsAreAdded
   * A list added to a component of the project after its installation, with its own fields.
   *
   * @return void
   */
  public function testTheMissingFieldsAreAdded(): void
  {
    $installer = self::getContainer()->get(ComponentInstaller::class);
    $installer->install();
    $components = $this->entityManager()->getRepository(EditorComponent::class);
    $fields = static fn (?EditorComponent $component): array => array_map(static fn (EditorComponentType $field): ?string => $field->getKeyname(), array_filter($component?->getFields()->toArray() ?? [], static fn (EditorComponentType $field): bool => \in_array('points', [$field->getKeyname(), $field->getParent()?->getKeyname()], true)));
    $component = $components->findOneBy(['keyname' => 'site-conversation']) ?? self::fail();
    $expected = array_values($fields($component));
    self::assertCount(3, $expected);
    foreach (array_keys($fields($component)) as $key)
    {
      $this->entityManager()->remove($component->getFields()[$key] ?? self::fail());
    }
    $this->entityManager()->flush();
    $this->entityManager()->clear();

    self::assertSame(['site-conversation.points'], $installer->complete());
    $this->entityManager()->clear();
    self::assertEqualsCanonicalizing($expected, array_values($fields($components->findOneBy(['keyname' => 'site-conversation']))));
    self::assertSame([], $installer->complete());
  }

  /**
   * testTheHomepageIsCreatedAgain
   * Only after a confirmation.
   *
   * @return void
   */
  public function testTheHomepageIsCreatedAgain(): void
  {
    new CommandTester(self::getContainer()->get(InstallCommand::class))->execute([]);
    $this->install();
    $components = $this->entityManager()->getRepository(Component::class);
    $sections = $components->count([]);
    $values = $this->entityManager()->getRepository(ComponentValue::class);
    $values->findOneBy(['content' => 'Votre première administration'])?->setContent('Another title');
    $components->findOneBy(['anchor' => 'usages'])?->setPosition(0);
    $questions = $this->entityManager()->getRepository(FaqQuestion::class);
    $items = $this->entityManager()->getRepository(RoadmapItem::class);
    $counts = [$questions->count([]), $items->count([])];
    foreach ([$questions->findOneBy(['position' => 1]), $items->findOneBy(['position' => 1])] as $removed)
    {
      $this->entityManager()->remove($removed ?? self::fail());
    }
    $this->entityManager()->flush();

    $tester = new CommandTester(self::getContainer()->get(WebsiteInstallCommand::class));
    $tester->setInputs(['no']);
    self::assertSame(Command::FAILURE, $tester->execute(['--reset' => true]));
    self::assertSame(1, $values->count(['content' => 'Another title']));

    $tester->setInputs(['yes']);
    $tester->execute(['--reset' => true]);
    $tester->assertCommandIsSuccessful($tester->getDisplay());
    self::assertSame($sections, $components->count([]));
    self::assertSame(0, $values->count(['content' => 'Another title']));
    self::assertSame(1, $values->count(['content' => 'Votre première administration']));
    self::assertSame('administration', $components->findOneBy(['anchor' => 'administration', 'position' => 1])?->getAnchor());
    self::assertSame($counts, [$questions->count([]), $items->count([])]);
  }

  /**
   * testTheSectionsAreShown
   *
   * @return void
   */
  public function testTheSectionsAreShown(): void
  {
    new CommandTester(self::getContainer()->get(InstallCommand::class))->execute([]);
    $this->install();
    $site = self::getContainer()->get(DomainEntityManager::class)->getRepository()?->findOneBy(['keyname' => 'austral']);
    $homepage = self::getContainer()->get(PageEntityManager::class)->getRepository()?->retrieveHomepage([(string) $site?->getId()]);
    self::assertNotNull($homepage);
    $html = self::getContainer()->get('twig')->createTemplate('{{ austral_content_block(page) }}')->render(['page' => $homepage]);

    foreach (Yaml::parseFile(self::getContainer()->getParameter('kernel.project_dir').'/config/website/homepage.fr.yaml') as $section)
    {
      if ('site-guides' === $section['component'])
      {
        // Without guide (app:sites:install), nothing is shown
        self::assertStringNotContainsString($section['values']['title'], $html);
        continue;
      }
      self::assertStringContainsString(htmlspecialchars($section['values']['title'], \ENT_QUOTES), $html);
      if (isset($section['anchor']))
      {
        self::assertStringContainsString(\sprintf('id="%s"', $section['anchor']), $html);
      }
      if (isset($section['values']['image_dark']))
      {
        self::assertStringContainsString('capture-themes', $html);
      }
      foreach ($section['values']['tiles'] ?? [] as $tile)
      {
        self::assertStringContainsString(\sprintf('scene-%s"', $tile['scene']), $html);
      }
    }
  }

  /**
   * install
   *
   * @param array<string, bool> $options
   *
   * @return void
   */
  private function install(array $options = []): void
  {
    $tester = new CommandTester(self::getContainer()->get(WebsiteInstallCommand::class));
    $tester->execute($options);
    $tester->assertCommandIsSuccessful($tester->getDisplay());
  }

  /**
   * entityManager
   *
   * @return EntityManagerInterface
   */
  private function entityManager(): EntityManagerInterface
  {
    return self::getContainer()->get(EntityManagerInterface::class);
  }
}
