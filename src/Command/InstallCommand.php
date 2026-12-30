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

namespace App\Command;

use App\Entity\Austral\WebsiteBundle\Page;
use App\Website\PageLanguages;
use Austral\DomainBundle\Bridge\Seo\DomainUrlContextProvider;
use Austral\DomainBundle\Entity\Interfaces\DomainInterface;
use Austral\DomainBundle\EntityManager\DomainEntityManager;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Austral Install Command.
 *
 * Creates the two sites of the project, austral.dev and doc.austral.dev, each one with its homepage in every language. On an environment
 * that is not the production (AUSTRAL_HTTP_ENV), --site-host and --doc-host are the hosts of the two sites there: a
 * virtual domain for each one. Run it again at any time: what exists is not changed, except the hosts of the options. A
 * site that has no title suffix gets the one of the project.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsCommand(name: 'app:install', description: 'Creates the sites austral.dev and doc.austral.dev, and their homepage')]
final class InstallCommand extends Command
{
  /**
   * The sites, by keyname, in their order: the first one is the main site.
   */
  private const array SITES = [
    'austral' => ['host' => 'austral.dev', 'name' => 'Austral', 'option' => 'site-host', 'template' => 'default', 'titleSuffix' => '- Austral'],
    'documentation' => ['host' => 'doc.austral.dev', 'name' => 'Documentation', 'option' => 'doc-host', 'template' => 'documentation', 'titleSuffix' => '- Austral Docs'],
  ];

