# Écrire une commande

[Sommaire](README.md)

`Austral\ToolsBundle\Command\Base\Command` étend la commande de Symfony. Elle ajoute un titre, la durée d'exécution, l'affichage des erreurs, un arrêt propre et une barre de progression.

## Exemple complet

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

#[AsCommand(name: 'app:import-articles', description: 'Importe des articles')]
final class ImportArticlesCommand extends Command
{
  protected string $titleCommande = 'Import des articles';

  public function __construct(private readonly ArticleEntityManager $articles)
  {
    parent::__construct();
  }

  protected function configure(): void
  {
    $this->addArgument('titles', InputArgument::IS_ARRAY, 'Titres des articles');
  }

  protected function executeCommand(InputInterface $input, OutputInterface $output): void
  {
    $titles = $input->getArgument('titles');
    if (!$titles)
    {
      throw new \InvalidArgumentException('Donnez au moins un titre.');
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
    $this->viewMessage(\sprintf('%d article(s) importé(s)', \count($titles)), self::MESSAGE_TYPE_SUCCESS);
  }
}
```

Trois différences avec une commande Symfony :

- le code va dans **`executeCommand()`**, et non `execute()` ;
- la méthode ne renvoie rien : le code de sortie est `0`, ou `1` en cas d'exception ;
- le constructeur doit appeler `parent::__construct()`.

```
$ php bin/console app:import-articles un deux

Import des articles
===================

 [OK] 2 article(s) importé(s)

 [OK] Script end : 24/12/2026 10:38:57 -> 0 hour(s), 0 minute(s) et 0 second(s)
```

## Afficher des messages

```php
$this->viewMessage('Texte', self::MESSAGE_TYPE_SUCCESS);
```

Types disponibles : `SECTION` (par défaut), `TITLE`, `TEXT`, `NOTE`, `COMMENT`, `CAUTION`, `ERROR`, `SUCCESS`, tous préfixés par `MESSAGE_TYPE_`. `newLine()` saute une ligne.

## Barre de progression

Appelez **`$this->setOutput($output)` avant** `progressStart()`. Sans cela, la barre ne s'affiche pas, sans erreur.

| Méthode | Rôle |
|---------|------|
| `progressStart('nom', $total)` | Démarre une barre |
| `progressAdvance('nom', 1, 'message')` | Avance |
| `progressFinish('nom')` | Termine |

Le nom permet d'avoir plusieurs barres. Donnez un message à chaque avancée : le format par défaut l'affiche.

## Erreurs

Une exception lancée dans `executeCommand()` affiche son message en rouge, et la commande se termine avec le code `1`.

- La ligne « Script end », en vert, s'affiche même après une erreur : fiez-vous au code de sortie, pas à cette ligne.
- Une erreur PHP (`\Error`, comme une `TypeError`) n'est pas interceptée : Symfony l'affiche normalement.

## Arrêt propre

Avec Ctrl+C ou un arrêt du conteneur (`SIGINT`, `SIGTERM`), la commande **ne s'arrête pas toute seule**. Elle passe `$this->commandeStop` à `true`, et c'est à votre boucle de le vérifier, comme dans l'exemple. L'élément en cours est ainsi terminé avant l'arrêt.

Sans cette vérification, la commande continue jusqu'au bout malgré Ctrl+C.

Pour libérer une ressource, redéfinissez `executeStopCommand()` : elle est appelée à l'arrêt demandé, et après une exception. L'extension PHP `pcntl` est nécessaire pour les signaux.

## Événements

Deux événements entourent chaque commande : `austral.event.console.execute.before` et `austral.event.console.execute.after`. Le second n'est pas émis après une erreur.

Ils demandent que la commande reçoive le dispatcher :

```yaml
# config/services.yaml
services:
    App\Command\ImportArticlesCommand:
        calls:
            - [ setEventDispatcher, [ '@event_dispatcher' ] ]
```

Sans cette ligne, la commande fonctionne normalement, sans émettre ces événements.
