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

use App\JsonLd\MappingInstaller;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Json Ld Install Command.
 *
 * Creates the lines of the module "Structured data" that do not exist, after app:install and app:website:install.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsCommand(name: 'app:json-ld:install', description: 'Creates the structured data of the sites in the back office')]
final class JsonLdInstallCommand extends Command
{
  /**
   * JsonLdInstallCommand constructor
   *
   * @param MappingInstaller $mappingInstaller
   */
  public function __construct(private readonly MappingInstaller $mappingInstaller)
  {
    parent::__construct();
  }

  /**
   * {@inheritDoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int
  {
    $io = new SymfonyStyle($input, $output);
    try
    {
      $created = $this->mappingInstaller->install();
    }
    catch (\UnexpectedValueException $exception)
    {
      $io->error($exception->getMessage().' Run "php bin/console app:install", then "php bin/console app:website:install".');

      return Command::FAILURE;
    }[] !== $created ? $io->listing($created) : $io->writeln('Nothing was changed.');
    $io->success('The structured data are installed.');

    return Command::SUCCESS;
  }
}
