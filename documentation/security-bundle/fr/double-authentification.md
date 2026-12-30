# Double authentification

[Sommaire](README.md)

Après le mot de passe ou le lien de connexion, l'utilisateur donne un code. Il choisit une méthode, jamais les deux :

| Méthode | Code |
|---------|------|
| `totp` | 6 chiffres donnés par une application (Google Authenticator, Bitwarden…) |
| `email` | 6 chiffres reçus par email |

Il reçoit aussi des **codes de secours**, montrés une seule fois. Chacun remplace un code, une fois.

Les étapes de la connexion viennent de [scheb/2fa-bundle](https://github.com/scheb/2fa), installé avec le bundle.

## L'activer

### 1. Le bundle

```php
// config/bundles.php
Scheb\TwoFactorBundle\SchebTwoFactorBundle::class => ['all' => true],
```

### 2. La clé

```bash
openssl rand -base64 32
```

Placez le résultat dans `AUSTRAL_TWO_FACTOR_KEY`, dans `.env.local` ou dans les secrets du serveur, **jamais dans le dépôt**. Gardez-en une copie sûre : [la perdre](#clé-perdue-ou-changée) bloque des comptes. `APP_SECRET` doit aussi être défini.

### 3. La configuration

```yaml
# config/packages/austral_security.yaml
austral_security:
    two_factor:
        issuer: Mes recettes        # nom affiché dans l'application
        encryption_key: '%env(default::AUSTRAL_TWO_FACTOR_KEY)%'
```

Les autres réglages sont dans la [référence](reference.md#configuration-complète).

### 4. Le firewall

Pour l'administration, suivez [cette partie](administration.md#double-authentification). Pour votre propre firewall :

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            # ...
            two_factor:
                auth_form_path: 2fa_login
                check_path: 2fa_login_check
                default_target_path: app_account
                enable_csrf: true
            remember_me:
                # ...
                signature_properties: [ password, isActive, trustedTokenVersion ]

    access_control:
        - { path: ^/2fa, roles: IS_AUTHENTICATED_2FA_IN_PROGRESS }   # en premier
        # ...
```

```yaml
# config/routes/scheb_2fa.yaml
2fa_login:
    path: /2fa
    controller: 'scheb_two_factor.form_controller::form'
2fa_login_check:
    path: /2fa_check
```

La page affichée est celle de scheb/2fa-bundle. Pour la changer, créez `templates/bundles/SchebTwoFactorBundle/Authentication/form.html.twig`.

`trustedTokenVersion` annule les cookies « Rester connecté » quand la méthode change.

> Chaque entrée compte. Si deux firewalls partagent le même `context` et qu'un seul demande le code, l'autre permet de le contourner.

### 5. L'envoi des codes par email

La méthode `email` n'est proposée que si un listener envoie les codes :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\SecurityBundle\Event\SecurityEvents;
use Austral\SecurityBundle\Event\TwoFactorEmailCodeRequestedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[AsEventListener(SecurityEvents::TWO_FACTOR_EMAIL_CODE_REQUESTED)]
final class TwoFactorMailListener
{
  public function __construct(private readonly MailerInterface $mailer)
  {
  }

  public function __invoke(TwoFactorEmailCodeRequestedEvent $event): void
  {
    $this->mailer->send(new Email()
      ->from('recettes@example.com')
      ->to($event->getUser()->getEmail())
      ->subject('Votre code de connexion')
      ->text("Code : {$event->getCode()}, valable jusqu'à {$event->getExpiresAt()->format('H:i')}"));
  }
}
```

Sans envoi d'emails, limitez-vous à l'application : `methods: [ totp ]`.

## Laisser l'utilisateur choisir sa méthode

admin-bundle a cette page. Ailleurs, écrivez-la avec `TwoFactorManager` :

```php
// 1. Démarrer
$setup = $this->twoFactor->startTotp($user); // $setup->uri : contenu du QR code, $setup->secret : clé à recopier
// ou
$this->twoFactor->startEmail($user);         // envoie un premier code

// 2. Confirmer avec le premier code
try
{
  $recoveryCodes = $this->twoFactor->confirm($user, TwoFactorManager::METHOD_TOTP, $code);
}
catch (InvalidTwoFactorCodeException)
{
  // code faux, expiré ou déjà utilisé
}
catch (TooManyTwoFactorAttemptsException $exception)
{
  // trop d'essais : attendre jusqu'à $exception->getInterval() secondes
}
```

La méthode n'est active qu'après `confirm()`. Elle remplace alors la précédente. Affichez `$recoveryCodes` tout de suite : ils ne pourront plus être relus.

> - **Demandez le mot de passe actuel** avant `startTotp()`, `startEmail()`, `regenerateRecoveryCodes()` et `disable()`. Le service ne le fait pas.
> - Créez l'image du QR code sur votre serveur ou dans la page. Ne l'envoyez pas à un service extérieur : elle contient le secret.
> - Les autres sessions du compte se ferment quand la méthode change.

Toutes les méthodes sont dans la [référence](reference.md#twofactormanager).

## La rendre obligatoire

```yaml
austral_security:
    two_factor:
        required_roles: [ ROLE_ADMIN_ACCESS ]
```

La hiérarchie des rôles est prise en compte. L'utilisateur ne peut plus désactiver sa méthode. Une [passkey](passkeys.md#avec-la-double-authentification-obligatoire) suffit aussi : il n'a alors pas de méthode à choisir.

> **Cette option ne bloque pas à elle seule un compte sans méthode.** admin-bundle le redirige vers « Mon compte ». Sur un autre firewall, testez `isSetupRequired($user)`, par exemple dans un listener de `kernel.request`, et redirigez vers votre page de choix.

## Limites d'essais et appareils de confiance

- 5 codes en 15 minutes par compte, toutes sessions confondues. Un code accepté remet le compteur à zéro.
- Un code ne sert qu'une fois. Un nouveau code par email attend 60 secondes.
- « Appareil de confiance » évite le code pendant 30 jours.
- Un nouveau mot de passe **garde** les appareils de confiance. Appelez `forgetTrustedDevices($user)` pour les oublier, après avoir enregistré le compte.

Pour changer la durée d'un appareil de confiance, en secondes :

```yaml
# config/packages/scheb_2fa.yaml
scheb_two_factor:
    trusted_device:
        lifetime: 604800
```

## Téléphone perdu

L'utilisateur se connecte avec un code de secours. S'il n'en a plus, vérifiez son identité, puis :

```bash
php bin/console austral:security:two-factor --email=jane@example.com           # état
php bin/console austral:security:two-factor --email=jane@example.com --reset   # retire la méthode
```

`--reset` retire aussi les codes de secours et les appareils de confiance, et ferme ses sessions.

## Clé perdue ou changée

La clé chiffre les secrets des applications et sert aux empreintes des codes. Il n'y a ni clé de remplacement ni nouveau chiffrement automatique.

| Situation | Conséquence |
|-----------|-------------|
| Clé absente ou mal écrite | Les comptes avec une méthode ne peuvent plus se connecter. L'erreur est dans les logs, au niveau `critical` |
| Nouvelle clé, méthode `totp` | Connexion impossible. Lancez `--reset` pour chacun de ces comptes |
| Nouvelle clé, méthode `email` | La connexion marche. Les codes de secours sont à recréer |

## À savoir

La méthode `email` et le [lien de connexion](liens-par-email.md#lien-de-connexion) passent par la même boîte mail : qui la lit franchit les deux étapes. Pour les comptes sensibles, gardez `methods: [ totp ]` ou n'activez pas le lien.

Retirer une méthode de `methods` empêche de la choisir, mais ceux qui l'ont déjà la gardent. Seuls les comptes dont un rôle est dans `required_roles` doivent en choisir une autre.
