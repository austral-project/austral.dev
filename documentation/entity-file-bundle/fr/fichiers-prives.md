# Les fichiers privés

[Sommaire](README.md)

Un fichier public est lisible par toute personne qui connaît son adresse. Pour une facture, un contrat ou une pièce d'identité, rendez le champ **privé** : le fichier est rangé hors de `public/`, et le bundle vérifie les droits à chaque demande.

## Rendre un champ privé

Dans la règle, pour tous les champs qui la suivent :

```yaml
austral_entity_file:
    uploads:
        contract:
            size:       { max: '10M' }
            mimeTypes:  [ application/pdf ]
            visibility: private
```

Ou sur un seul champ. L'attribut l'emporte sur la règle :

```php
#[AustralFile\UploadParameters(configName: 'default_file', visibility: 'private')]
```

Les templates ne changent pas : `image()` et `download()` donnent les mêmes adresses.

Si le champ contient déjà des fichiers, [déplacez-les](#changer-la-visibilité-dun-champ).

## Qui peut lire le fichier

| Visiteur | Réponse par défaut |
|----------|--------------------|
| Non connecté | Page de connexion |
| Connecté, sans le rôle | 403 |
| Connecté avec `ROLE_ADMIN_ACCESS` | Le fichier |

Le rôle se change avec `private.access_role`. La hiérarchie des rôles est respectée.

> Sans SecurityBundle, tous les fichiers privés sont refusés.

### Ouvrir l'accès à d'autres personnes

Écrivez un voter sur l'attribut `AUSTRAL_FILE_ACCESS`. Celui-ci ouvre le document d'une photo à tout utilisateur connecté :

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

Avec l'autoconfiguration de Symfony, il n'y a rien à déclarer. Votre voter **s'ajoute** à celui du bundle : l'administrateur garde son accès.

Le voter reçoit un objet `PrivateFile` :

| Propriété | Contenu |
|-----------|---------|
| `object` | L'entité |
| `fieldname` | Le champ demandé |
| `fieldFileMapping` | Les réglages du champ |
| `type`, `mode`, `width`, `height` | La miniature demandée, `null` pour un téléchargement |

`isDownload()` indique si le fichier d'origine est demandé.

> Avec la stratégie par défaut de Symfony (`affirmative`), un seul accord suffit : un voter qui répond non ne bloque pas les autres.

## Le firewall

Un firewall doit couvrir `/thumbnail` et `/download`, et reconnaître l'utilisateur déjà connecté. Si l'administration a son propre firewall, donnez le même `context` aux deux :

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            pattern:    ^%austral_admin.path%
            context:    austral
            # ...
        main:
            pattern:    ^/              # couvre /thumbnail et /download
            context:    austral
            lazy:       true
            # ...
```

| Symptôme | Cause |
|----------|-------|
| Erreur 500 au lieu de la page de connexion | Aucun firewall ne couvre ces adresses |
| Un administrateur connecté est renvoyé à la connexion | Les deux firewalls n'ont pas le même `context` |

## En production, avec nginx

Par défaut, PHP lit et envoie le fichier. Il est plus léger de laisser nginx le faire, après la vérification des droits.

1. Ajoutez cet emplacement. `internal` interdit l'accès direct :

   ```nginx
   location /protected-uploads/ {
       internal;
       alias /var/www/html/storage/;
       add_header X-Content-Type-Options nosniff always;
       add_header Cache-Control "private, no-cache" always;
       add_header Content-Security-Policy "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox" always;
   }
   ```

2. Ensuite seulement, activez l'option :

   ```yaml
   when@prod:
       austral_entity_file:
           private:
               x_accel_redirect:
                   enabled: true
   ```

Si l'option est active sans l'emplacement nginx, les fichiers privés ne s'affichent plus.

## Le dossier privé

```
storage/
├── uploads/<entité>/<champ>/          fichiers et recadrages
└── thumbnail/<entité>/<id>/<champ>/   miniatures
```

Il se change avec `private.path`. Un dossier placé dans `public/` est refusé avec une erreur, liens symboliques compris. Avec Docker, gardez-le dans un volume.

## Changer la visibilité d'un champ

Modifier la configuration ne déplace pas les fichiers. Tant qu'ils restent au mauvais endroit, ils sont introuvables. Pire, un fichier devenu privé reste lisible dans `public/`.

```bash
php bin/console austral:entity-file:visibility --dry-run        # montre ce qui sera déplacé
php bin/console austral:entity-file:visibility                  # tous les champs
php bin/console austral:entity-file:visibility photo document   # une entité, un champ
```

L'entité se donne par son nom court (`photo`) ou par sa classe (`"App\Entity\Photo"`).

- Un fichier déjà présent à l'arrivée n'est pas remplacé. La commande le signale et se termine en erreur : comparez les deux à la main.
- Un champ qui a un attribut `Path` est ignoré.

## Réponses du serveur

| Situation | Champ public | Champ privé |
|-----------|--------------|-------------|
| Entité ou fichier introuvable | 404 | Comme un refus. 404 seulement pour qui a `access_role` |
| Cache du navigateur | Miniature : un an | `private, no-cache` |
| Lecture depuis un autre site (CORS) | Miniatures seulement | Jamais |

Un identifiant inconnu et un refus donnent la même réponse : on ne peut pas deviner quels documents existent.

Le chemin d'un fichier privé n'est jamais donné aux templates.

## Fichier montré par un autre objet

> Cette partie s'adresse aux auteurs de bundles et de voters avancés.

Le fichier d'un bloc de contenu appartient au bloc, mais c'est la page qui le montre, et c'est elle qui est protégée ou non. L'événement `FileOwnerEvent` (`austral.entity_file.file_owner`) sert à retrouver cette page. entity-file-bundle le définit sans l'émettre : seo-bundle l'émet, content-block-bundle y répond.

Pour vos propres entités, répondez avec un listener :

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

`addOwner($objet, true)` déclare un propriétaire public. S'il n'a pas d'adresse à lui, ses fichiers sont ouverts à tous.
