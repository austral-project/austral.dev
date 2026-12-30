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

use App\Bundle\BundleStatusUpdater;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Bundles Refresh Command.
 *
 * Reads the last build and the version of each bundle, shown on austral.dev and in the documentation. Run every hour by
 * docker/crontab.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsCommand(name: 'app:bundles:refresh', description: 'Reads the last build and the version of each bundle on GitHub and Packagist')]
final class BundlesRefreshCommand extends Command
{
  /**
   * BundlesRefreshCommand constructor
   *
   * @param BundleStatusUpdater $updater
   */
  public function __construct(private readonly BundleStatusUpdater $updater)
  {
    parent::__construct();
  }

  /**
   * {@inheritDoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int
  {
    $io = new SymfonyStyle($input, $output);
    ['statuses' => $statuses, 'errors' => $errors] = $this->updater->update();
    $rows = [];
    foreach ($statuses as $status)
    {
      $build = match ($status->isBuildSuccessful())
      {
        true => 'success',
        false => 'failure',
        null => '-',
      };
      $rows[] = [$status->getKeyname(), $status->getVersion() ?? '-', $build, $status->getDownloads() ?? '-'];
    }
    $io->table(['Bundle', 'Version', 'Build', 'Installations'], $rows);
    if ([] !== $errors)
    {
      $io->warning(['The last status known was kept:', ...$errors]);

      return Command::FAILURE;
    }
    $io->success(\sprintf('%d bundle(s) read.', \count($statuses)));

    return Command::SUCCESS;
  }
}
