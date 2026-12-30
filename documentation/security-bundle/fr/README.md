# security-bundle

`austral/security-bundle` gère les utilisateurs d'une application Austral : comptes, rôles, groupes, mot de passe oublié, lien de connexion, double authentification et passkeys.

Il s'appuie sur la sécurité de Symfony : le bundle fournit les entités et les services, votre projet garde son firewall et ses pages. L'administration d'Austral l'utilise, mais il fonctionne aussi sans elle, pour un espace membre par exemple.

## Sommaire

| Page | Pour qui | Contenu |
|------|----------|---------|
| Cette page | Tous | Installation, premier espace membre |
| [Utilisateurs, rôles et groupes](utilisateurs.md) | Tous | Types de comptes, entités du projet, commande |
| [Pare-feu et connexion](connexion.md) | Tous | `security.yaml`, sessions, liste de contrôle avant la mise en production |
| [Mot de passe oublié et lien de connexion](liens-par-email.md) | Tous | Les deux liens envoyés par email |
| [Vérifier les droits](droits.md) | Tous | Rôles, voters, compte root |
| [Double authentification](double-authentification.md) | Tous | Code d'une application ou reçu par email |
| [Passkeys](passkeys.md) | Tous | Se connecter avec son empreinte, son visage ou son appareil |
| [Se connecter avec son téléphone](connexion-par-telephone.md) | Tous | Un QR code, pour un ordinateur sans passkey |
| [Dans l'administration](administration.md) | Projets avec admin-bundle | Gérer les comptes et les groupes, équipes par site ou par langue, droits par objet et partage, « Mon compte » |
| [Référence](reference.md) | Tous | Configuration, services, commandes, événements |

## Prérequis

- PHP 8.4 ou plus, avec les extensions `mbstring` et `sodium`
- Symfony 7.4
- Doctrine ORM 3.7 ou plus, avec DoctrineBundle
- entity-bundle et entity-file-bundle, installés avec le bundle

Cette documentation suppose que vous connaissez le fichier `security.yaml` de Symfony.

## Installation

```bash
composer require austral/security-bundle
```

La recette Symfony Flex d'Austral enregistre le bundle, copie les entités et crée `config/packages/austral_security.yaml`.

### Sans Symfony Flex

1. Déclarez les bundles dans `config/bundles.php` :

   ```php
   return [
       // ...
       Symfony\Bundle\SecurityBundle\SecurityBundle::class => ['all' => true],
       Austral\ToolsBundle\AustralToolsBundle::class => ['all' => true],
       Austral\EntityBundle\AustralEntityBundle::class => ['all' => true],
       Austral\EntityFileBundle\AustralEntityFileBundle::class => ['all' => true],
       Austral\SecurityBundle\AustralSecurityBundle::class => ['all' => true],
   ];
   ```

2. Copiez les entités `User`, `Role` et `Group` dans `src/Entity/Austral/SecurityBundle` :

   ```bash
   mkdir -p src/Entity/Austral/SecurityBundle
   cp vendor/austral/security-bundle/src/Skeleton/Entity/*.php src/Entity/Austral/SecurityBundle/
   ```

3. Ajoutez la partie commune de la sécurité :

   ```yaml
   # config/packages/austral_security.yaml
   security:
       role_hierarchy:
           ROLE_ROOT: [ ROLE_ADMIN_ACCESS, ROLE_USER_ACCESS ]

       password_hashers:
           App\Entity\Austral\SecurityBundle\User: 'auto'

       providers:
           austral_security_user:
               id: austral.security.user_provider
   ```

> La recette règle `two_factor.encryption_key` avec une variable d'environnement. Sans `SchebTwoFactorBundle`, ce réglage n'a pas d'effet : voir [Double authentification](double-authentification.md#lactiver) pour l'activer.

### Créer les tables et le premier compte

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
php bin/console austral:security:user --email=vous@example.com --root --create
```

Le mot de passe est demandé et ne s'affiche pas.

## Premier exemple : un espace membre

Une application de recettes, avec une page `/compte` réservée aux membres.

### 1. Le firewall

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            lazy: true
            provider: austral_security_user
            user_checker: austral.security.user_checker
            form_login:
                login_path: app_login
                check_path: app_login
                default_target_path: app_account
                enable_csrf: true
            logout:
                path: app_logout
                target: app_home

    access_control:
        - { path: ^/compte, roles: ROLE_USER_ACCESS }
```

`app_account` et `app_home` sont les routes de vos pages `/compte` et d'accueil.

Deux services viennent du bundle : `austral_security_user` cherche le compte, `austral.security.user_checker` refuse un compte désactivé.

### 2. La page de connexion

```php
<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class LoginController extends AbstractController
{
  #[Route('/connexion', name: 'app_login', methods: ['GET', 'POST'])]
  public function login(AuthenticationUtils $authenticationUtils): Response
  {
    return $this->render('security/login.html.twig', [
      'last_username' => $authenticationUtils->getLastUsername(),
      'error' => $authenticationUtils->getLastAuthenticationError(),
    ]);
  }

  #[Route('/deconnexion', name: 'app_logout', methods: ['GET'])]
  public function logout(): never
  {
    throw new \LogicException('La déconnexion est faite par le firewall.');
  }
}
```

```twig
{# templates/security/login.html.twig #}
{% if error %}
  <p role="alert">{{ error.messageKey|trans(error.messageData, 'security') }}</p>
{% endif %}

<form method="post" action="{{ path('app_login') }}">
  <label for="username">Email ou identifiant</label>
  <input id="username" name="_username" value="{{ last_username }}" autocomplete="username" required>

  <label for="password">Mot de passe</label>
  <input id="password" name="_password" type="password" autocomplete="current-password" required>

  <input type="hidden" name="_csrf_token" value="{{ csrf_token('authenticate') }}">
  <button type="submit">Se connecter</button>
</form>
```

### 3. Créer un membre

```php
<?php

declare(strict_types=1);

namespace App\Member;

use Austral\SecurityBundle\Entity\Interfaces\UserInterface;
use Austral\SecurityBundle\EntityManager\Interfaces\UserEntityManagerInterface;

final class MemberRegistration
{
  public function __construct(private readonly UserEntityManagerInterface $users)
  {
  }

  public function register(string $email, #[\SensitiveParameter] string $plainPassword): UserInterface
  {
    $user = $this->users->create(['email' => $email, 'username' => $email]);
    $user->setTypeUser(UserInterface::USER_TYPE_USER)
      ->setPlainPassword($plainPassword)
      ->setIsActive(true);
    $this->users->updateUser($user);

    return $user;
  }
}
```

`create()` prépare le compte, `updateUser()` hache le mot de passe et enregistre. Le membre se connecte avec son email ou son identifiant.

> Le bundle ne vérifie ni l'adresse email, ni la force du mot de passe : validez-les avant d'appeler `register()`. Une adresse déjà prise lève une exception à l'enregistrement. Pour afficher un message dans le formulaire, ajoutez la contrainte [`UniqueLogin`](utilisateurs.md#un-login-un-seul-compte).

Avant la mise en production, complétez le firewall et suivez la [liste de contrôle](connexion.md#avant-la-mise-en-production).

## Dans l'administration

Avec admin-bundle, les pages de connexion existent déjà, ainsi que la gestion des administrateurs, des utilisateurs, des groupes et des rôles : voir [Dans l'administration](administration.md).

## Place dans Austral

```
contracts  ←  entity-bundle  ←  entity-file-bundle  ←  security-bundle  ←  admin-bundle, mcp-bundle…
```

Le firewall et les pages n'appartiennent jamais au bundle : ils sont dans admin-bundle ou dans votre projet.
