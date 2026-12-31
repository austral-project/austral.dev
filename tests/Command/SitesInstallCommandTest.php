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
use App\Design\SiteLanguages;
use App\Documentation\DocumentationLinkResolver;
use App\Documentation\DocumentationSynchronizer;
use App\Documentation\DocumentExcerpt;
use App\Documentation\DocumentSeo;
use App\Entity\Austral\ContentBlockBundle\Component;
use App\Entity\Austral\SeoBundle\UrlParameter;
use App\Entity\Bundle;
use App\Handler\WebsiteHandler;
use App\Website\Guides;
use App\Website\PageLanguages;
use App\Website\SiteInstaller;
use App\Website\Sitemap;
use App\Website\SocialImage;
use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Austral\EntityBundle\Mapping\Mapping;
use Austral\EntityFileBundle\File\Mapping\FieldFileMapping;
use Austral\EntityFileBundle\File\Upload\FileUploader;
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
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Yaml\Yaml;

/**
 * What the two sites share: created once, shown on the pages, then changed in the back office.
 */
#[CoversClass(SitesInstallCommand::class)]
#[CoversClass(SiteInstaller::class)]
#[CoversClass(Sitemap::class)]
#[CoversClass(Guides::class)]
#[CoversClass(DocumentExcerpt::class)]
#[CoversClass(DocumentSeo::class)]
#[CoversClass(SocialImage::class)]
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
    new Filesystem()->dumpFile($this->directory.'/other-bundle/fr/README.md', "# other-bundle\n\n## Use\n\nThe `lists` of the back office.\n\nAnd ".str_repeat('their columns ', 20).".\n");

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
    self::assertSame(['Questions fréquentes', 'Plan du site', 'Mentions légales', 'Confidentialité', "Accessibilité\u{a0}: 100\u{a0}% conforme", 'Documentation', 'Design', 'GitHub', 'EN'], $this->links($footer, 'li'));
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
   * testTheGuides
   * Their pages in the two languages, with links between them, in the footer and on the homepage.
   *
   * @return void
   */
  public function testTheGuides(): void
  {
    foreach (['fr', 'en'] as $language)
    {
      new Filesystem()->dumpFile($this->directory.'/mcp-bundle/'.$language.'/README.md', "# mcp-bundle\n\nThe server.\n");
    }
    $this->install();

    foreach (['fr' => ['administration-symfony', 'austral-easyadmin-ou-sonata', 'cms-symfony', 'serveur-mcp-pour-symfony'], 'en' => ['symfony-admin-panel', 'austral-easyadmin-or-sonata', 'symfony-cms', 'mcp-server-for-symfony']] as $language => $names)
    {
      $paths = array_map(static fn (string $name): string => "/{$language}/{$name}", $names);
      $homepage = $this->client->request('GET', 'http://www.austral.test/'.$language);
      self::assertSame($paths, $homepage->filter('.guides a')->extract(['href']));
      foreach ($paths as $path)
      {
        $page = $this->client->request('GET', 'http://www.austral.test'.$path);
        self::assertResponseIsSuccessful($path);
        self::assertCount(1, $page->filter('h1'), $path);
        self::assertStringContainsString('Symfony', $page->filter('head title')->text());
        self::assertSame(array_values(array_diff($paths, [$path])), $page->filter('.guides a')->extract(['href']), $path);
        self::assertSame($paths, array_values(array_intersect($page->filter('.site-footer a')->extract(['href']), $paths)));
        self::assertGreaterThanOrEqual(4, $page->filter('.faq-questions h3')->count());
      }
    }

    // A comparison: as many cells as columns, each one with the name of its column
    $table = $page->filter('.comparison table');
    self::assertSame(['austral/mcp-bundle', 'symfony/mcp-bundle'], $table->filter('thead th')->each(static fn (Crawler $cell): string => $cell->text()));
    self::assertSame(['austral/mcp-bundle', 'symfony/mcp-bundle'], $table->filter('tbody tr')->first()->filter('td')->extract(['data-column']));
    // The documentation exists now: the key of a bundle is a link to its page
    new CommandTester(self::getContainer()->get(SitesInstallCommand::class))
      ->setInputs(['yes'])
      ->execute(['--reset' => true]);
    $page = $this->client->request('GET', 'http://www.austral.test/en/mcp-server-for-symfony');
    self::assertStringEndsWith('/en/4-0/mcp-bundle', (string) $page->filter('.hero .buttons a')->first()->attr('href'));

    // Not published: nowhere
    $url = $this->entityManager()->getRepository(UrlParameter::class)->findOneBy(['path' => 'cms-symfony']) ?? self::fail();
    $url->setIsIndex(false)->setInSitemap(false);
    $this->entityManager()->flush();
    self::assertNotContains('/fr/cms-symfony', $this->client->request('GET', 'http://www.austral.test/fr/administration-symfony')->filter('a')->extract(['href']));
  }

  /**
   * testTheLegalPages
   * In the two languages, with a link on the two sites.
   *
   * @return void
   */
  public function testTheLegalPages(): void
  {
    $this->install();

    foreach (['fr' => ['mentions-legales', 'confidentialite', 'accessibilite'], 'en' => ['legal-notice', 'privacy', 'accessibility']] as $language => $names)
    {
      foreach ($names as $name)
      {
        $page = $this->client->request('GET', "http://www.austral.test/{$language}/{$name}");
        self::assertResponseIsSuccessful($name);
        self::assertCount(1, $page->filter('h1'), $name);
        self::assertContains('mailto:support@austral.dev', $page->filter('main a')->extract(['href']), $name);
        self::assertCount(1, $page->filter('.site-footer a[aria-current="page"]'), $name);
      }
      $links = $this->client->request('GET', 'http://doc.austral.test/'.$language)->filter('main footer a')->extract(['href']);
      self::assertSame(array_map(static fn (string $name): string => "https://www.austral.test/{$language}/{$name}", $names), $links);
    }
  }

  /**
   * testTheAccessibilityRates
   * The one of a site, in its footer, is also in the page about them.
   *
   * @return void
   */
  public function testTheAccessibilityRates(): void
  {
    $this->install();

    foreach (['fr' => 'accessibilite', 'en' => 'accessibility'] as $language => $name)
    {
      $rates = $this->client->request('GET', "http://www.austral.test/{$language}/{$name}")->filter('main strong')->each(static fn (Crawler $rate): string => $rate->text());
      foreach (['www.austral.test', 'doc.austral.test'] as $index => $host)
      {
        $link = $this->client->request('GET', "http://{$host}/{$language}")->filter("footer a[href$=\"/{$language}/{$name}\"]")->text();
        self::assertSame(1, preg_match('/\d+/', $link, $matches), $host);
        self::assertSame($matches[0], (string) (int) ($rates[$index] ?? ''), $host);
      }
    }
  }

  /**
   * testTheSectionsAreCreatedAgain
   * Only when it is asked and confirmed.
   *
   * @return void
   */
  public function testTheSectionsAreCreatedAgain(): void
  {
    $this->install();
    $count = fn (): int => $this->client->request('GET', 'http://www.austral.test/fr/cms-symfony')->filter('main section')->count();
    $sections = $count();
    $section = $this->entityManager()->getRepository(Component::class)->findOneBy(['anchor' => 'sulu']) ?? self::fail();
    $this->entityManager()->remove($section);
    $this->entityManager()->flush();
    $command = new CommandTester(self::getContainer()->get(SitesInstallCommand::class));
    $command->execute([]);
    self::assertSame($sections - 1, $count());

    self::assertSame(Command::FAILURE, $command->setInputs(['no'])->execute(['--reset' => true]));
    self::assertSame($sections - 1, $count());
    self::assertSame(Command::SUCCESS, $command->setInputs(['yes'])->execute(['--reset' => true]));
    self::assertStringContainsString('sections of the page guide-cms (fr, en)', $command->getDisplay());
    self::assertStringContainsString('links of the navigation footer of austral (fr, en)', $command->getDisplay());
    self::assertSame($sections, $count());
  }

  /**
   * testTheTitlesForTheSearchEngines
   * What is changed in the back office stays, unless it is asked to replace it.
   *
   * @return void
   */
  public function testTheTitlesForTheSearchEngines(): void
  {
    $this->install();

    self::assertSame('Austral : administration et CMS open source pour Symfony', $this->client->request('GET', 'http://www.austral.test/fr')->filter('head title')->text());
    self::assertStringEndsWith(' - Austral', $this->client->request('GET', 'http://www.austral.test/fr/questions-frequentes')->filter('head title')->text());
    self::assertStringEndsWith('Symfony - Austral Docs', $this->client->request('GET', 'http://doc.austral.test/fr/4-0')->filter('head title')->text());

    $url = $this->entityManager()->getRepository(UrlParameter::class)->findOneBy(['path' => 'questions-frequentes']) ?? self::fail();
    $url->setSeoTitle('My questions');
    $url->setSeoDescription('My answers.');
    $this->entityManager()->flush();
    $command = new CommandTester(self::getContainer()->get(SitesInstallCommand::class));
    $command->execute([]);
    $page = $this->client->request('GET', 'http://www.austral.test/fr/questions-frequentes');
    self::assertSame('My questions - Austral', $page->filter('head title')->text());
    self::assertSame('My answers.', $this->description($page));

    $command->execute(['--seo' => true]);
    self::assertStringContainsString('title, description of the page austral-faq (fr)', $command->getDisplay());
    $page = $this->client->request('GET', 'http://www.austral.test/fr/questions-frequentes');
    self::assertStringContainsString('Symfony', $page->filter('head title')->text());
    self::assertStringStartsWith('Les réponses', $this->description($page));
    $command->execute(['--seo' => true]);
    self::assertStringContainsString('Nothing was changed.', $command->getDisplay());
  }

  /**
   * testTheSocialImage
   * The one of the site in the language of the page, unless the page has its own.
   *
   * @return void
   */
  public function testTheSocialImage(): void
  {
    new Filesystem()->dumpFile($this->directory.'/list-bundle/en/README.md', "# list-bundle\n\nThe lists.\n");
    $this->install();

    foreach ([
      'http://www.austral.test/fr' => ['austral-fr', 'Austral'],
      'http://www.austral.test/en' => ['austral-en', 'Austral'],
      'http://doc.austral.test/fr' => ['documentation-fr', 'Austral Docs'],
      'http://doc.austral.test/en/4-0/list-bundle' => ['documentation-en', 'Austral Docs'],
    ] as $url => [$name, $site])
    {
      $page = $this->client->request('GET', $url);
      $image = (string) $page->filter('meta[property="og:image"]')->attr('content');
      self::assertStringStartsWith(\sprintf('http://%s/images/social/%s.png?v=', parse_url($url, \PHP_URL_HOST), $name), $image);
      self::assertSame($image, $page->filter('meta[name="twitter:image"]')->attr('content'));
      self::assertSame('summary_large_image', $page->filter('meta[name="twitter:card"]')->attr('content'));
      self::assertSame($site, $page->filter('meta[property="og:site_name"]')->attr('content'));
      $size = getimagesize(self::getContainer()->getParameter('kernel.project_dir').'/public'.parse_url($image, \PHP_URL_PATH)) ?: self::fail();
      self::assertSame([$size[0], $size[1]], [(int) $page->filter('meta[property="og:image:width"]')->attr('content'), (int) $page->filter('meta[property="og:image:height"]')->attr('content')]);
    }

    $url = $this->entityManager()->getRepository(UrlParameter::class)->findOneBy(['path' => 'questions-frequentes']) ?? self::fail();
    $file = $this->directory.'/my-image.png';
    new Filesystem()->copy(self::getContainer()->getParameter('kernel.project_dir').'/public/images/social/austral-fr.png', $file);
    $mapping = self::getContainer()->get(Mapping::class)->getFieldsMappingByFieldname($url->getClassnameForMapping(), FieldFileMapping::class, 'socialImage');
    self::getContainer()->get(FileUploader::class)->uploadFile($mapping, $url, new UploadedFile($file, 'my-image.png', test: true));
    $this->entityManager()->flush();
    $page = $this->client->request('GET', 'http://www.austral.test/fr/questions-frequentes');
    self::assertStringNotContainsString('images/social', (string) $page->filter('meta[property="og:image"]')->attr('content'));
    self::assertCount(0, $page->filter('meta[property="og:image:width"]'));
    // Its file is deleted with it
    $this->entityManager()->remove($this->entityManager()->find(UrlParameter::class, $url->getId()) ?? self::fail());
    $this->entityManager()->flush();
  }

  /**
   * testTheTextsOfTheDocuments
   * Every page has its title and its description in each language, all different, at the length that the search engines show.
   *
   * @return void
   */
  public function testTheTextsOfTheDocuments(): void
  {
    $files = [];
    foreach (['fr', 'en'] as $language)
    {
      $texts = Yaml::parseFile(self::getContainer()->getParameter('kernel.project_dir').'/config/documentation/seo.'.$language.'.yaml');
      foreach ($texts as $key => $values)
      {
        self::assertLessThanOrEqual(52, mb_strlen($values['title']), $language.' '.$key);
        self::assertGreaterThanOrEqual(80, mb_strlen($values['description']), $language.' '.$key);
        self::assertLessThanOrEqual(DocumentExcerpt::LENGTH, mb_strlen($values['description']), $language.' '.$key);
      }
      self::assertSame(array_column($texts, 'title'), array_values(array_unique(array_column($texts, 'title'))));
      self::assertSame(array_column($texts, 'description'), array_values(array_unique(array_column($texts, 'description'))));
      $files[] = array_keys($texts);
    }
    self::assertSame($files[0], $files[1]);
  }

  /**
   * testTheDescriptionOfADocument
   * The one of the project, or its summary, then the start of its text.
   *
   * @return void
   */
  public function testTheDescriptionOfADocument(): void
  {
    $this->install();

    self::assertStringStartsWith("Afficher une liste Symfony à partir d'une requête Doctrine", $this->description($this->client->request('GET', 'http://doc.austral.test/fr/4-0/list-bundle')));

    $description = $this->description($this->client->request('GET', 'http://doc.austral.test/fr/4-0/other-bundle'));
    self::assertStringStartsWith('The lists of the back office. And their columns', $description);
    self::assertStringEndsWith('…', $description);
    self::assertLessThanOrEqual(DocumentExcerpt::LENGTH, mb_strlen($description));

    $bundle = $this->entityManager()->getRepository(Bundle::class)->findOneBy(['keyname' => 'other-bundle']) ?? self::fail();
    $bundle->setCurrentLanguage('fr');
    $bundle->setSummary('Every list.');
    $this->entityManager()->flush();
    self::assertStringStartsWith('Every list. The lists of the back office.', $this->description($this->client->request('GET', 'http://doc.austral.test/fr/4-0/other-bundle')));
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
