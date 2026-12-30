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

use App\Command\DocumentationInstallCommand;
use App\Command\InstallCommand;
use App\Command\SitesInstallCommand;
use App\Command\WebsiteInstallCommand;
use App\Documentation\DocumentationLinkResolver;
use App\Documentation\DocumentationSynchronizer;
use App\Documentation\DocumentExcerpt;
use App\Entity\Austral\ContentBlockBundle\Component;
use App\Entity\Austral\SeoBundle\UrlParameter;
use App\Design\SiteLanguages;
use App\Entity\Bundle;
use App\Handler\WebsiteHandler;
use App\Website\PageLanguages;
use App\Website\SiteInstaller;
use App\Website\Sitemap;
use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Austral\WebsiteBundle\EntityManager\ConfigEntityManager;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Austral\WebsiteBundle\EntityManager\SocialNetworkEntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;

/**
 * What the two sites share: created once, shown on the pages, then changed in the back office.
 */
#[CoversClass(SitesInstallCommand::class)]
#[CoversClass(SiteInstaller::class)]
#[CoversClass(Sitemap::class)]
#[CoversClass(DocumentExcerpt::class)]
#[CoversClass(DocumentationLinkResolver::class)]
#[CoversClass(WebsiteHandler::class)]
#[CoversClass(PageLanguages::class)]
#[CoversClass(SiteLanguages::class)]
final class SitesInstallCommandTest extends WebTestCase
{
  private KernelBrowser $client;

  private string $directory;

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void
  {
    $this->directory = sys_get_temp_dir().'/austral-sites-'.bin2hex(random_bytes(6));
    $_ENV['DOCUMENTATION_DIR'] = $_SERVER['DOCUMENTATION_DIR'] = $this->directory;
    new Filesystem()->dumpFile($this->directory.'/list-bundle/fr/README.md', "# list-bundle\n\n## Use\n\nThe `lists` of the back office.\n\nAnd ".str_repeat('their columns ', 20).".\n");

    // The database is in memory: one kernel for the whole test
    $this->client = self::createClient();
    $this->client->disableReboot();
    $entityManager = $this->entityManager();
    $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
    new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
  }

  /**
   * {@inheritDoc}
   */
  protected function tearDown(): void
  {
    // The files uploaded are deleted with their objects
    $entityManager = $this->entityManager();
    $domains = self::getContainer()->get(DomainEntityManager::class)->getRepository()?->findAll() ?? [];
    foreach ([...$entityManager->getRepository(Component::class)->findAll(), ...$domains] as $object)
    {
      $entityManager->remove($object);
    }
    $entityManager->flush();
    parent::tearDown();
    unset($_ENV['DOCUMENTATION_DIR'], $_SERVER['DOCUMENTATION_DIR']);
    new Filesystem()->remove($this->directory);
  }

  /**
   * testTheSitesAreNeeded
   *
   * @return void
   */
  public function testTheSitesAreNeeded(): void
  {
    self::assertSame(Command::FAILURE, new CommandTester(self::getContainer()->get(SitesInstallCommand::class))->execute([]));
  }

  /**
   * testThePages
   *
   * @return void
   */
  public function testThePages(): void
  {
    $this->install();

    $page = $this->client->request('GET', 'http://www.austral.test/fr');
    self::assertSame(['Documentation', 'Design', 'GitHub', 'EN'], $this->links($page, '.site-menu-sites'));
    self::assertSame('https://doc.austral.test/fr', $page->filter('.site-menu-sites a')->first()->attr('href'));
    self::assertStringContainsString('sous licence MIT', $page->filter('.site-footer .text-area')->text());
    self::assertStringStartsWith('Austral ajoute', $this->description($page));

    $page = $this->client->request('GET', 'http://doc.austral.test/fr');
    self::assertSame(['Austral', 'Design', 'GitHub', 'EN'], $this->links($page, '.header .links'));
    self::assertSame('https://www.austral.test/fr', $page->filter('.header .links a')->first()->attr('href'));
    self::assertStringContainsString("Documentation d'Austral", $page->filter('h1')->text());
    self::assertStringStartsWith("La documentation d'Austral", $this->description($page));
  }

