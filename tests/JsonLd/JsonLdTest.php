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

namespace App\Tests\JsonLd;

use App\Bundle\BundleStatusReader;
use App\Bundle\BundleStatusUpdater;
use App\Command\BundlesRefreshCommand;
use App\Command\DocumentationInstallCommand;
use App\Command\InstallCommand;
use App\Command\JsonLdInstallCommand;
use App\Command\WebsiteInstallCommand;
use App\Documentation\DocumentationSynchronizer;
use App\Entity\Austral\ContentBlockBundle\Component;
use App\Entity\Austral\SeoBundle\JsonLdMapping;
use App\Entity\Bundle;
use App\Entity\DocumentationPage;
use App\Entity\FaqQuestion;
use App\Entity\RoadmapItem;
use App\JsonLd\DocumentationItemListResolver;
use App\JsonLd\FaqVariableProvider;
use App\JsonLd\MappingInstaller;
use App\JsonLd\SoftwareSourceCodeType;
use App\JsonLd\TechArticleType;
use App\Website\Faq;
use App\Website\WebsiteMenu;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

/**
 * The structured data of the two sites, and what is known of the bundles on their pages.
 */
#[CoversClass(DocumentationItemListResolver::class)]
#[CoversClass(FaqVariableProvider::class)]
#[CoversClass(MappingInstaller::class)]
#[CoversClass(SoftwareSourceCodeType::class)]
#[CoversClass(TechArticleType::class)]
#[CoversClass(Faq::class)]
#[CoversClass(WebsiteMenu::class)]
#[CoversClass(BundleStatusUpdater::class)]
#[CoversClass(BundlesRefreshCommand::class)]
final class JsonLdTest extends WebTestCase
{
  private KernelBrowser $client;

  private string $directory;

  /**
   * {@inheritDoc}
   */
  protected function setUp(): void
  {
    $this->directory = sys_get_temp_dir().'/austral-json-ld-'.bin2hex(random_bytes(6));
    $_ENV['DOCUMENTATION_DIR'] = $_SERVER['DOCUMENTATION_DIR'] = $this->directory;
    new Filesystem()->dumpFile($this->directory.'/list-bundle/fr/README.md', "# list-bundle\n\nThe lists.\n");
    new Filesystem()->dumpFile($this->directory.'/list-bundle/fr/colonnes.md', "# Les colonnes\n\n[Sommaire](README.md)\n\nThe columns.\n");

    // The database is in memory: one kernel for the whole test
    $this->client = self::createClient();
    $this->client->disableReboot();
    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $entityManager->getConfiguration()->setUseSchemaEditorApi(true);
    new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    foreach ([InstallCommand::class => ['--site-host' => 'www.austral.test', '--doc-host' => 'doc.austral.test'], DocumentationInstallCommand::class => [], WebsiteInstallCommand::class => [], JsonLdInstallCommand::class => []] as $command => $options)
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
    // The captures uploaded are deleted with their blocks
    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    foreach ($entityManager->getRepository(Component::class)->findAll() as $component)
    {
      $entityManager->remove($component);
    }
    $entityManager->flush();
    parent::tearDown();
    unset($_ENV['DOCUMENTATION_DIR'], $_SERVER['DOCUMENTATION_DIR']);
    new Filesystem()->remove($this->directory);
  }

