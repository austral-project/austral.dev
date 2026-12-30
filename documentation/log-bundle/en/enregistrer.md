# Save an error

[Contents](README.md)

Use the logger of Symfony: there is nothing specific to the bundle to learn.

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

- **Give the exception in `exception`**: the error then keeps its class, its file, its line and the path in the code.
- An error that is caught without being reported to the logger is seen by nobody.

## How the errors are grouped

| Report | Grouped by |
|-------------|--------------|
| With an exception | Class, file, line and message |
| Without an exception | Channel and message |

The values of the message are ignored: numbers, texts in quotation marks, identifiers, email addresses. `User 12 not found` and `User 13 not found` are therefore the same error. The list shows the first message; each occurrence keeps its own.

Without an exception, put the values in the context, not in the message:

```php
$logger->error('Stock {name} empty', ['name' => $name]);   // one error
$logger->error("Stock $name empty");                       // one error per name
```

> Changing the file can move the line of the exception: the error then becomes a new error.

## What an occurrence keeps

- the address, the method and the route of the page;
- the headers of the request;
- the identifier of the signed-in user, if it is an Austral entity;
- the context given to the logger;
- the path in the code, previous exceptions included, **without the arguments** of the functions;
- the environment, the versions of PHP and Symfony.

The content sent by a form is never kept.

The last 50 occurrences of each error are kept (`occurrences_limit`).

## Sensitive data

The value is replaced with `***` when the name of its key contains, for example: `password`, `pwd`, `secret`, `token`, `authorization`, `cookie`, `session`, `csrf`, `api_key`, `credential`, `signature`, `iban`, `card_number`.

```php
$logger->error('Payment refused', ['order' => 42, 'card_number' => $number]);
// card_number : ***
```

This applies to the context, the headers and the address of the page. The parameters of the other addresses, such as the one of the previous page (`Referer`), follow the same rule.

> **Not masked:**
>
> - the text of the messages: never write a secret there;
> - a token placed in the path of the address, such as `/password/abc123`. Prefer a parameter: `/password?token=abc123`.

The occurrences contain personal data: visited addresses, user identifier, browser. Take it into account for how long you keep them (GDPR).

An object given in the context is replaced with the name of its class. A text is cut at 2,000 characters.
