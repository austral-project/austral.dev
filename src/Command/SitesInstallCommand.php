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

use App\Website\Exception\WebsiteException;
use App\Website\SiteInstaller;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Sites Install Command.
 *
 * Creates what the two sites share (App\Website\SiteInstaller), after app:install, app:documentation:install and
 * app:website:install. Run it again at any time: what exists is not changed. --seo
 * replaces the titles and the descriptions for the search engines by those of config/website/sites.yaml.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsCommand(name: 'app:sites:install', description: 'Creates the links, the logo, the descriptions and the error pages of the sites')]
final class SitesInstallCommand extends Command
{
  /**
   * SitesInstallCommand constructor
   *
   * @param SiteInstaller $siteInstaller
   */
  public function __construct(private readonly SiteInstaller $siteInstaller)
  {
    parent::__construct();
  }

  /**
   * {@inheritDoc}
   */
  protected function configure(): void
  {
    $this->addOption('seo', null, InputOption::VALUE_NONE, 'Replaces the titles and the descriptions for the search engines by those of the project');
  }

  /**
   * {@inheritDoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int
  {
    $io = new SymfonyStyle($input, $output);
    try
    {
      $done = $this->siteInstaller->install(true === $input->getOption('seo'));
    }
    catch (WebsiteException $exception)
    {
      $io->error($exception->getMessage());

      return Command::FAILURE;
    }
    if ([] !== $done)
    {
      $io->listing($done);
    }
    $io->success([] !== $done ? 'The content of the sites is installed.' : 'Nothing was changed.');

    return Command::SUCCESS;
  }
}
