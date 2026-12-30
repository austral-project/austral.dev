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

use App\Documentation\BundleSummaries;
use App\Documentation\ComponentInstaller;
use App\Documentation\DocumentationSite;
use App\Entity\Austral\WebsiteBundle\Page;
use App\Entity\Bundle;
use App\Entity\BundleTranslate;
use App\Entity\DocumentationPage;
use App\EntityManager\BundleEntityManager;
use App\Website\PageLanguages;
use Austral\WebsiteBundle\EntityManager\PageEntityManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Documentation Install Command.
 *
 * Creates what the documentation needs on doc.austral.dev: the components of its content blocks and the page of the
 * version, parent of the bundles and of the guides, and gives their picto and their summary to the bundles without one. Run
 * it again at any time: what exists is not changed.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsCommand(name: 'app:documentation:install', description: 'Creates the content blocks and the version page of the documentation')]
final class DocumentationInstallCommand extends Command
{
  /**
   * Version of the documentation: name of the page and segment of the URLs.
   */
  public const string VERSION = '4.0';

  /**
   * DocumentationInstallCommand constructor
   *
   * @param ComponentInstaller    $componentInstaller
   * @param DocumentationSite     $documentationSite
   * @param PageEntityManager     $pages
   * @param BundleEntityManager   $bundles
   * @param BundleSummaries       $bundleSummaries
   * @param PageLanguages         $pageLanguages
   * @param string                $version
   * @param array<string, string> $pictos             picto of the bundles by folder
   * @param list<string>          $languages          languages of the documentation
   */
  public function __construct(
    private readonly ComponentInstaller $componentInstaller,
    private readonly DocumentationSite $documentationSite,
    private readonly PageEntityManager $pages,
    private readonly BundleEntityManager $bundles,
    private readonly BundleSummaries $bundleSummaries,
    private readonly PageLanguages $pageLanguages,
    #[Autowire('%app.documentation.version%')]
    private readonly string $version,
    #[Autowire('%app.documentation.pictos%')]
    private readonly array $pictos,
    #[Autowire('%app.documentation.languages%')]
    private readonly array $languages,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritDoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int
  {
    $io = new SymfonyStyle($input, $output);
    foreach ($this->componentInstaller->install() as $keyname)
    {
      $io->writeln(\sprintf('Component <info>%s</info> created.', $keyname));
    }
    $domainId = $this->documentationSite->getId();
    $keyname = 'version-'.str_replace('.', '-', $this->version);
    $page = $this->pages->getRepository()?->findOneBy(['keyname' => $keyname, 'domainId' => $domainId]);
    if (null === $page)
    {
      $homepage = $this->pages->getRepository()?->retrieveHomepage([$domainId]);
      $page = $this->pages->create();
      \assert($page instanceof Page);
      $page->setDomainId($domainId);
      $page->setName($this->version);
      $page->setKeyname($keyname)
        ->setParent($homepage)
        ->setTemplate('documentation')
        ->setEntityExtends(Bundle::class.','.DocumentationPage::class);
      $this->pages->update($page);
      $io->writeln(\sprintf('Page <info>%s</info> created.', $this->version));
    }
    foreach ($page instanceof Page ? $this->pageLanguages->add($page, array_fill_keys($this->languages, $this->version)) : [] as $language)
    {
      $io->writeln(\sprintf('Language <info>%s</info> added to the page %s.', $language, $this->version));
    }
    foreach ($this->bundles->getRepository()?->findBy(['picto' => null]) ?? [] as $bundle)
    {
      if ($bundle instanceof Bundle && isset($this->pictos[$bundle->getKeyname()]))
      {
        $this->bundles->update($bundle->setPicto($this->pictos[$bundle->getKeyname()]));
        $io->writeln(\sprintf('Picto of <info>%s</info> added.', $bundle->getKeyname()));
      }
    }
    foreach ($this->bundles->getRepository()?->findAll() ?? [] as $bundle)
    {
      foreach ($bundle instanceof Bundle ? $bundle->getTranslates() : [] as $translate)
      {
        $summary = $translate instanceof BundleTranslate && '' === trim((string) $translate->getSummary()) ? $this->bundleSummaries->of((string) $bundle->getKeyname(), (string) $translate->getLanguage()) : null;
        if (null !== $summary)
        {
          $translate->setSummary($summary);
          $this->bundles->update($bundle);
          $io->writeln(\sprintf('Summary of <info>%s</info> added (%s).', $bundle->getKeyname(), $translate->getLanguage()));
        }
      }
    }
    $io->success('The documentation is installed.');

    return Command::SUCCESS;
  }
}