  /**
   * testTheOtherLanguage
   * The same pages in English, and the links from one to the other.
   *
   * @return void
   */
  public function testTheOtherLanguage(): void
  {
    new Filesystem()->dumpFile($this->directory.'/list-bundle/en/README.md', "# list-bundle\n\nThe lists.\n");
    new Filesystem()->dumpFile($this->directory.'/list-bundle/fr/colonnes.md', "# Colonnes\n\nLes colonnes.\n");
    new Filesystem()->dumpFile($this->directory.'/list-bundle/en/colonnes.md', "# Columns of a list\n\nThe columns.\n");
    $this->install();

    $page = $this->client->request('GET', 'http://www.austral.test/en');
    self::assertSame('en', $page->filter('html')->attr('lang'));
    self::assertSame(['Documentation', 'Design', 'GitHub', 'FR'], $this->links($page, '.site-menu-sites'));
    self::assertStringEndsWith('www.austral.test/fr', (string) $page->filter('.site-menu-sites a[hreflang="fr"]')->attr('href'));
    self::assertStringContainsString('under the MIT license', $page->filter('.site-footer .text-area')->text());
    self::assertStringStartsWith('Austral adds', $this->description($page));

    $this->client->request('GET', 'http://www.austral.test/en/frequent-questions');
    self::assertResponseIsSuccessful();
    $this->client->request('GET', 'http://www.austral.test/en/sitemap');
    self::assertResponseIsSuccessful();
    self::assertStringContainsString('Austral documentation', $this->client->request('GET', 'http://doc.austral.test/en')->filter('h1')->text());

    // The keys of the pages are in French, not their addresses
    self::assertStringContainsString('Colonnes', $this->client->request('GET', 'http://doc.austral.test/fr/4-0/list-bundle/colonnes')->filter('h1')->text());
    $page = $this->client->request('GET', 'http://doc.austral.test/en/4-0/list-bundle/columns-of-a-list');
    self::assertResponseIsSuccessful();
    self::assertStringEndsWith('/fr/4-0/list-bundle/colonnes', (string) $page->filter('.header .links a[hreflang="fr"]')->attr('href'));

    $page = $this->client->request('GET', 'http://www.austral.test/en/unknown');
    self::assertResponseStatusCodeSame(404);
    self::assertStringContainsString('This page does not exist', $page->filter('h1')->text());
    self::assertStringContainsString('noindex', (string) $this->client->getResponse()->headers->get('X-Robots-Tag'));
  }

  /**
   * testTheSitemap
   * In the footer of every page: the pages of the site, without the error page, and the sections of the homepage.
   *
   * @return void
   */
  public function testTheSitemap(): void
  {
    $this->install();

    $footer = $this->client->request('GET', 'http://www.austral.test/fr')->filter('.site-footer ul')->last();
    self::assertSame(['Questions fréquentes', 'Plan du site', 'Documentation', 'Design', 'GitHub', 'EN'], $this->links($footer, 'li'));
    $path = (string) $footer->filter('a')->eq(1)->attr('href');

    $page = $this->client->request('GET', 'http://www.austral.test'.$path);
    self::assertResponseIsSuccessful();
    self::assertSame('Plan du site', $page->filter('h1')->text());
    self::assertStringStartsWith('Toutes les pages', $this->description($page));
    $links = $page->filter('main a')->extract(['href']);
    self::assertSame('/fr', $links[0]);
    self::assertContains('/fr#administration', $links);
    self::assertContains('/fr/questions-frequentes', $links);
    self::assertContains($path, $links);
    self::assertContains('https://doc.austral.test/fr', $links);
    self::assertNotContains('Page introuvable', $this->links($page, 'main'));
    self::assertSame('page', $page->filter('.site-footer a[href="'.$path.'"]')->attr('aria-current'));

    // Out of the sitemap in the back office: out of the page
    $faq = $this->entityManager()->getRepository(UrlParameter::class)->findOneBy(['path' => 'questions-frequentes']) ?? self::fail();
    $faq->setInSitemap(false);
    $this->entityManager()->flush();
    self::assertNotContains('/fr/questions-frequentes', $this->client->request('GET', 'http://www.austral.test'.$path)->filter('main a')->extract(['href']));
  }

