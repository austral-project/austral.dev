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

namespace App\Tests\Documentation;

use App\Command\DocumentationInstallCommand;
use App\Command\InstallCommand;
use App\Documentation\BlockStore;
use App\Documentation\ComponentInstaller;
use App\Documentation\DocumentationFiles;
use App\Documentation\DocumentationSynchronizer;
use App\Entity\Austral\ContentBlockBundle\EditorComponent;
use App\Entity\Bundle;
use App\Entity\BundleTranslate;
use App\Entity\DocumentationPage;
use App\EntityManager\DocumentationPageEntityManager;
use Austral\SeoBundle\Entity\Interfaces\UrlParameterInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The Markdown files <=> the pages of the documentation.
 */
#[CoversClass(DocumentationSynchronizer::class)]
#[CoversClass(DocumentationFiles::class)]
#[CoversClass(BlockStore::class)]
#[CoversClass(ComponentInstaller::class)]
#[CoversClass(DocumentationInstallCommand::class)]
final class DocumentationSynchronizerTest extends KernelTestCase
{
  private const string README = "# demo-bundle\n\nSee [the rights](rights.md#the-roles) and [start](../../start/README.md).\n";
  private const string RIGHTS = "# Rights\n\n[Sommaire](README.md)\n\n## The roles\n\n```yaml\na: 100%\n```\n\n> Good to know.\n";

  private string $directory;

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void
  {
    $this->directory = sys_get_temp_dir().'/austral-documentation-'.bin2hex(random_bytes(6));
    $_ENV['DOCUMENTATION_DIR'] = $_SERVER['DOCUMENTATION_DIR'] = $this->directory;
    $this->file('demo-bundle/fr/README.md', self::README);
    $this->file('demo-bundle/fr/rights.md', self::RIGHTS);
    $this->file('start/README.md', "# Start\n\nA guide.\n");

    self::bootKernel();
    $entityManager = $this->entityManager();
    $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
    new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    foreach ([InstallCommand::class, DocumentationInstallCommand::class, DocumentationInstallCommand::class] as $command)
    {
      new CommandTester(self::getContainer()->get($command))->execute([]);
    }
  }

  /**
   * {@inheritDoc}
   */
  protected function tearDown(): void
  {
    parent::tearDown();
    unset($_ENV['DOCUMENTATION_DIR'], $_SERVER['DOCUMENTATION_DIR']);
    new Filesystem()->remove($this->directory);
  }

  /**
   * testTheComponentsAreCreatedOnce
   *
   * @return void
   */
  public function testTheComponentsAreCreatedOnce(): void
  {
    self::assertSame(8, $this->entityManager()->getRepository(EditorComponent::class)->count([]));
  }

  /**
   * testTheFilesCreateThePages
   *
   * @return void
   */
  public function testTheFilesCreateThePages(): void
  {
    self::assertSame(['page created', 'page created', 'page created'], $this->synchronize(isDryRun: true));
    self::assertSame(0, $this->entityManager()->getRepository(Bundle::class)->count([]));

    self::assertSame(['page created', 'page created', 'page created'], $this->synchronize());
    $page = $this->page('demo-bundle/rights');
    self::assertSame('Rights', $page->getTitle());
    self::assertSame('demo-bundle', $page->getBundle()?->getKeyname());
    self::assertNull($this->page('start')->getBundle());
    $paths = array_map(static fn (UrlParameterInterface $url): ?string => $url->getPath(), $this->entityManager()->getRepository(UrlParameterInterface::class)->findAll());
    self::assertContains('4-0/demo-bundle/rights', $paths);
    self::assertContains('4-0/start', $paths);

    // Both ways: the pages give the same files
    self::assertSame([], $this->synchronize());
    self::assertSame(self::README, $this->read('demo-bundle/fr/README.md'));
  }

  /**
   * testThePictoOfABundle
   * Given when the files create the bundle, or by the install command to a bundle without picto. The one chosen in the
   * back office stays.
   *
   * @return void
   */
  public function testThePictoOfABundle(): void
  {
    $this->file('seo-bundle/fr/README.md', "# seo-bundle\n\nA bundle.\n");
    $this->synchronize();
    $picto = fn (string $keyname): ?string => $this->entityManager()->getRepository(Bundle::class)->findOneBy(['keyname' => $keyname])?->getPicto();
    self::assertSame('austral-picto/search', $picto('seo-bundle'));
    self::assertNull($picto('demo-bundle'), 'Not in the configuration.');

    foreach (['simple-icons/symfony' => 'simple-icons/symfony', '' => 'austral-picto/search'] as $chosen => $expected)
    {
      $this->entityManager()->getRepository(Bundle::class)->findOneBy(['keyname' => 'seo-bundle'])?->setPicto('' === $chosen ? null : $chosen);
      $this->entityManager()->flush();
      new CommandTester(self::getContainer()->get(DocumentationInstallCommand::class))->execute([]);
      self::assertSame($expected, $picto('seo-bundle'));
    }
  }

