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

namespace App\Tests\Controller;

use App\Command\InstallCommand;
use App\Controller\RootController;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The language of the visitors: French when their browser prefers it, English otherwise, also for the search engines.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[CoversClass(RootController::class)]
final class RootControllerTest extends WebTestCase
{
  private KernelBrowser $client;

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void
  {
    // The database is in memory: one kernel for the whole test
    $this->client = self::createClient();
    $this->client->disableReboot();
    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
    new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    new CommandTester(self::getContainer()->get(InstallCommand::class))->execute(['--site-host' => 'www.austral.test', '--doc-host' => 'doc.austral.test']);
    $entityManager->clear();
  }

  /**
   * languageProvider
   *
   * @return iterable<string, array{string|null, string}> header Accept-Language, language of the homepage
   */
  public static function languageProvider(): iterable
  {
    yield 'French' => ['fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7', 'fr'];
    yield 'French of Canada' => ['fr-CA', 'fr'];
    yield 'English' => ['en-US,en;q=0.9', 'en'];
    yield 'English before French' => ['en-GB,en;q=0.9,fr;q=0.8', 'en'];
    yield 'German' => ['de-DE,de;q=0.9', 'en'];
    yield 'robot, without language' => [null, 'en'];
  }

  /**
   * testTheRootGoesToTheLanguageOfTheBrowser
   *
   * @param string|null $accepted
   * @param string      $language
   *
   * @return void
   */
  #[DataProvider('languageProvider')]
  public function testTheRootGoesToTheLanguageOfTheBrowser(?string $accepted, string $language): void
  {
    // Without this parameter, the browser of the tests asks for English
    $this->client->setServerParameter('HTTP_ACCEPT_LANGUAGE', (string) $accepted);
    foreach (['www.austral.test', 'doc.austral.test'] as $host)
    {
      $this->client->request('GET', "http://{$host}/?utm_source=news");

      self::assertResponseRedirects("/{$language}?utm_source=news", 302);
      self::assertResponseHeaderSame('Vary', 'Accept-Language');
      self::assertTrue($this->client->getResponse()->headers->hasCacheControlDirective('private'));
    }
  }

  /**
   * testTheSearchEnginesGetEnglishByDefault
   *
   * @return void
   */
  public function testTheSearchEnginesGetEnglishByDefault(): void
  {
    foreach (['/fr', '/en'] as $path)
    {
      $links = $this->client->request('GET', "http://www.austral.test{$path}")->filter('link[rel="alternate"][hreflang]')->extract(['hreflang', 'href']);

      self::assertResponseIsSuccessful();
      self::assertEqualsCanonicalizing([['en', 'http://www.austral.test/en'], ['fr', 'http://www.austral.test/fr'], ['x-default', 'http://www.austral.test/en']], $links);
    }
  }
}
