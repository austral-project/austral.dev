# log-bundle

`austral/log-bundle` enregistre les erreurs de votre site en base, les regroupe et permet de les suivre jusqu'à leur correction. Il compte aussi les envois de formulaires refusés par l'anti-spam.

Pour savoir **qui a modifié quoi** dans l'administration, voyez plutôt [activity-bundle](../../activity-bundle/fr/README.md).

Une page qui plante 300 fois donne **une** erreur avec un compteur, pas 300 lignes dans un fichier.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, ce qui est enregistré |
| [Suivre les erreurs](suivre.md) | Tous | Statuts, administration, purge, rapport par e-mail |
| [Les envois refusés](antispam.md) | Projets avec form-bundle | Compter ce que l'anti-spam arrête |
| [Enregistrer une erreur](enregistrer.md) | Développeurs | Le logger, regroupement, contexte, données masquées |
| [Référence](reference.md) | Tous | Configuration, services, événements, tables |

## Prérequis

- PHP 8.4 ou plus
- Symfony 7.4, avec MonologBundle
- Doctrine ORM 3, avec [entity-bundle](../../entity-bundle/fr/README.md)

## Installation

```bash
composer require austral/log-bundle
```

Avec les recettes Austral, Symfony Flex déclare le bundle, crée la configuration et les entités. Créez ensuite les tables :

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

C'est tout : les erreurs sont enregistrées dès maintenant. Il n'y a rien à ajouter dans `config/packages/monolog.yaml`.

<details>
<summary>Sans les recettes</summary>

Déclarez le bundle dans `config/bundles.php` :

```php
return [
    // ...
    Austral\LogBundle\AustralLogBundle::class => ['all' => true],
];
```

Puis créez les deux entités :

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\LogBundle;

use Austral\LogBundle\Entity\ErrorLog as BaseErrorLog;
use Austral\LogBundle\Repository\ErrorLogRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_log_error')]
#[ORM\Index(name: 'austral_log_error_status', columns: ['status'])]
#[ORM\Index(name: 'austral_log_error_last_seen', columns: ['last_seen'])]
#[ORM\Entity(repositoryClass: ErrorLogRepository::class)]
class ErrorLog extends BaseErrorLog
{
}
```

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\LogBundle;

use Austral\LogBundle\Entity\ErrorOccurrence as BaseErrorOccurrence;
use Austral\LogBundle\Repository\ErrorOccurrenceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_log_error_occurrence')]
#[ORM\Entity(repositoryClass: ErrorOccurrenceRepository::class)]
class ErrorOccurrence extends BaseErrorOccurrence
{
}
```

La troisième entité, `AntispamRejection`, est facultative : voir [Les envois refusés](antispam.md#lactiver).

</details>

## Ce qui est enregistré

| Origine | Enregistré |
|---------|------------|
| Page qui plante (erreurs 500 et suivantes) | Oui |
| Commande qui plante | Oui |
| Message Messenger en échec | Oui, après le dernier essai |
| `$logger->error()` dans votre code | Oui |
| `$logger->warning()` et en dessous | Non |
| Page introuvable, accès refusé (erreurs 4xx) | Non, sauf demande |

Les fichiers de log de Symfony ne changent pas : le bundle s'ajoute à eux.

Pour enregistrer aussi certaines erreurs 4xx :

```yaml
# config/packages/austral_log.yaml
austral_log:
    capture_client_errors: [403]
```

> Évitez `404` sur un site public : les robots essaient sans cesse des adresses qui n'existent pas.

## À prévoir en production

| Commande | Quand | Effet |
|----------|-------|-------|
| `austral:log:purge` | Chaque jour | [Supprime les vieilles erreurs réglées](suivre.md#la-purge), et les vieux [envois refusés](antispam.md#configuration) |
| `austral:log:report` | Chaque heure, si le rapport est activé | [Envoie les nouvelles erreurs](suivre.md#le-rapport-par-e-mail) |

## Et si la base ne répond plus ?

L'enregistrement ne fait jamais planter le site. Si la base est en panne, l'erreur reste dans les fichiers de log, et le bundle n'insiste pas jusqu'à la requête suivante.

Une erreur survenue pendant une transaction annulée est bien gardée : elle est écrite par une connexion à part. Ne supprimez donc pas les fichiers de log : ils restent votre filet de sécurité.

## Place dans Austral

```
contracts  ←  tools-bundle, entity-bundle  ←  log-bundle  ←  admin-bundle (facultatif)
```