  /**
   * testTheWebsite
   *
   * @return void
   */
  public function testTheWebsite(): void
  {
    $nodes = $this->nodes('http://www.austral.test/fr');

    self::assertSame(['Organization', 'WebSite', 'SoftwareApplication'], array_keys($nodes));
    self::assertSame(['Austral', 'Austral', 'Austral'], array_column($nodes, 'name'));
    self::assertSame(['@id' => $nodes['Organization']['@id']], $nodes['WebSite']['publisher']);
    self::assertEquals(['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'EUR'], $nodes['SoftwareApplication']['offers']);
    self::assertStringStartsWith('Austral ajoute', $nodes['SoftwareApplication']['description']);
  }

  /**
   * testTheBackOffice
   * The lines are those of the module "Structured data": created once, then changed there.
   *
   * @return void
   */
  public function testTheBackOffice(): void
  {
    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $mappings = $entityManager->getRepository(JsonLdMapping::class);
    self::assertSame(6, $mappings->count([]));
    $tester = new CommandTester(self::getContainer()->get(JsonLdInstallCommand::class));
    $tester->execute([]);
    $tester->assertCommandIsSuccessful();
    self::assertSame(6, $mappings->count([]));

    $mappings->findOneBy(['typeKey' => 'software_application'])?->setIsEnabled(false);
    $entityManager->flush();
    self::assertArrayNotHasKey('SoftwareApplication', $this->nodes('http://www.austral.test/fr'));
  }

  /**
   * testTheFaq
   * Its page has every question published, by category; the homepage has the highlighted ones, without repeating the JSON-LD.
   *
   * @return void
   */
  public function testTheFaq(): void
  {
    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $questions = $entityManager->getRepository(FaqQuestion::class);
    $hidden = $questions->findOneBy(['position' => 1]);
    $hidden?->setIsPublished(false);
    $second = $questions->findOneBy(['position' => 2]);
    $second?->setCurrentLanguage('fr');
    $second?->setCategory(null)->setAnswer('<p>First.</p><p><strong>Second</strong> <script>alert(1)</script></p>');
    $entityManager->flush();
    $url = 'http://www.austral.test/fr/questions-frequentes';
    $highlighted = $questions->count(['isHighlighted' => true, 'isPublished' => true]);

    self::assertCount($highlighted, $this->client->request('GET', 'http://www.austral.test/fr')->filter('#questions h3'));
    self::assertCount(1, $this->client->getCrawler()->filter('#questions a[href="/fr/questions-frequentes"]'));

    $nodes = $this->nodes($url);
    self::assertSame(['http://www.austral.test/fr', $url], array_column($nodes['BreadcrumbList']['itemListElement'], 'item'));
    $entities = $nodes['FAQPage']['mainEntity'];
    $page = $this->client->getCrawler();
    self::assertCount($questions->count(['isPublished' => true]), $entities);
    self::assertCount(\count($entities), $page->filter('main h3'));
    self::assertNotContains($hidden?->setCurrentLanguage('fr')->getQuestion(), $page->filter('main h3')->each(static fn (Crawler $title): string => $title->text()));
    // The button of each question has its name, the search says the number of questions found
    self::assertSame($page->filter('main h3')->each(static fn (Crawler $title): string => $title->text()), $page->filter('main button[aria-expanded]')->extract(['aria-label']));
    $status = $page->filter('[data-faq-status]');
    self::assertSame(['polite', ''], [$status->attr('aria-live'), $status->text()]);
    self::assertStringContainsString('%count%', (string) $status->attr('data-text'));
    // Without category: at the end
    self::assertSame('First. Second', trim(str_replace('alert(1)', '', $entities[0]['acceptedAnswer']['text'])));
    self::assertStringContainsString('First.', $page->filter('main .card-content')->last()->text());
    self::assertStringNotContainsString('alert(1)', $page->filter('main')->html());
    // Its menu goes back to the sections of the homepage
    self::assertCount(1, $page->filter('[data-menu] a[href="/fr#administration"]'));
    // Each language has its own questions
    self::assertContains('Is Austral only for building websites?', $this->client->request('GET', 'http://www.austral.test/en')->filter('#questions h3')->each(static fn (Crawler $title): string => $title->text()));
  }

  /**
   * testTheDocumentation
   *
   * @return void
   */
  public function testTheDocumentation(): void
  {
    $homepage = $this->nodes('http://doc.austral.test/fr');
    self::assertSame(['ItemList', 'Organization', 'WebSite'], array_keys($homepage));
    self::assertSame(['http://doc.austral.test/fr/4-0/list-bundle'], array_column($homepage['ItemList']['itemListElement'], 'url'));
    self::assertSame('Austral Docs', $homepage['WebSite']['name']);

    $bundle = $this->nodes('http://doc.austral.test/fr/4-0/list-bundle');
    self::assertSame(['TechArticle', 'SoftwareSourceCode', 'BreadcrumbList', 'ItemList', 'Organization', 'WebSite'], array_keys($bundle));
    self::assertSame('list-bundle', $bundle['TechArticle']['headline']);
    self::assertSame($bundle['SoftwareSourceCode']['codeRepository'], $bundle['TechArticle']['about']['codeRepository']);
    self::assertSame(['http://doc.austral.test/fr/4-0/list-bundle/colonnes'], array_column($bundle['ItemList']['itemListElement'], 'url'));

    $page = $this->nodes('http://doc.austral.test/fr/4-0/list-bundle/colonnes');
    self::assertSame(['TechArticle', 'BreadcrumbList', 'Organization', 'WebSite'], array_keys($page));
    self::assertSame(['Documentation', '4.0', 'list-bundle', 'Les colonnes'], array_column($page['BreadcrumbList']['itemListElement'], 'name'));
    self::assertSame([1, 2, 3, 4], array_column($page['BreadcrumbList']['itemListElement'], 'position'));
  }

  /**
   * testTheQuestionsOfABundle
   * At the end of its first page, and in the summary; not on its other pages, nor in the JSON-LD.
   *
   * @return void
   */
  public function testTheQuestionsOfABundle(): void
  {
    $url = 'http://doc.austral.test/fr/4-0/list-bundle';
    self::assertCount(0, $this->client->request('GET', $url)->filter('#faq'));

    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $bundle = $entityManager->getRepository(Bundle::class)->findOneBy(['keyname' => 'list-bundle']) ?? self::fail();
    $questions = $entityManager->getRepository(FaqQuestion::class);
    [$first, $second] = $questions->findBy([], ['position' => 'ASC'], 2);
    $first->addBundle($bundle);
    $second->addBundle($bundle)->setIsPublished(false);
    $entityManager->flush();

    $nodes = $this->nodes($url);
    self::assertArrayNotHasKey('FAQPage', $nodes);
    self::assertSame([$first->setCurrentLanguage('fr')->getQuestion()], $this->client->getCrawler()->filter('article h3')->each(static fn (Crawler $title): string => $title->text()));
    self::assertCount(1, $this->client->request('GET', $url)->filter('#faq'));
    self::assertCount(0, $this->client->request('GET', $url.'/colonnes')->filter('#faq'));

    // The pages that detail the answer: from austral.dev, they open a new tab
    $first = $questions->findOneBy(['position' => 1]) ?? self::fail();
    $first->addPage($entityManager->getRepository(DocumentationPage::class)->findOneBy(['keyname' => 'list-bundle/colonnes']) ?? self::fail());
    $entityManager->flush();
    $link = $this->client->request('GET', $url)->filter('#faq-1 .question-documents a');
    self::assertStringEndsWith('/fr/4-0/list-bundle/colonnes', (string) $link->attr('href'));
    self::assertNull($link->attr('target'));
    $link = $this->client->request('GET', 'http://www.austral.test/fr/questions-frequentes')->filter('.question-documents a')->first();
    self::assertSame('_blank', $link->attr('target'));

    // The bundle deleted, the question stays
    $entityManager->remove($entityManager->find(Bundle::class, $bundle->getId()) ?? self::fail());
    $entityManager->flush();
    $entityManager->clear();
    self::assertCount(0, $questions->findOneBy(['position' => 1])?->getBundles() ?? self::fail());
  }

  /**
   * testWhatIsToCome
   * On austral.dev, on the homepage of the documentation, and in the documentation of the bundles of an item.
   *
   * @return void
   */
  public function testWhatIsToCome(): void
  {
    $url = 'http://doc.austral.test/fr/4-0/list-bundle';
    self::assertCount(0, $this->client->request('GET', $url)->filter('#a-venir'));

    $entityManager = self::getContainer()->get(EntityManagerInterface::class);
    $items = $entityManager->getRepository(RoadmapItem::class);
    $bundle = $entityManager->getRepository(Bundle::class)->findOneBy(['keyname' => 'list-bundle']) ?? self::fail();
    $items->findOneBy(['position' => 1])?->addBundle($bundle);
    $items->findOneBy(['position' => 2])?->setIsPublished(false);
    $entityManager->flush();

    self::assertCount(1, $this->client->request('GET', $url)->filter('.roadmap li'));
    self::assertCount(0, $this->client->request('GET', $url.'/colonnes')->filter('.roadmap'));
    foreach (['http://doc.austral.test/fr', 'http://www.austral.test/fr'] as $homepage)
    {
      self::assertCount($items->count(['isPublished' => true]), $this->client->request('GET', $homepage)->filter('.roadmap li'));
    }
  }

  /**
   * testTheStatusOfTheBundles
   *
   * @return void
   */
  public function testTheStatusOfTheBundles(): void
  {
    $url = 'http://doc.austral.test/fr/4-0/list-bundle';
    self::assertCount(0, $this->client->request('GET', $url)->filter('.bundle-status'));

    $package = new JsonMockResponse(['package' => ['downloads' => ['total' => 12], 'versions' => ['4.x-dev' => ['license' => ['MIT'], 'require' => ['php' => '>=8.4']]]]]);
    self::assertSame(Command::SUCCESS, $this->refresh([$package, new JsonMockResponse(['workflow_runs' => [['conclusion' => 'success', 'html_url' => 'https://github.com/run']]])])->getStatusCode());
    $status = $this->client->request('GET', $url)->filter('.bundle-status');
    self::assertStringContainsString('4.x-dev', $status->text());
    self::assertCount(1, $status->filter('a[href="https://github.com/run"]'));
    self::assertStringNotContainsString('12', $status->text());
    self::assertStringContainsString('4.x-dev', $this->client->request('GET', 'http://www.austral.test/fr')->filter('#bundles')->text());

    // Without answer, the last status known stays
    $tester = $this->refresh([new JsonMockResponse([], ['http_code' => 500]), new JsonMockResponse([], ['http_code' => 403])]);
    self::assertSame(Command::FAILURE, $tester->getStatusCode());
    self::assertStringContainsString('4.x-dev', $this->client->request('GET', $url)->filter('.bundle-status')->text());

    // The cache of austral.dev follows the build
    $this->refresh([$package, new JsonMockResponse(['workflow_runs' => [['conclusion' => 'failure']]])]);
    self::assertStringContainsString('Dernier build en échec', $this->client->request('GET', 'http://www.austral.test/fr')->filter('#bundles')->text());
  }

  /**
   * refresh
   *
   * @param list<JsonMockResponse> $responses Packagist, then GitHub
   *
   * @return CommandTester
   */
  private function refresh(array $responses): CommandTester
  {
    $reader = new BundleStatusReader(new MockHttpClient($responses), '4.x');
    $tester = new CommandTester(new BundlesRefreshCommand(new BundleStatusUpdater(self::getContainer()->get(EntityManagerInterface::class), $reader)));
    $tester->execute([]);

    return $tester;
  }

  /**
   * nodes
   *
   * @param string $url
   *
   * @return array<string, array<string, mixed>> by type
   */
  private function nodes(string $url): array
  {
    $script = $this->client->request('GET', $url)->filter('script[type="application/ld+json"]');
    self::assertResponseIsSuccessful();
    self::assertCount(1, $script);

    return array_column(json_decode($script->text(), true, flags: \JSON_THROW_ON_ERROR)['@graph'], null, '@type');
  }
}