  /**
   * testTheSummaryOfABundle
   * Given when the files create the bundle, or by the install command to a bundle without summary. The one written in the
   * back office stays.
   *
   * @return void
   */
  public function testTheSummaryOfABundle(): void
  {
    $this->file('trash-bundle/fr/README.md', "# trash-bundle\n\nA bundle.\n");
    $this->synchronize();
    $translate = fn (): ?BundleTranslate => $this->entityManager()->getRepository(BundleTranslate::class)->findOneBy(['title' => 'trash-bundle']);
    $first = $translate()?->getSummary();
    self::assertStringStartsWith('Une corbeille', (string) $first);

    foreach (['My summary' => 'My summary', '' => $first] as $written => $expected)
    {
      $translate()?->setSummary($written);
      $this->entityManager()->flush();
      new CommandTester(self::getContainer()->get(DocumentationInstallCommand::class))->execute([]);
      self::assertSame($expected, $translate()?->getSummary());
    }
  }

  /**
   * testTheOneThatChangedWins
   *
   * @return void
   */
  public function testTheOneThatChangedWins(): void
  {
    $this->synchronize();
    $this->file('demo-bundle/fr/rights.md', str_replace('# Rights', '# The rights', self::RIGHTS));
    self::assertSame(['page updated'], $this->synchronize());
    self::assertSame('The rights', $this->page('demo-bundle/rights')->getTitle());

    $this->title('Rights of the site');
    self::assertSame(['file updated'], $this->synchronize(output: $this->directory.'-output'));
    self::assertStringStartsWith('# The rights', $this->read('demo-bundle/fr/rights.md'));
    self::assertFileExists($this->directory.'-output/demo-bundle/fr/rights.md');
    new Filesystem()->remove($this->directory.'-output');
    self::assertSame(['file updated'], $this->synchronize());
    self::assertSame(str_replace('# Rights', '# Rights of the site', self::RIGHTS), $this->read('demo-bundle/fr/rights.md'));
    self::assertSame([], $this->synchronize());
  }

  /**
   * testAConflictIsNotDecided
   *
   * @return void
   */
  public function testAConflictIsNotDecided(): void
  {
    $this->synchronize();
    $this->title('Of the site');
    $changed = str_replace('# Rights', '# Of the file', self::RIGHTS);
    $this->file('demo-bundle/fr/rights.md', $changed);
    self::assertSame(['conflict'], $this->synchronize());
    self::assertSame($changed, $this->read('demo-bundle/fr/rights.md'));
    self::assertSame('Of the site', $this->page('demo-bundle/rights')->getTitle());

    self::assertSame(['page updated'], $this->synchronize(prefer: DocumentationSynchronizer::PREFER_FILE));
    self::assertSame('Of the file', $this->page('demo-bundle/rights')->getTitle());
  }

  /**
   * testAStoppedImportGoesOn
   * The pages are created before their content: when the command is stopped in between, there is no conflict.
   *
   * @return void
   */
  public function testAStoppedImportGoesOn(): void
  {
    $components = $this->entityManager()->getRepository(EditorComponent::class)->findAll();
    foreach ($components as $component)
    {
      $component->setKeyname('stopped-'.$component->getKeyname());
    }
    $this->entityManager()->flush();
    self::assertContains('error', $this->synchronize());
    self::assertSame('Rights', $this->page('demo-bundle/rights')->getTitle());

    foreach ($this->entityManager()->getRepository(EditorComponent::class)->findAll() as $component)
    {
      $component->setKeyname(substr((string) $component->getKeyname(), \strlen('stopped-')));
    }
    $this->entityManager()->flush();
    self::assertSame(['page updated', 'page updated', 'page updated'], $this->synchronize());
    self::assertSame([], $this->synchronize());
  }

  /**
   * testNothingIsDeleted
   *
   * @return void
   */
  public function testNothingIsDeleted(): void
  {
    $this->synchronize();
    new Filesystem()->remove($this->directory.'/start/README.md');
    self::assertSame(['file deleted'], $this->synchronize());
    self::assertSame('Start', $this->page('start')->getTitle());

    $this->file('start/README.md', "# Start\n\nA guide.\n");
    self::getContainer()->get(DocumentationPageEntityManager::class)->delete($this->page('start'));
    self::assertContains('page deleted', $this->synchronize());
    self::assertSame("# Start\n\nA guide.\n", $this->read('start/README.md'));
  }

