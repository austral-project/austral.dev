# Send an email

[Contents](README.md)

```php
use Austral\EmailBundle\Model\TemplateEmail;
use Austral\EmailBundle\Services\EmailSender;

public function __construct(private readonly EmailSender $emailSender)
{
}

$sent = $this->emailSender->send(
  TemplateEmail::create('recipe-published')
    ->language('fr')
    ->object($recipe)
    ->vars(['name' => $name, 'email' => $email])
    ->attach($pdfPath, 'recipe.pdf'),
);
```

Create one `TemplateEmail` per email. Everything is optional, except the keyname.

| Method | Role |
|---------|------|
| `language($language)` | [Language](modeles.md#the-languages) of the email |
| `object($entity)` | Austral entity linked to the email |
| `vars($values, $prefix)` | Text values |
| `htmlVars($values, $prefix)` | Pieces of HTML written by the code |
| `secretVars($values, $prefix)` | Values that must not be kept |
| `attach($path, $name, $mimeType)` | An attachment, once per file |

`vars()`, `htmlVars()` and `secretVars()` can be called several times: the values add up. The prefix is put before the names: `vars(['name' => 'Jane'], 'author.')` gives `%author.name%`.

## The values

They become text as soon as they are given:

| Value | Text |
|--------|-------|
| `'Jane'`, `12`, `4.5` | `Jane`, `12`, `4.5` |
| `true`, `false` | `1`, empty |
| Object with `__toString()` | Its text |
| Date | `2026-01-02 03:04` |
| List: `['salt', 'pepper']` | `salt, pepper` |
| Array with keys: `['author' => ['name' => 'Jane']]` | `%author.name%` is `Jane` |
| Another object, `null` | Empty |

Put the dates and the numbers in the format of the language yourself.

## The entity of the email

`object()` links the email to an Austral entity. Its class and its identifier are kept in the history.

For it to give variables too, it chooses which ones with `EmailVarsInterface`:

```php
use Austral\EmailBundle\Entity\Interfaces\EmailVarsInterface;
use Austral\EntityBundle\Entity\Entity;

class Recipe extends Entity implements EmailVarsInterface
{
  public function getEmailVars(): array
  {
    return [
      'title' => $this->title,
      'author' => ['name' => $this->author->getName(), 'email' => $this->author->getEmail()],
    ];
  }
}
```

The template uses `%object.title%`, `%object.author.name%` and `%object.author.email%`. Without the interface, the entity gives no variable.

The entity is read again in the database by the worker and when the email is sent again: save it before you send.

## HTML

`htmlVars()` receives the HTML that your code makes, such as a table of ingredients:

```php
$this->emailSender->send(
  TemplateEmail::create('recipe-published')
    ->vars(['name' => $name, 'email' => $email])
    ->htmlVars(['ingredients' => $this->twig->render('email/_ingredients.html.twig', ['recipe' => $recipe])]),
);
```

The template contains `%ingredients%`. These values are only replaced in the content, not in the subject nor the addresses.

> `htmlVars()` escapes nothing. Never put a value typed by a visitor in it directly. A Twig template, as here, escapes the values it shows.

## A password, a token, a secret link

```php
$this->emailSender->send(
  TemplateEmail::create('password-reset')
    ->vars(['email' => $user->getEmail()])
    ->secretVars(['reset_url' => $resetUrl]),
);
```

In the template, `%reset_url%` is written like the others. The difference:

- the value is written neither in the history, nor in the error messages, which show `•••`;
- the email is sent right away, without going through a queue, even if your project queues the emails of Symfony Mailer;
- the email cannot be sent again from the history.

This email is handed directly to the transport of Symfony Mailer. The events of the mailer are dispatched as usual, but a decorator of the `mailer` service is not called.

## The attachments

```php
->attach('/srv/files/recipe-12.pdf', 'recipe.pdf')
->attach(new EmailAttachmentFile('/srv/files/photo.jpg', 'photo.jpg', 'image/jpeg'))
```

By default, the name is the one of the file and the type is guessed. `EmailAttachmentFile` is in `Austral\EmailBundle\Model`.

If a file is missing or cannot be read, the email **is not sent**: `send()` returns `false`, and the name of the file is in the history and in the logs.

> With a worker in another container, the file must be in a shared folder, and exist until the sending. As the email is already queued, `send()` has returned `true`: the error can be read in the history.

## The result

| `send()` | Meaning |
|----------|------|
| `true` | Email handed to Symfony Mailer, or queued |
| `false` | Nothing was sent: see [An email is not sent](README.md#an-email-is-not-sent) |

`send()` does not throw an exception. Only `TemplateEmail::create()` throws one, if the keyname is empty or longer than 255 characters.

`true` does not say that the recipient has received the email.

> `send()` saves the history with `flush()`. Your other pending Doctrine changes are saved at the same time. Call it after your own save.

## Choose the sending mode

```php
$this->emailSender->send($email, async: false);   // right away
$this->emailSender->send($email, async: true);    // in the background, if a worker is running
```

Without `async`, it is `austral_email.async` that decides. See [Send in the background](arriere-plan.md).

The third argument, `ignoreDisabled: true`, sends even a disabled template. It is used for the test sending of the back office.

## Limits

- The email only has an HTML version, without a text version. Only the [system emails](emails-systeme.md) have one.
- Each sending makes a single email: all the recipients of the template see each other. To write to several people separately, call `send()` for each one.
