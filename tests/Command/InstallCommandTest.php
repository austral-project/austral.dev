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
use Austral\DomainBundle\Bridge\Seo\DomainUrlContextProvider;
use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The installation of the two sites: created once, their homepage on their own domain, their hosts by environment,
 * the suffix of the titles of their pages.
 */
#[CoversClass(InstallCommand::class)]
final class InstallCommandTest extends KernelTestCase
{
  /**
   * {@inheritDoc}
   */
  protected function setUp(): void
  {
    self::bootKernel();
    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
    $schemaTool = new SchemaTool($entityManager);
    $schemaTool->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
  }

  /**
   * testTheSitesAreCreatedOnce
   *
   * @return void
   */
  public function testTheSitesAreCreatedOnce(): void
  {
    $this->install(['--site-host' => 'www.austral.test', '--doc-host' => 'DOC.austral.test']);
    $domains = self::getContainer()->get(DomainEntityManager::class)->getRepository();
    $pages = self::getContainer()->get(PageEntityManager::class)->getRepository();
    self::assertNotNull($domains);
    self::assertNotNull($pages);
    self::assertSame(4, $domains->count([]));
    self::assertSame(2, $pages->count([]));

    foreach (['austral' => ['austral.dev', 'www.austral.test', 'default'], 'documentation' => ['doc.austral.dev', 'doc.austral.test', 'documentation']] as $keyname => [$host, $localHost, $template])
    {
      $site = $domains->findOneBy(['keyname' => $keyname]);
      self::assertSame($host, $site?->getDomain());
      self::assertTrue($site->getIsMaster());
      self::assertSame($localHost, $domains->findOneBy(['keyname' => $keyname.'-local'])?->getDomain());
      self::assertSame($template, $pages->retrieveHomepage([(string) $site->getId()])?->getTemplate());
    }

    // Again: nothing more, a host given again replaces the one of the environment
    $this->install(['--site-host' => 'new.austral.test']);
    self::assertSame(4, $domains->count([]));
    self::assertSame(2, $pages->count([]));
    self::assertSame('new.austral.test', $domains->findOneBy(['keyname' => 'austral-local'])?->getDomain());
    self::assertSame('doc.austral.test', $domains->findOneBy(['keyname' => 'documentation-local'])?->getDomain());
  }

  /**
   * testTheSitesHaveASuffixOfTheirTitles
   * Given to a site that has none, new or not; the one of the back office is kept.
   *
   * @return void
   */
  public function testTheSitesHaveASuffixOfTheirTitles(): void
  {
    $this->install([]);
    self::assertSame(['austral' => '- Austral', 'documentation' => '- Austral Docs'], $this->titleSuffixes());

    // A site older than the suffix, and a suffix changed in the back office
    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $domains = self::getContainer()->get(DomainEntityManager::class)->getRepository();
    $domains?->findOneBy(['keyname' => 'austral'])?->setConfigKeys(['other' => 'kept']);
    $domains?->findOneBy(['keyname' => 'documentation'])?->setConfigKey(DomainUrlContextProvider::CONFIG_KEY_TITLE_SUFFIX, '| My docs');
    $entityManager->flush();
    self::assertSame(['austral' => null, 'documentation' => '| My docs'], $this->titleSuffixes());

    $this->install([]);
    self::assertSame(['austral' => '- Austral', 'documentation' => '| My docs'], $this->titleSuffixes());
    self::assertSame('kept', $domains?->findOneBy(['keyname' => 'austral'])?->getConfigKey('other'));
  }

  /**
   * testAHostIsNotAUrl
   *
   * @return void
   */
  public function testAHostIsNotAUrl(): void
  {
    $this->expectException(InvalidOptionException::class);

    $this->install(['--site-host' => 'https://www.austral.test/']);
  }

  /**
   * titleSuffixes
   * As they are in the database.
   *
   * @return array<string, mixed> by keyname of the site
   */
  private function titleSuffixes(): array
  {
    self::getContainer()->get(EntityManagerInterface::class)->clear();
    $domains = self::getContainer()->get(DomainEntityManager::class)->getRepository();
    $suffixes = [];
    foreach (['austral', 'documentation'] as $keyname)
    {
      $suffixes[$keyname] = ($domains?->findOneBy(['keyname' => $keyname]) ?? self::fail())->getConfigKey(DomainUrlContextProvider::CONFIG_KEY_TITLE_SUFFIX);
    }

    return $suffixes;
  }

  /**
   * install
   *
   * @param array<string, string> $options
   *
   * @return void
   */
  private function install(array $options): void
  {
    $tester = new CommandTester(self::getContainer()->get(InstallCommand::class));
    $tester->execute($options);
    $tester->assertCommandIsSuccessful();
  }
}
