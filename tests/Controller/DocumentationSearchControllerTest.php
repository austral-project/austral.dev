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

use App\Command\DocumentationInstallCommand;
use App\Command\InstallCommand;
use App\Command\SitesInstallCommand;
use App\Controller\DocumentationSearchController;
use App\Documentation\DocumentationNavigation;
use App\Documentation\DocumentationRenderer;
use App\Documentation\DocumentationSynchronizer;
use App\Documentation\Search\DocumentationSearch;
use App\Documentation\Search\SearchIndex;
use App\Entity\Austral\SeoBundle\UrlParameter;
use App\Entity\DocumentationPage;
use App\Handler\WebsiteHandler;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The search of the documentation, its navigation, and the pages of its site: their title, their tables.
 */
#[CoversClass(DocumentationSearchController::class)]
#[CoversClass(DocumentationSearch::class)]
#[CoversClass(SearchIndex::class)]
#[CoversClass(DocumentationNavigation::class)]
#[CoversClass(DocumentationRenderer::class)]
#[CoversClass(WebsiteHandler::class)]
final class DocumentationSearchControllerTest extends WebTestCase
{
  private KernelBrowser $client;

  private string $directory;

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void
  {
    $this->directory = sys_get_temp_dir().'/austral-search-'.bin2hex(random_bytes(6));
    $_ENV['DOCUMENTATION_DIR'] = $_SERVER['DOCUMENTATION_DIR'] = $this->directory;
    foreach ([
      'start/README.md' => "# Start\n\nSee [the end](end.md) first.\n\n| Page |\n|------|\n| [Begin](begin.md) |\n| [End](end.md) |\n",
      'start/begin.md' => "# Begin\n\n[Sommaire](README.md)\n\nFirst.\n",
      'start/end.md' => "# End\n\n[Sommaire](README.md)\n\nLast.\n\n| Name | Use |\n|------|-----|\n| a | b |\n\n```php\nnew End();\n```\n",
      'admin-bundle/fr/README.md' => "# admin-bundle\n\nThe back office.\n",
      'admin-bundle/fr/droits.md' => "# Les droits\n\n[Sommaire](README.md)\n\n## Vérifier\n\nLa **sécurité** d'un <objet>.\n\n## Vérifier\n\n```php\n\$this->isGranted('edit');\n```\n",
    ] as $path => $markdown)
    {
      new Filesystem()->dumpFile($this->directory.'/'.$path, str_replace('<objet>', '\\<objet\\>', $markdown));
    }

    // The database is in memory: one kernel for the whole test
    $this->client = self::createClient();
    $this->client->disableReboot();
    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
    new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    foreach ([InstallCommand::class => ['--site-host' => 'www.austral.test', '--doc-host' => 'doc.austral.test'], DocumentationInstallCommand::class => []] as $command => $options)
    {
      new CommandTester(self::getContainer()->get($command))->execute($options);
    }
    self::getContainer()->get(DocumentationSynchronizer::class)->synchronize();
    $entityManager->clear();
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
   * testTheSectionsAreFound
   *
   * @return void
   */
  public function testTheSectionsAreFound(): void
  {
    // Without accent, and escaped
    $results = $this->search('securite objets');
    self::assertSame(['/fr/4-0/admin-bundle/droits#vérifier'], $this->paths($results));
    self::assertSame(['sécurité', 'objet'], $results->filter('mark')->each(static fn (Crawler $mark): string => $mark->text()));
    self::assertStringContainsString('&lt;', $results->html());

    // In the code, under the second title of the same name
    self::assertSame(['/fr/4-0/admin-bundle/droits#vérifier-1'], $this->paths($this->search('isGranted')));

    // The page before its sections
    self::assertSame('/fr/4-0/admin-bundle/droits', $this->paths($this->search('droit'))[0]);

    self::assertStringContainsString('<script>', $this->search('<script>')->filter('p')->text());
    self::assertSame('', trim((string) $this->client->request('GET', 'http://doc.austral.test/fr/search', server: ['HTTP_X-Requested-With' => 'XMLHttpRequest'])->text('')));
  }

  /**
   * testTheSearchIsOnTheSiteOfTheDocumentation
   *
   * @return void
   */
  public function testTheSearchIsOnTheSiteOfTheDocumentation(): void
  {
    $this->client->request('GET', 'http://www.austral.test/fr/search?q=droits');

    self::assertResponseStatusCodeSame(404);
  }

  /**
   * testTheMenuHasTheOrderOfTheSummary
   *
   * @return void
   */
  public function testTheMenuHasTheOrderOfTheSummary(): void
  {
    $this->search('droit');
    $navigation = self::getContainer()->get(DocumentationNavigation::class);
    $guide = $navigation->guides()[0];
    [$begin, $end] = $navigation->pagesOf($guide);

    self::assertSame(['Begin', 'End'], [$begin->getTitle(), $end->getTitle()]);
    self::assertSame(['previous' => $guide, 'next' => $end], $navigation->siblings($begin));
    self::assertSame(['admin'], array_keys($navigation->categories()));

    $menu = new Crawler(self::getContainer()->get(DocumentationRenderer::class)->menu($end));
    self::assertSame('End', $menu->filter('[aria-current="page"]')->text());
    self::assertSame(['Start', 'Begin', 'End', 'admin-bundle', 'Les droits'], $menu->filter('a')->each(static fn (Crawler $link): string => $link->text()));
    // Every group has its button, only the one of the page is open
    self::assertCount(2, $menu->filter('[data-toggle-container]'));
    self::assertSame(['Begin', 'End'], $menu->filter('.items-children-container.open a')->each(static fn (Crawler $link): string => $link->text()));
  }

  /**
   * testTheTitleOfAPage
   * The one of the project, or its name with the one of its guide, unless a title is given to its URL.
   *
   * @return void
   */
  public function testTheTitleOfAPage(): void
  {
    foreach ([
      '4-0/admin-bundle/droits' => "Rôles et droits d'une administration Symfony - Austral Docs",
      '4-0/admin-bundle' => "admin-bundle : l'administration Symfony - Austral Docs",
      '4-0/start/begin' => 'Begin - Start - Austral Docs',
      '4-0/start' => 'Start - Austral Docs',
      'search' => 'Recherche - Austral Docs',
      'search?q=droits' => 'Recherche - Austral Docs',
    ] as $path => $title)
    {
      self::assertSame($title, $this->page($path)->filter('head title')->text());
    }

    // The code of a title is without its backticks
    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $page = $entityManager->getRepository(DocumentationPage::class)->findOneBy(['keyname' => 'start/begin']) ?? self::fail();
    $page->setCurrentLanguage('fr');
    $page->setTitle('Les `rôles`');
    $entityManager->flush();
    self::assertSame('Les rôles - Start - Austral Docs', $this->page('4-0/start/begin')->filter('head title')->text());

    $url = $entityManager->getRepository(UrlParameter::class)->findOneBy(['path' => '4-0/admin-bundle/droits']) ?? self::fail();
    $url->setSeoTitle('My title');
    $entityManager->flush();
    self::assertSame('My title - Austral Docs', $this->page('4-0/admin-bundle/droits')->filter('head title')->text());
  }

  /**
   * testTheLinkToTheWebsiteHasTheHostOfTheEnvironment
   * In the language of the page.
   *
   * @return void
   */
  public function testTheLinkToTheWebsiteHasTheHostOfTheEnvironment(): void
  {
    new CommandTester(self::getContainer()->get(SitesInstallCommand::class))->execute([]);
    self::getContainer()->get(EntityManagerInterface::class)->clear();
    foreach (['fr', 'en'] as $language)
    {
      $links = $this->client->request('GET', 'http://doc.austral.test/'.$language.'/search')->filter('header nav a[target="_blank"]');

      self::assertSame('https://www.austral.test/'.$language, $links->first()->attr('href'));
      self::assertCount(3, $links);
    }
  }

  /**
   * testTheScrollableAreasHaveAName
   * The tables, their headers have a scope, and the extracts of code.
   *
   * @return void
   */
  public function testTheScrollableAreasHaveAName(): void
  {
    $areas = $this->page('4-0/start/end')->filter('article [tabindex="0"]');

    self::assertSame([['group', 'Tableau'], ['group', 'Extrait de code']], $areas->extract(['role', 'aria-label']));
    self::assertSame([['Name', 'col'], ['Use', 'col'], ['a', 'row']], $areas->filter('table th')->extract(['_text', 'scope']));
  }

  /**
   * testTheFieldOfTheSearchHasOneLabel
   * On its page and in the modal, that says the number of results: not the results themselves.
   *
   * @return void
   */
  public function testTheFieldOfTheSearchHasOneLabel(): void
  {
    $page = $this->page('search');
    $label = 'Rechercher dans la documentation';
    self::assertSame(array_fill(0, 2, [$label, $label, $label]), $page->filter('input[name="q"]')->extract(['placeholder', 'aria-label', 'title']));

    $status = $page->filter('[data-search-status]');
    self::assertSame(['polite', ''], [$status->attr('aria-live'), $status->text()]);
    self::assertStringContainsString('%count%', (string) $status->attr('data-text'));
    self::assertCount(1, $page->filter('[data-search-results]:not([aria-live])'));
  }

  /**
   * page
   *
   * @param string $path
   *
   * @return Crawler
   */
  private function page(string $path): Crawler
  {
    $crawler = $this->client->request('GET', 'http://doc.austral.test/fr/'.$path);
    self::assertResponseIsSuccessful();

    return $crawler;
  }

  /**
   * search
   *
   * @param string $query
   *
   * @return Crawler
   */
  private function search(string $query): Crawler
  {
    $crawler = $this->client->request('GET', 'http://doc.austral.test/fr/search', ['q' => $query], server: ['HTTP_X-Requested-With' => 'XMLHttpRequest']);
    self::assertResponseIsSuccessful();

    return $crawler;
  }

  /**
   * paths
   *
   * @param Crawler $results
   *
   * @return list<string|null>
   */
  private function paths(Crawler $results): array
  {
    return array_map(static fn (string $path): string => rawurldecode($path), $results->filter('a')->each(static fn (Crawler $link): string => (string) $link->attr('href')));
  }
}