  /**
   * InstallCommand constructor
   *
   * @param DomainEntityManager<object> $domains
   * @param PageEntityManager           $pages
   * @param PageLanguages               $pageLanguages
   * @param string                      $environment   environment of the site (AUSTRAL_HTTP_ENV)
   * @param list<string>                $languages     languages of the sites
   */
  public function __construct(
    private readonly DomainEntityManager $domains,
    private readonly PageEntityManager $pages,
    private readonly PageLanguages $pageLanguages,
    #[Autowire('%env(AUSTRAL_HTTP_ENV)%')] private readonly string $environment,
    #[Autowire('%app.documentation.languages%')] private readonly array $languages,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritDoc}
   */
  protected function configure(): void
  {
    $this->addOption('site-host', null, InputOption::VALUE_REQUIRED, 'Host of austral.dev on this environment (e.g. austral.localhost)')
      ->addOption('doc-host', null, InputOption::VALUE_REQUIRED, 'Host of doc.austral.dev on this environment (e.g. doc.austral.localhost)');
  }

  /**
   * {@inheritDoc}
   *
   * @throws InvalidOptionException when a host is given on the production, or is not a host
   */
  protected function execute(InputInterface $input, OutputInterface $output): int
  {
    $io = new SymfonyStyle($input, $output);
    $hosts = [];
    foreach (self::SITES as $keyname => $site)
    {
      $hosts[$keyname] = $this->host($input, $site['option']);
    }
    // Both sites before their homepage: the URL of a page needs its site among the domains, read once by process
    $domains = [];
    foreach (self::SITES as $keyname => $site)
    {
      $domains[$keyname] = $domain = $this->domain($keyname) ?? $this->createSite($keyname, $site['name'], $site['host'], $io);
      $this->saveTitleSuffix($domain, $site['titleSuffix'], $io);
      if (null !== $hosts[$keyname])
      {
        $this->saveVirtualDomain($domain, $keyname, $hosts[$keyname], $io);
      }
    }
    foreach (self::SITES as $keyname => $site)
    {
      $this->createHomepage($domains[$keyname], $keyname, $site['name'], $site['template'], $io);
    }
    $io->success('The sites are installed.');

    return Command::SUCCESS;
  }

  /**
   * host
   * The host given by an option, null without it.
   *
   * @param InputInterface $input
   * @param string         $option
   *
   * @return string|null
   *
   * @throws InvalidOptionException when the environment is the production, or when the value is not a host
   */
  private function host(InputInterface $input, string $option): ?string
  {
    $host = $input->getOption($option);
    if (null === $host)
    {
      return null;
    }
    if ('prod' === $this->environment)
    {
      throw new InvalidOptionException(\sprintf('The option "--%s" is for another environment than the production: set AUSTRAL_HTTP_ENV (preprod, local).', $option));
    }
    $host = \is_string($host) ? strtolower(trim($host)) : '';
    if (false === filter_var($host, \FILTER_VALIDATE_DOMAIN, \FILTER_FLAG_HOSTNAME))
    {
      throw new InvalidOptionException(\sprintf('The option "--%s" must be a host, without scheme, port nor path.', $option));
    }

    return $host;
  }

  /**
   * domain
   *
   * @param string $keyname
   *
   * @return DomainInterface<object>|null
   */
  private function domain(string $keyname): ?DomainInterface
  {
    /** @var DomainInterface<object>|null $domain */
    $domain = $this->domains->getRepository()?->findOneBy(['keyname' => $keyname]);

    return $domain;
  }

  /**
   * createSite
   *
   * @param string       $keyname
   * @param string       $name
   * @param string       $host
   * @param SymfonyStyle $io
   *
   * @return DomainInterface<object>
   */
  private function createSite(string $keyname, string $name, string $host, SymfonyStyle $io): DomainInterface
  {
    $domain = $this->domains->create();
    $domain->setKeyname($keyname)
      ->setName($name)
      ->setDomain($host)
      ->setIsMaster(true)
      ->setIsEnabled(true);
    $this->domains->update($domain);
    $io->writeln(\sprintf('Site <info>%s</info> created.', $host));

    return $domain;
  }

  /**
   * saveTitleSuffix
   * The end of the titles of the pages of a site (SEO settings of the domain), when it has none.
   *
   * @param DomainInterface<object> $site
   * @param string                  $titleSuffix
   * @param SymfonyStyle            $io
   *
   * @return void
   */
  private function saveTitleSuffix(DomainInterface $site, string $titleSuffix, SymfonyStyle $io): void
  {
    if (null !== $site->getConfigKey(DomainUrlContextProvider::CONFIG_KEY_TITLE_SUFFIX))
    {
      return;
    }
    $site->setConfigKey(DomainUrlContextProvider::CONFIG_KEY_TITLE_SUFFIX, $titleSuffix);
    $this->domains->update($site);
    $io->writeln(\sprintf('Suffix of the titles <info>%s</info> given to %s.', $titleSuffix, $site->getName()));
  }

  /**
   * saveVirtualDomain
   * The host of a site on this environment: one virtual domain by site and environment.
   *
   * @param DomainInterface<object> $site
   * @param string                  $keyname keyname of the site
   * @param string                  $host
   * @param SymfonyStyle            $io
   *
   * @return void
   */
  private function saveVirtualDomain(DomainInterface $site, string $keyname, string $host, SymfonyStyle $io): void
  {
    $keyname .= '-'.$this->environment;
    $domain = $this->domain($keyname) ?? $this->domains->create()
      ->setKeyname($keyname)
      ->setName(\sprintf('%s (%s)', $site->getName(), $this->environment));
    $domain->setDomain($host)
      ->setDomainEnv($this->environment)
      ->setIsVirtual(true)
      ->setMaster($site)
      ->setIsEnabled(true);
    $this->domains->update($domain);
    $io->writeln(\sprintf('Host <info>%s</info> given to %s.', $host, $site->getName()));
  }

  /**
   * createHomepage
   * The homepage of a site, when it has none, and its languages. Its name is the one of the site.
   *
   * @param DomainInterface<object> $site
   * @param string                  $keyname  keyname of the site
   * @param string                  $name
   * @param string                  $template name of the template (austral_website.templates)
   * @param SymfonyStyle            $io
   *
   * @return void
   */
  private function createHomepage(DomainInterface $site, string $keyname, string $name, string $template, SymfonyStyle $io): void
  {
    $domainId = (string) $site->getId();
    $page = $this->pages->getRepository()?->retrieveHomepage([$domainId]);
    if (null === $page)
    {
      $page = $this->pages->create();
      \assert($page instanceof Page);
      $page->setDomainId($domainId);
      $page->setName($name);
      $page->setKeyname($keyname.'-homepage')
        ->setIsHomepage(true)
        ->setTemplate($template);
      $this->pages->update($page);
      $io->writeln(\sprintf('Homepage of <info>%s</info> created.', $name));
    }
    foreach ($page instanceof Page ? $this->pageLanguages->add($page, array_fill_keys($this->languages, $name)) : [] as $language)
    {
      $io->writeln(\sprintf('Language <info>%s</info> added to the homepage of %s.', $language, $name));
    }
  }
}
