# Write a command

[Contents](README.md)

`Austral\ToolsBundle\Command\Base\Command` extends the command of Symfony. It adds a title, the execution time, the display of the errors, a clean stop and a progress bar.

## Complete example

```php
<?php

declare(strict_types=1);

namespace App\Command;

use App\EntityManager\ArticleEntityManager;
use Austral\ToolsBundle\Command\Base\Command;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:import-articles', description: 'Imports articles')]
final class ImportArticlesCommand extends Command
{
  protected string $titleCommande = 'Import of the articles';

  public function __construct(private readonly ArticleEntityManager $articles)
  {
    parent::__construct();
  }

  protected function configure(): void
  {
    $this->addArgument('titles', InputArgument::IS_ARRAY, 'Titles of the articles');
  }

  protected function executeCommand(InputInterface $input, OutputInterface $output): void
  {
    $titles = $input->getArgument('titles');
    if (!$titles)
    {
      throw new \InvalidArgumentException('Give at least one title.');
    }
    $this->setOutput($output);
    $this->progressStart('articles', \count($titles));
    foreach ($titles as $title)
    {
      if ($this->commandeStop)
      {
        break;
      }
      $this->articles->update($this->articles->create(['keyname' => $title, 'title' => $title]), false);
      $this->progressAdvance('articles', 1, $title);
    }
    $this->articles->flush();
    $this->progressFinish('articles');
    $this->viewMessage(\sprintf('%d article(s) imported', \count($titles)), self::MESSAGE_TYPE_SUCCESS);
  }
}
```

Three differences with a Symfony command:

- the code goes in **`executeCommand()`**, not in `execute()`;
- the method returns nothing: the exit code is `0`, or `1` in case of an exception;
- the constructor must call `parent::__construct()`.

```
$ php bin/console app:import-articles one two

Import of the articles
===================

 [OK] 2 article(s) imported

 [OK] Script end : 24/12/2026 10:38:57 -> 0 hour(s), 0 minute(s) et 0 second(s)
```

## Show messages

```php
$this->viewMessage('Texte', self::MESSAGE_TYPE_SUCCESS);
```

Available types: `SECTION` (default), `TITLE`, `TEXT`, `NOTE`, `COMMENT`, `CAUTION`, `ERROR`, `SUCCESS`, all prefixed with `MESSAGE_TYPE_`. `newLine()` skips a line.

## Progress bar

Call **`$this->setOutput($output)` before** `progressStart()`. Without it, the bar is not shown, without an error.

| Method | Role |
|---------|------|
| `progressStart('name', $total)` | Starts a bar |
| `progressAdvance('name', 1, 'message')` | Moves forward |
| `progressFinish('name')` | Ends |

The name lets you have several bars. Give a message at each step: the default format shows it.

## Errors

An exception thrown in `executeCommand()` shows its message in red, and the command ends with code `1`.

- The line "Script end", in green, is shown even after an error: trust the exit code, not this line.
- A PHP error (`\Error`, such as a `TypeError`) is not caught: Symfony shows it normally.

## Clean stop

With Ctrl+C or when the container stops (`SIGINT`, `SIGTERM`), the command **does not stop by itself**. It sets `$this->commandeStop` to `true`, and your loop has to check it, as in the example. The current item is thus finished before the stop.

Without this check, the command goes on to the end despite Ctrl+C.

To release a resource, override `executeStopCommand()`: it is called when a stop is requested, and after an exception. The PHP extension `pcntl` is needed for the signals.

## Events

Two events surround each command: `austral.event.console.execute.before` and `austral.event.console.execute.after`. The second one is not dispatched after an error.

They need the command to receive the dispatcher:

```yaml
# config/services.yaml
services:
    App\Command\ImportArticlesCommand:
        calls:
            - [ setEventDispatcher, [ '@event_dispatcher' ] ]
```

Without this line, the command works normally, without dispatching these events.
