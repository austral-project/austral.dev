# Enregistrer une erreur

[Sommaire](README.md)

Servez-vous du logger de Symfony : il n'y a rien de propre au bundle à apprendre.

```php
<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Log\LoggerInterface;

final class StockImporter
{
  public function __construct(private readonly LoggerInterface $logger)
  {
  }

  /**
   * @param list<array{reference: string, quantity: string}> $rows
   */
  public function import(array $rows): int
  {
    $imported = 0;
    foreach ($rows as $row)
    {
      try
      {
        $this->importRow($row);
        ++$imported;
      }
      catch (\InvalidArgumentException $exception)
      {
        $this->logger->error('Product {reference} is not imported.', [
          'reference' => $row['reference'],
          'exception' => $exception,
        ]);
      }
    }

    return $imported;
  }

  /**
   * @param array{reference: string, quantity: string} $row
   */
  private function importRow(array $row): void
  {
    if (!ctype_digit($row['quantity']))
    {
      throw new \InvalidArgumentException("The quantity \"{$row['quantity']}\" is not a number.");
    }
  }
}
```

- **Donnez l'exception dans `exception`** : l'erreur garde alors sa classe, son fichier, sa ligne et le chemin dans le code.
- Une erreur attrapée sans être signalée au logger n'est vue par personne.

## Comment les erreurs sont regroupées

| Signalement | Regroupé par |
|-------------|--------------|
| Avec une exception | Classe, fichier, ligne et message |
| Sans exception | Canal et message |

Les valeurs du message sont ignorées : nombres, textes entre guillemets, identifiants, adresses e-mail. `User 12 not found` et `User 13 not found` sont donc la même erreur. La liste montre le premier message ; chaque occurrence garde le sien.

Sans exception, mettez les valeurs dans le contexte, pas dans le message :

```php
$logger->error('Stock {name} vide', ['name' => $name]);   // une erreur
$logger->error("Stock $name vide");                       // une erreur par nom
```

> Modifier le fichier peut déplacer la ligne de l'exception : l'erreur devient alors une nouvelle erreur.

## Ce que garde une occurrence

- l'adresse, la méthode et la route de la page ;
- les en-têtes de la requête ;
- l'identifiant de l'utilisateur connecté, si c'est une entité Austral ;
- le contexte donné au logger ;
- le chemin dans le code, exceptions précédentes comprises, **sans les arguments** des fonctions ;
- l'environnement, les versions de PHP et de Symfony.

Le contenu envoyé par un formulaire n'est jamais gardé.

Les 50 dernières occurrences de chaque erreur sont gardées (`occurrences_limit`).

## Données sensibles

La valeur est remplacée par `***` quand le nom de sa clé contient, par exemple : `password`, `pwd`, `secret`, `token`, `authorization`, `cookie`, `session`, `csrf`, `api_key`, `credential`, `signature`, `iban`, `card_number`.

```php
$logger->error('Paiement refusé', ['order' => 42, 'card_number' => $number]);
// card_number : ***
```

Cela vaut pour le contexte, les en-têtes et l'adresse de la page. Les paramètres des autres adresses, comme celle de la page précédente (`Referer`), suivent la même règle.

> **Ne sont pas masqués :**
>
> - le texte des messages : n'y écrivez jamais un secret ;
> - un jeton placé dans le chemin de l'adresse, comme `/mot-de-passe/abc123`. Préférez un paramètre : `/mot-de-passe?token=abc123`.

Les occurrences contiennent des données personnelles : adresses visitées, identifiant d'utilisateur, navigateur. Tenez-en compte pour la durée de conservation (RGPD).

Un objet donné dans le contexte est remplacé par le nom de sa classe. Un texte est coupé à 2 000 caractères.
