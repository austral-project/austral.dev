# Private files

[Contents](README.md)

A public file can be read by anyone who knows its address. For an invoice, a contract or an identity document, make the field **private**: the file is stored outside `public/`, and the bundle checks the rights at each request.

## Make a field private

In the rule, for all the fields that follow it:

```yaml
austral_entity_file:
    uploads:
        contract:
            size:       { max: '10M' }
            mimeTypes:  [ application/pdf ]
            visibility: private
```

Or on a single field. The attribute wins over the rule:

```php
#[AustralFile\UploadParameters(configName: 'default_file', visibility: 'private')]
```

The templates do not change: `image()` and `download()` give the same addresses.

If the field already contains files, [move them](#change-the-visibility-of-a-field).

## Who can read the file

| Visitor | Default response |
|----------|--------------------|
| Not signed in | Login page |
| Signed in, without the role | 403 |
| Signed in with `ROLE_ADMIN_ACCESS` | The file |

The role is changed with `private.access_role`. The role hierarchy is respected.

> Without SecurityBundle, all the private files are refused.

### Open the access to other people

Write a voter on the `AUSTRAL_FILE_ACCESS` attribute. This one opens the document of a photo to any signed-in user:

```php
<?php

declare(strict_types=1);

namespace App;

use App\Entity\Photo;
use Austral\EntityFileBundle\Security\PrivateFile;
use Austral\EntityFileBundle\Security\PrivateFileVoter;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, PrivateFile<object>>
 */
final class PhotoFileVoter extends Voter
{
  protected function supports(string $attribute, mixed $subject): bool
  {
    return PrivateFileVoter::ATTRIBUTE === $attribute
      && $subject instanceof PrivateFile
      && $subject->object instanceof Photo
      && 'document' === $subject->fieldname;
  }

  protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
  {
    return \in_array('ROLE_USER', $token->getRoleNames(), true);
  }
}
```

With the autoconfiguration of Symfony, there is nothing to declare. Your voter **is added** to the one of the bundle: the administrator keeps their access.

The voter receives a `PrivateFile` object:

| Property | Content |
|-----------|---------|
| `object` | The entity |
| `fieldname` | The requested field |
| `fieldFileMapping` | The settings of the field |
| `type`, `mode`, `width`, `height` | The requested thumbnail, `null` for a download |

`isDownload()` tells whether the original file is requested.

> With the default strategy of Symfony (`affirmative`), a single approval is enough: a voter that answers no does not block the others.

## The firewall

A firewall must cover `/thumbnail` and `/download`, and recognize the user who is already signed in. If the back office has its own firewall, give the same `context` to both:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            pattern:    ^%austral_admin.path%
            context:    austral
            # ...
        main:
            pattern:    ^/              # covers /thumbnail and /download
            context:    austral
            lazy:       true
            # ...
```

| Symptom | Cause |
|----------|-------|
| 500 error instead of the login page | No firewall covers these addresses |
| A signed-in administrator is sent to the login | The two firewalls do not have the same `context` |

## In production, with nginx

By default, PHP reads and sends the file. It is lighter to let nginx do it, after the rights are checked.

1. Add this location. `internal` forbids direct access:

   ```nginx
   location /protected-uploads/ {
       internal;
       alias /var/www/html/storage/;
       add_header X-Content-Type-Options nosniff always;
       add_header Cache-Control "private, no-cache" always;
       add_header Content-Security-Policy "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox" always;
   }
   ```

2. Only then, enable the option:

   ```yaml
   when@prod:
       austral_entity_file:
           private:
               x_accel_redirect:
                   enabled: true
   ```

If the option is active without the nginx location, the private files are no longer shown.

## The private folder

```
storage/
├── uploads/<entity>/<field>/          files and crops
└── thumbnail/<entity>/<id>/<field>/   thumbnails
```

It is changed with `private.path`. A folder placed in `public/` is refused with an error, symbolic links included. With Docker, keep it in a volume.

## Change the visibility of a field

Changing the configuration does not move the files. As long as they stay in the wrong place, they cannot be found. Worse, a file that became private remains readable in `public/`.

```bash
php bin/console austral:entity-file:visibility --dry-run        # shows what will be moved
php bin/console austral:entity-file:visibility                  # every field
php bin/console austral:entity-file:visibility photo document   # one entity, one field
```

The entity is given by its short name (`photo`) or by its class (`"App\Entity\Photo"`).

- A file already present at the destination is not replaced. The command reports it and ends with an error: compare both by hand.
- A field that has a `Path` attribute is ignored.

## Responses of the server

| Situation | Public field | Private field |
|-----------|--------------|-------------|
| Entity or file not found | 404 | Like a refusal. 404 only for those who have `access_role` |
| Browser cache | Thumbnail: one year | `private, no-cache` |
| Reading from another site (CORS) | Thumbnails only | Never |

An unknown identifier and a refusal give the same response: nobody can guess which documents exist.

The path of a private file is never given to the templates.

## File shown by another object

> This part is for authors of bundles and of advanced voters.

The file of a content block belongs to the block, but it is the page that shows it, and the page is protected or not. The `FileOwnerEvent` event (`austral.entity_file.file_owner`) is used to find this page. entity-file-bundle defines it without dispatching it: seo-bundle dispatches it, content-block-bundle answers it.

For your own entities, answer with a listener:

```php
use App\Entity\Attachment;
use Austral\EntityFileBundle\Event\FileOwnerEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: FileOwnerEvent::NAME)]
final class AttachmentFileOwnerListener
{
  public function __invoke(FileOwnerEvent $event): void
  {
    $object = $event->getPrivateFile()->object;
    if ($object instanceof Attachment && null !== $object->getArticle())
    {
      $event->addOwner($object->getArticle());
    }
  }
}
```

`addOwner($object, true)` declares a public owner. If it has no address of its own, its files are open to everyone.
