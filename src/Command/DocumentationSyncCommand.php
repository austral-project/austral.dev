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

use App\Documentation\DocumentationSynchronizer;
use App\Documentation\Exception\DocumentationException;
use App\Documentation\SyncAction;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Documentation Sync Command.
 *
 * Synchronises the Markdown files of the documentation and the pages of doc.austral.dev (DocumentationSynchronizer).
 * Its exit code is 1 when something waits for a decision: a conflict, a deletion, an error.
 *
 * @author Matthieu Beurel <matthieu@austral.dev>
 */
#[AsCommand(name: 'app:documentation:sync', description: 'Synchronises the Markdown files and the pages of the documentation')]
final class DocumentationSyncCommand extends Command
{
  /**
   * DocumentationSyncCommand constructor
   *
   * @param DocumentationSynchronizer $synchronizer
   */
  public function __construct(private readonly DocumentationSynchronizer $synchronizer)
  {
    parent::__construct();
  }

  /**
   * {@inheritDoc}
   */
  protected function configure(): void
  {
    $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Shows what would change, writes nothing')
      ->addOption('prefer', null, InputOption::VALUE_REQUIRED, 'Which one wins a conflict: "file" or "page"')
      ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Folder where the files changed by the site are written, instead of the documentation (a site online)');
  }

  /**
   * {@inheritDoc}
   *
   * @throws InvalidOptionException
   */
  protected function execute(InputInterface $input, OutputInterface $output): int
  {
    $io = new SymfonyStyle($input, $output);
    $prefer = $input->getOption('prefer');
    if (null !== $prefer && !\in_array($prefer, [DocumentationSynchronizer::PREFER_FILE, DocumentationSynchronizer::PREFER_PAGE], true))
    {
      throw new InvalidOptionException('The option "--prefer" is "file" or "page".');
    }
    $isDryRun = true === $input->getOption('dry-run');
    $folder = $input->getOption('output');
    try
    {
      $report = $this->synchronizer->synchronize($isDryRun, $prefer, \is_string($folder) ? $folder : null);
    }
    catch (DocumentationException $exception)
    {
      $io->error($exception->getMessage());

      return Command::FAILURE;
    }
    foreach ($report as ['action' => $action, 'path' => $path, 'detail' => $detail])
    {
      $io->writeln(\sprintf('<%1$s>%2$s</%1$s> %3$s%4$s', $action->needsAttention() ? 'comment' : 'info', str_pad($action->value, 13), $path, '' !== $detail ? ' - '.$detail : ''));
    }
    $waiting = \count(array_filter($report, static fn (array $line): bool => $line['action']->needsAttention()));
    $summary = \sprintf('%d change(s)%s, %d to decide.', \count($report) - $waiting, $isDryRun ? ' to do' : '', $waiting);
    $waiting > 0 ? $io->warning($summary) : $io->success($summary);

    return $waiting > 0 ? Command::FAILURE : Command::SUCCESS;
  }
}
