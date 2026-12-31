# Les envois refusés

[Sommaire](README.md)

L'[anti-spam de form-bundle](../../form-bundle/fr/antispam.md) refuse les envois des robots. log-bundle les compte, pour savoir quels formulaires sont visés et si la protection est bien réglée.

## Ce qui est enregistré

Une ligne par **formulaire, contrôle, adresse IP masquée et jour**, avec le nombre d'envois et l'heure du premier et du dernier. Cent envois du même robot dans la journée donnent une ligne.

Le contenu envoyé n'est jamais gardé, ni l'adresse IP entière.

## L'activer

Il faut form-bundle et l'entité `AntispamRejection`. La recette Austral la crée ; sinon, écrivez-la :

```php
<?php

declare(strict_types=1);

namespace App\Entity\Austral\LogBundle;

use Austral\LogBundle\Entity\AntispamRejection as BaseAntispamRejection;
use Austral\LogBundle\Repository\AntispamRejectionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Table(name: 'austral_log_antispam_rejection')]
#[ORM\Index(name: 'austral_log_antispam_rejection_day', columns: ['day'])]
#[ORM\Index(name: 'austral_log_antispam_rejection_last_seen', columns: ['last_seen'])]
#[ORM\Entity(repositoryClass: AntispamRejectionRepository::class)]
class AntispamRejection extends BaseAntispamRejection
{
}
```

Créez ensuite la table avec une migration. Sans cette entité, rien n'est compté, et les formulaires restent protégés.

## Dans l'administration

Le menu **Journal › Rejets anti-spam** est ajouté tout seul : la liste, le dernier refus en premier, avec un filtre par contrôle et par date, et une recherche par formulaire ou adresse IP.

| Action | Rôle |
|--------|------|
| Voir le menu | `ROLE_LOG` |
| Liste | `ROLE_LOG_ANTISPAM` |
| Supprimer, tout supprimer | `ROLE_LOG_ANTISPAM_DELETE`, `ROLE_LOG_ANTISPAM_TRUNCATE` |
| Exporter | `ROLE_LOG_ANTISPAM_DOWNLOAD` |

`php bin/console austral:admin:roles` crée ces rôles.

### Lire la liste

| Vous voyez | Cela veut dire |
|------------|----------------|
| Beaucoup de « Champ piège » ou de « Preuve de travail » | Des robots, bien arrêtés |
| Des « Trop d'envois » venus de nombreuses adresses | La limite est peut-être trop basse |
| Une seule adresse IP pour tout le monde | `framework.trusted_proxies` manque |
| Des « Jeton du formulaire » réguliers | Une page est gardée en cache trop longtemps |

## Configuration

```yaml
# config/packages/austral_log.yaml
austral_log:
    antispam:
        enabled: true
        retention_days: 30
        layers: []
        excluded_forms: []
```

| Clé | Rôle |
|-----|------|
| `enabled` | `false` : rien n'est compté, et le menu disparaît |
| `retention_days` | Jours gardés. `0` : pas de purge |
| `layers` | Contrôles à compter, tous si la liste est vide : `honeypot`, `token`, `delay`, `rate_limit`, `content`, `challenge` |
| `excluded_forms` | Noms des formulaires à ne pas compter |

La commande `austral:log:purge`, à lancer [chaque jour](suivre.md#la-purge), supprime aussi les lignes trop vieilles. Ses options `--days` et `--status` ne concernent que les erreurs.