  /**
   * testTheDescriptionOfADocument
   * Its summary, then the start of its text.
   *
   * @return void
   */
  public function testTheDescriptionOfADocument(): void
  {
    $this->install();

    $description = $this->description($this->client->request('GET', 'http://doc.austral.test/fr/4-0/list-bundle'));
    self::assertStringStartsWith('Les listes : colonnes, boutons et pagination. The lists of the back office. And their columns', $description);
    self::assertStringEndsWith('…', $description);
    self::assertLessThanOrEqual(DocumentExcerpt::LENGTH, mb_strlen($description));

    $bundle = $this->entityManager()->getRepository(Bundle::class)->findOneBy(['keyname' => 'list-bundle']) ?? self::fail();
    $bundle->setCurrentLanguage('fr');
    $bundle->setSummary('Every list.');
    $this->entityManager()->flush();
    self::assertStringStartsWith('Every list. The lists of the back office.', $this->description($this->client->request('GET', 'http://doc.austral.test/fr/4-0/list-bundle')));
  }

  /**
   * testTheErrorPages
   *
   * @return void
   */
  public function testTheErrorPages(): void
  {
    $this->install();

    foreach (['www.austral.test', 'doc.austral.test'] as $host)
    {
      $page = $this->client->request('GET', "http://{$host}/fr/unknown");
      self::assertResponseStatusCodeSame(404);
      self::assertStringContainsString("Cette page n'existe pas", $page->filter('h1')->text(), $host);
      self::assertCount(1, $page->filter('h1'));
      self::assertCount(2, $page->filter('.error-page .buttons a'));
      self::assertStringContainsString('noindex', (string) $this->client->getResponse()->headers->get('X-Robots-Tag'));
    }
  }

  /**
   * testWhatExistsIsNotChanged
   *
   * @return void
   */
  public function testWhatExistsIsNotChanged(): void
  {
    $this->install();
    $variable = self::getContainer()->get(ConfigEntityManager::class)->getRepository()?->findOneBy(['keyname' => 'footer']) ?? self::fail();
    $variable->setCurrentLanguage('fr');
    $variable->setContentText('Another footer');
    $this->entityManager()->flush();

    $tester = new CommandTester(self::getContainer()->get(SitesInstallCommand::class));
    self::assertSame(Command::SUCCESS, $tester->execute([]));
    self::assertStringContainsString('Nothing was changed.', $tester->getDisplay());
    self::assertSame(1, self::getContainer()->get(SocialNetworkEntityManager::class)->getRepository()?->count([]));
    self::assertSame(2, self::getContainer()->get(PageEntityManager::class)->getRepository()?->count(['keyname' => 'error-404']));
    self::assertStringContainsString('Another footer', $this->client->request('GET', 'http://www.austral.test/fr')->filter('.site-footer')->text());
  }

  /**
   * install
   *
   * @return void
   */
  private function install(): void
  {
    foreach ([InstallCommand::class => ['--site-host' => 'www.austral.test', '--doc-host' => 'doc.austral.test'], DocumentationInstallCommand::class => [], WebsiteInstallCommand::class => [], SitesInstallCommand::class => []] as $command => $options)
    {
      self::assertSame(Command::SUCCESS, new CommandTester(self::getContainer()->get($command))->execute($options));
    }
    self::getContainer()->get(DocumentationSynchronizer::class)->synchronize();
    $this->entityManager()->clear();
  }

  /**
   * links
   *
   * @param Crawler $page
   * @param string  $selector
   *
   * @return list<string>
   */
  private function links(Crawler $page, string $selector): array
  {
    return $page->filter($selector.' .entitled')->each(static fn (Crawler $link): string => $link->text());
  }

  /**
   * description
   *
   * @param Crawler $page
   *
   * @return string
   */
  private function description(Crawler $page): string
  {
    return (string) $page->filter('meta[name="description"]')->attr('content');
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
