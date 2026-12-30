# Mot de passe oublié et lien de connexion

[Sommaire](README.md)

| | Mot de passe oublié | Lien de connexion |
|---|---------------------|-------------------|
| Effet | Permet de choisir un nouveau mot de passe | Connecte sans mot de passe |
| Service | `PasswordResetManager` | `LoginLinkRequester` |
| Réglages | `austral_security.password_reset` | `login_link` du firewall |
| Durée par défaut | 1 heure | 10 minutes (Symfony) |

Dans les deux cas, le bundle crée le lien et émet un événement. **Votre projet fournit les pages et envoie l'email.** Pour l'administration, admin-bundle fait les deux : voir [Dans l'administration](administration.md#connexion-et-emails).

Les exemples de cette page demandent `symfony/mailer` et `symfony/rate-limiter`.

## Envoyer les emails

Un seul listener suffit :

```php
<?php

declare(strict_types=1);

namespace App\EventListener;

use Austral\SecurityBundle\Event\LoginLinkRequestedEvent;
use Austral\SecurityBundle\Event\PasswordResetRequestedEvent;
use Austral\SecurityBundle\Event\SecurityEvents;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class SecurityMailListener
{
  public function __construct(private readonly MailerInterface $mailer)
  {
  }

  #[AsEventListener(SecurityEvents::PASSWORD_RESET_REQUESTED)]
  public function onPasswordReset(PasswordResetRequestedEvent $event): void
  {
    $this->send($event->getUser()->getEmail(), 'Votre nouveau mot de passe', $event->getUrl(), $event->getExpiresAt());
  }

  #[AsEventListener(SecurityEvents::LOGIN_LINK_REQUESTED)]
  public function onLoginLink(LoginLinkRequestedEvent $event): void
  {
    $this->send($event->getUser()->getEmail(), 'Votre lien de connexion', $event->getUrl(), $event->getExpiresAt());
  }

  private function send(string $to, string $subject, string $url, \DateTimeImmutable $expiresAt): void
  {
    $this->mailer->send(new Email()
      ->from('recettes@example.com')
      ->to($to)
      ->subject($subject)
      ->text("Ouvrez ce lien avant {$expiresAt->format('H:i')} :\n{$url}"));
  }
}
```

Rien n'est émis pour un compte inconnu ou désactivé.

> **Envoyez ces emails en arrière-plan.** Sinon, la page répond moins vite, ou échoue si le serveur d'emails est en panne, seulement quand le compte existe : cela le révèle. Avec Messenger :
>
> ```yaml
> # config/packages/messenger.yaml
> framework:
>     messenger:
>         routing:
>             Symfony\Component\Mailer\Messenger\SendEmailMessage: async
> ```
>
> L'exemple suppose un transport `async`. La file d'attente contient alors les liens : protégez-la comme la base.

## Limiter les demandes

Pour chacun des deux liens, le bundle n'en envoie qu'un par minute et par compte. Cette durée se règle avec [`request_interval`](#mot-de-passe-oublié). Ajoutez une limite par adresse IP aux deux pages :

```yaml
# config/packages/rate_limiter.yaml
framework:
    rate_limiter:
        security_mail:
            policy: sliding_window
            limit: 5
            interval: '15 minutes'
```

L'argument `RateLimiterFactoryInterface $securityMailLimiter` des contrôleurs suivants reçoit cette limite.

## Mot de passe oublié

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Austral\SecurityBundle\Exception\InvalidPasswordResetTokenException;
use Austral\SecurityBundle\Password\PasswordResetManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class PasswordController extends AbstractController
{
  private const string PASSWORD_PATTERN = '#^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9]).{8,}$#';

  public function __construct(
    private readonly PasswordResetManager $passwordReset,
    private readonly RateLimiterFactoryInterface $securityMailLimiter,
  ) {
  }

  #[Route('/mot-de-passe/oublie', name: 'app_password_forgot', methods: ['GET', 'POST'])]
  #[IsCsrfTokenValid('password_forgot', methods: ['POST'])]
  public function forgot(Request $request): Response
  {
    $sent = $request->isMethod('POST');
    if ($sent && $this->securityMailLimiter->create($request->getClientIp())->consume()->isAccepted())
    {
      $this->passwordReset->request(
        $request->request->getString('login'),
        fn (string $token): string => $this->generateUrl('app_password_reset', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL),
      );
    }

    return $this->render('security/password-forgot.html.twig', ['sent' => $sent]);
  }

  #[Route('/mot-de-passe/nouveau/{token}', name: 'app_password_reset', methods: ['GET', 'POST'])]
  #[IsCsrfTokenValid('password_reset', methods: ['POST'])]
  public function reset(Request $request, string $token): Response
  {
    if (null === $this->passwordReset->verify($token))
    {
      return $this->page(['valid' => false], Response::HTTP_NOT_FOUND);
    }
    if (!$request->isMethod('POST'))
    {
      return $this->page(['valid' => true]);
    }
    $password = $request->request->getString('password');
    if (!preg_match(self::PASSWORD_PATTERN, $password))
    {
      return $this->page(['valid' => true, 'refused' => true], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
    try
    {
      $this->passwordReset->reset($token, $password);
    }
    catch (InvalidPasswordResetTokenException)
    {
      return $this->page(['valid' => false], Response::HTTP_NOT_FOUND);
    }

    return $this->redirectToRoute('app_login');
  }

  /**
   * @param array<string, bool> $vars
   */
  private function page(array $vars, int $status = Response::HTTP_OK): Response
  {
    $response = $this->render('security/password-reset.html.twig', $vars, new Response(status: $status));
    $response->headers->set('Referrer-Policy', 'no-referrer');

    return $response;
  }
}
```

```twig
{# templates/security/password-forgot.html.twig #}
{% if sent %}
  <p>Si un compte existe, un email vient d'être envoyé.</p>
{% endif %}
<form method="post">
  <label for="login">Email ou identifiant</label>
  <input id="login" name="login" required>
  <input type="hidden" name="_token" value="{{ csrf_token('password_forgot') }}">
  <button type="submit">Recevoir un lien</button>
</form>
```

```twig
{# templates/security/password-reset.html.twig #}
{% if not valid %}
  <p>Ce lien n'est plus valable. <a href="{{ path('app_password_forgot') }}">Demander un nouveau lien</a></p>
{% else %}
  {% if refused|default(false) %}
    <p role="alert">8 caractères au moins, avec une majuscule, une minuscule et un chiffre.</p>
  {% endif %}
  <form method="post">
    <label for="password">Nouveau mot de passe</label>
    <input id="password" name="password" type="password" autocomplete="new-password" required>
    <input type="hidden" name="_token" value="{{ csrf_token('password_reset') }}">
    <button type="submit">Enregistrer</button>
  </form>
{% endif %}
```

| Méthode | Effet |
|---------|-------|
| `request($login, $url)` | Crée le jeton et émet `PASSWORD_RESET_REQUESTED`. `$url` transforme le jeton en adresse |
| `verify($token)` | Renvoie le compte, ou `null` si le lien n'est plus valable |
| `reset($token, $password)` | Change le mot de passe, annule le lien, émet `PASSWORD_RESET` |

- Affichez toujours la même réponse, que le compte existe ou non.
- L'en-tête `Referrer-Policy: no-referrer` évite d'envoyer le jeton à un autre site. Ne chargez pas de script extérieur sur cette page.
- Une nouvelle demande remplace le lien précédent.
- L'utilisateur n'est pas connecté automatiquement, et ses sessions ouvertes se ferment.
- `reset()` refuse un mot de passe vide, mais ne vérifie pas sa force.

Les durées se règlent ainsi :

```yaml
austral_security:
    password_reset:
        lifetime:         1800   # secondes, 60 au minimum
        request_interval: 120    # secondes entre deux liens pour un même compte
```

`request_interval` vaut aussi pour le [lien de connexion](#lien-de-connexion).

Gardez `request_interval` plus court que `lifetime`.

## Lien de connexion

### 1. L'activer dans le firewall

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            # ...
            login_link:
                check_route: app_login_link_check
                signature_properties: [ id, email, password, isActive ]
                lifetime: 600              # secondes
                max_uses: 1
                check_post_only: true
                login_path: app_login      # retour en cas d'échec
                default_target_path: app_account
```

- `signature_properties` : le lien ne marche plus dès qu'une de ces valeurs change.
- `max_uses` : sans cette ligne, le lien sert autant de fois que voulu jusqu'à son expiration.
- `check_post_only` : ouvrir le lien affiche un bouton, et c'est le bouton qui connecte. Sinon, un antivirus qui ouvre les liens des emails utiliserait le lien avant son destinataire.

### 2. Les pages

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Austral\SecurityBundle\LoginLink\LoginLinkRequester;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class LoginLinkController extends AbstractController
{
  private const string FIREWALL = 'main';

  public function __construct(
    private readonly LoginLinkRequester $loginLinks,
    private readonly RateLimiterFactoryInterface $securityMailLimiter,
  ) {
  }

  #[Route('/connexion/lien', name: 'app_login_link', methods: ['GET', 'POST'])]
  #[IsCsrfTokenValid('login_link', methods: ['POST'])]
  public function ask(Request $request): Response
  {
    $sent = $request->isMethod('POST');
    if ($sent && $this->securityMailLimiter->create($request->getClientIp())->consume()->isAccepted())
    {
      $this->loginLinks->request(self::FIREWALL, $request->request->getString('login'), $request);
    }

    return $this->render('security/login-link.html.twig', ['sent' => $sent]);
  }

  #[Route('/connexion/lien/verifier', name: 'app_login_link_check', methods: ['GET', 'POST'])]
  public function check(): Response
  {
    $response = $this->render('security/login-link-check.html.twig');
    $response->headers->set('Referrer-Policy', 'no-referrer');

    return $response;
  }
}
```

```twig
{# templates/security/login-link.html.twig #}
{% if sent %}
  <p>Si un compte existe, un email vient d'être envoyé.</p>
{% endif %}
<form method="post">
  <label for="login">Email ou identifiant</label>
  <input id="login" name="login" required>
  <input type="hidden" name="_token" value="{{ csrf_token('login_link') }}">
  <button type="submit">Recevoir un lien</button>
</form>
```

```twig
{# templates/security/login-link-check.html.twig #}
<form method="post" action="{{ path('app_login_link_check') }}">
  {% for name in ['user', 'expires', 'hash'] %}
    <input type="hidden" name="{{ name }}" value="{{ app.request.query.get(name) }}">
  {% endfor %}
  <button type="submit">Se connecter</button>
</form>
```

Une demande trop rapprochée n'envoie rien, et `request()` ne le dit pas : affichez toujours la même réponse. Le délai est celui de `password_reset.request_interval`. La date du dernier lien est dans le cache `cache.app` de Symfony : avec plusieurs serveurs, utilisez un cache commun, comme Redis.

`request()` lève une `LogicException` si le firewall n'a pas `login_link`. `isEnabled('main')` permet de le savoir avant, pour afficher ou non le lien vers la page.

> Le lien de connexion vaut un mot de passe : quiconque lit la boîte mail peut entrer. Si cela ne convient pas, exigez une [double authentification](double-authentification.md) par application.

## Prévenir après un changement

`SecurityEvents::PASSWORD_RESET` arrive après un changement réussi. Utilisez-le pour écrire à l'utilisateur :

```php
#[AsEventListener(SecurityEvents::PASSWORD_RESET)]
public function onPasswordChanged(PasswordResetEvent $event): void
{
  $this->mailer->send(new Email()
    ->from('recettes@example.com')
    ->to($event->getUser()->getEmail())
    ->subject('Votre mot de passe a changé')
    ->text("Si ce n'est pas vous, contactez-nous."));
}
```

Il arrive une fois le mot de passe enregistré, que le lien vienne de l'administration ou de votre espace membre. Il ne concerne que le lien « mot de passe oublié », pas un changement fait dans un formulaire.

[mcp-bundle](../../mcp-bundle/fr/jetons.md#mot-de-passe-oublié-ou-changé) l'utilise pour couper les accès des IA au compte.