  /**
   * testAWrongFileDoesNotStopTheOthers
   *
   * @return void
   */
  public function testAWrongFileDoesNotStopTheOthers(): void
  {
    $this->synchronize();
    $this->file('demo-bundle/fr/rights.md', "# Rights\n\n[lost](nowhere.md)\n");
    $this->file('demo-bundle/en/new.md', "# New\n");
    $this->file('start/README.md', "# Begin\n");
    self::assertSame(['error', 'error', 'page updated'], $this->synchronize());
    self::assertSame('Rights', $this->page('demo-bundle/rights')->getTitle());
  }

  /**
   * testAPageOfTheSiteCreatesItsFile
   *
   * @return void
   */
  public function testAPageOfTheSiteCreatesItsFile(): void
  {
    $this->synchronize();
    $pages = self::getContainer()->get(DocumentationPageEntityManager::class);
    $page = $pages->create();
    self::assertInstanceOf(DocumentationPage::class, $page);
    $page->setKeyname('demo-bundle/new')->setBundle($this->page('demo-bundle/rights')->getBundle());
    $page->setCurrentLanguage('fr');
    $page->createNewTranslateByLanguage();
    $page->setTitle('New');
    $pages->update($page);

    self::assertSame(['file created'], $this->synchronize());
    self::assertSame("# New\n\n[Sommaire](README.md)\n", $this->read('demo-bundle/fr/new.md'));
    self::assertSame([], $this->synchronize());
  }

  /**
   * testThePagesFollowTheSummary
   * A page added in the middle of the summary moves the others; a page without link stays at its place.
   *
   * @return void
   */
  public function testThePagesFollowTheSummary(): void
  {
    $this->file('demo-bundle/fr/other.md', "# Other\n\n[Sommaire](README.md)\n\nWithout link.\n");
    $this->synchronize();
    $this->page('demo-bundle/other')->setPosition(12);
    $this->entityManager()->flush();

    $this->file('demo-bundle/fr/users.md', "# Users\n\n[Sommaire](README.md)\n\nText.\n");
    $this->file('demo-bundle/fr/README.md', self::README."\n| Page | Text |\n|---|---|\n| [Users](users.md) | First |\n| [Rights](rights.md) | Second |\n");
    self::assertContains('page moved', $this->synchronize(isDryRun: true));
    self::assertSame(1, $this->page('demo-bundle/rights')->getPosition());

    self::assertSame(['page created', 'page updated', 'page moved'], $this->synchronize());
    self::assertSame([1, 2, 12], array_map(fn (string $name): int => $this->page('demo-bundle/'.$name)->getPosition(), ['users', 'rights', 'other']));
    self::assertSame([], $this->synchronize());
  }

  /**
   * synchronize
   *
   * @param bool        $isDryRun
   * @param string|null $prefer
   * @param string|null $output
   *
   * @return list<string> actions
   */
  private function synchronize(bool $isDryRun = false, ?string $prefer = null, ?string $output = null): array
  {
    $this->entityManager()->clear();

    return array_map(static fn (array $line): string => $line['action']->value, self::getContainer()->get(DocumentationSynchronizer::class)->synchronize($isDryRun, $prefer, $output));
  }

  /**
   * page
   *
   * @param string $keyname
   *
   * @return DocumentationPage
   */
  private function page(string $keyname): DocumentationPage
  {
    return $this->entityManager()->getRepository(DocumentationPage::class)->findOneBy(['keyname' => $keyname]) ?? self::fail(\sprintf('No page "%s".', $keyname));
  }

  /**
   * title
   * The title of the page "demo-bundle/rights" changed on the site.
   *
   * @param string $title
   *
   * @return void
   */
  private function title(string $title): void
  {
    $this->page('demo-bundle/rights')->getDocumentTranslate('fr')?->setTitle($title);
    $this->entityManager()->flush();
  }

  /**
   * file
   *
   * @param string $path
   * @param string $markdown
   *
   * @return void
   */
  private function file(string $path, string $markdown): void
  {
    new Filesystem()->dumpFile($this->directory.'/'.$path, $markdown);
  }

  /**
   * read
   *
   * @param string $path
   *
   * @return string
   */
  private function read(string $path): string
  {
    return new Filesystem()->readFile($this->directory.'/'.$path);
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
