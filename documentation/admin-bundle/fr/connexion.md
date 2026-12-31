# La connexion

[Sommaire](README.md)

L'administration fournit les pages de connexion. Le firewall `austral_admin` reste dans votre `security.yaml` : voir l'[installation](README.md#2-le-firewall). Le fonctionnement des comptes, des liens et des codes est décrit dans [security-bundle](../../security-bundle/fr/README.md).

## Les étapes de la connexion

| Ce qui est activé | Page de connexion |
|-------------------|-------------------|
| Le mot de passe, et au plus une autre méthode | L'identifiant et le mot de passe ensemble |
| Au moins deux autres méthodes : [passkey](#passkeys), [téléphone](#se-connecter-avec-son-téléphone), [lien par email](#lien-de-connexion-par-email) | L'identifiant, puis le choix de la méthode, puis le mot de passe si c'est lui |

Vous n'avez rien à régler. Les choix sont les mêmes pour tous les identifiants : la page ne révèle donc ni si un compte existe, ni comment il est protégé. « Mon téléphone » n'est pas proposé sur un téléphone. Sans JavaScript, toutes les étapes sont affichées.

## Les emails

Le mot de passe oublié, le lien de connexion et le code par email ont besoin de `symfony/mailer`, avec son `MAILER_DSN`, et d'un expéditeur :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    mail:
        from:       admin@example.com
        from_name:  Mes recettes
        # layout:   centered      # vide : le gabarit par défaut
```

Si `mailer` n'est pas configuré dans Symfony, le cache ne se construit pas. Sans `from`, aucun email n'est envoyé, et la page ne le dit pas. La page de configuration affiche alors un avertissement.

Ils ont le logo et le nom du site, un bouton et une version texte. Leur mise en page est un [gabarit de design-bundle](../../design-bundle/fr/emails.md). Le logo est celui du [domaine](../../domain-bundle/fr/administration.md#le-logo-des-emails), ou celui de votre configuration.

Avec email-bundle, vous pouvez [changer leurs textes dans l'administration](../../email-bundle/fr/emails-systeme.md), et chaque envoi est noté dans l'historique.

Si l'envoi d'un lien échoue, la page répond comme d'habitude, pour ne pas révéler que le compte existe. L'erreur est dans les logs.

> [Envoyez ces emails en arrière-plan](../../security-bundle/fr/liens-par-email.md#envoyer-les-emails) : sinon, la page répond moins vite quand le compte existe. Pensez aussi à [limiter les demandes](../../security-bundle/fr/liens-par-email.md#limiter-les-demandes).

## Mot de passe oublié

```yaml
austral_admin:
    security:
        password_reset: true
```

Un lien apparaît sur la page de connexion. La réponse est la même que le compte existe ou non. Le lien dure une heure, réglable dans [security-bundle](../../security-bundle/fr/reference.md#configuration-complète) (`austral_security.password_reset.lifetime`). Le nouveau mot de passe a au moins 8 caractères, avec une minuscule, une majuscule et un chiffre.

## Lien de connexion par email

L'option va avec une partie du firewall :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    security:
        login_link: true
```

```yaml
# config/packages/security.yaml
security:
    firewalls:
        austral_admin:
            # ...
            login_link:
                check_route: austral_admin_security_login_link_check
                signature_properties: [ id, email, password, isActive ]
                lifetime: 600
                max_uses: 1
                check_post_only: true
                login_path: austral_admin_security_login
                default_target_path: austral_admin_index
```

Si l'un des deux manque, le cache ne se construit pas. Le lien ouvre une page avec un bouton : un antivirus qui visite les liens d'un email ne l'use donc pas.

## Double authentification

Après le mot de passe, l'utilisateur donne un code. Il choisit entre une application (Google Authenticator, Bitwarden…) et un code par email.

1. Activez le bundle, si Flex ne l'a pas fait :

   ```php
   Scheb\TwoFactorBundle\SchebTwoFactorBundle::class => ['all' => true],
   ```

   Si Flex a créé `config/routes/scheb_2fa.yaml`, supprimez ce fichier : les pages sont celles de l'administration.

2. Créez une clé avec `openssl rand -base64 32`, et mettez-la dans la variable `AUSTRAL_TWO_FACTOR_KEY`, hors du dépôt. Si vous la perdez, chacun doit tout recommencer.

3. Réglez les deux bundles :

   ```yaml
   # config/packages/austral_security.yaml
   austral_security:
       two_factor:
           issuer: Mes recettes
           encryption_key: '%env(default::AUSTRAL_TWO_FACTOR_KEY)%'
           # required_roles: [ ROLE_ADMIN_ACCESS ]   # la rendre obligatoire
   ```

   ```yaml
   # config/packages/austral_admin.yaml
   austral_admin:
       security:
           two_factor: true
   ```

4. Complétez le firewall. La règle `/login/2fa` passe **avant** les autres :

   ```yaml
   # config/packages/security.yaml
   security:
       firewalls:
           austral_admin:
               # ...
               two_factor:
                   auth_form_path: austral_admin_security_two_factor
                   check_path: austral_admin_security_two_factor_check
                   default_target_path: austral_admin_index
                   enable_csrf: true
               remember_me:
                   # ...
                   signature_properties: [ password, isActive, trustedTokenVersion ]

       access_control:
           - { path: '^%austral_admin.path%/login/2fa', roles: IS_AUTHENTICATED_2FA_IN_PROGRESS }
           - { path: '^%austral_admin.path%/(login|logout|password)', roles: PUBLIC_ACCESS }
           - { path: '^%austral_admin.path%', roles: ROLE_ADMIN_ACCESS }
   ```

Les essais, les appareils de confiance et la perte de la clé sont expliqués dans [Double authentification](../../security-bundle/fr/double-authentification.md).

Chacun l'active ensuite dans « Mon compte » et reçoit des codes de récupération, affichés une seule fois. Avec `required_roles`, un utilisateur sans protection est renvoyé vers « Mon compte ». Une fenêtre qu'il ne peut pas fermer lui explique pourquoi et le guide : il choisit l'application, l'email ou une [passkey](#passkeys).

Une fois une méthode activée, « Mon compte » n'en montre que l'état. « Modifier » ouvre une fenêtre pour changer de méthode ou de téléphone, créer de nouveaux codes de récupération ou tout désactiver, avec le mot de passe actuel.

Un utilisateur root peut retirer la double authentification d'un autre depuis sa fiche. En dernier recours :

```bash
php bin/console austral:security:two-factor --email=vous@example.com --reset
```

> Le lien de connexion et le code par email arrivent dans la même boîte : celui qui la lit passe les deux étapes. Pour l'éviter, laissez `login_link` à `false`, ou n'acceptez que l'application avec `austral_security.two_factor.methods: [ totp ]`.

## Passkeys

L'utilisateur se connecte avec son empreinte, son visage ou le code de son appareil. Son mot de passe reste.

1. Créez l'entité et sa table : [étape 1 de security-bundle](../../security-bundle/fr/passkeys.md#1-lentité).

2. Activez l'option :

   ```yaml
   # config/packages/austral_admin.yaml
   austral_admin:
       security:
           passkey: true
   ```

3. Complétez le firewall. `access_control` ne change pas :

   ```yaml
   # config/packages/security.yaml
   security:
       firewalls:
           austral_admin:
               # ...
               user_checker: austral.security.user_checker
               passkey:
                   login_path: austral_admin_security_login
                   check_path: austral_admin_security_passkey_check
                   default_target_path: austral_admin_index
               remember_me:
                   # ...
                   signature_properties: [ password, isActive, trustedTokenVersion ]
   ```

4. Donnez les [domaines du site](../../security-bundle/fr/passkeys.md#3-les-domaines-du-site), puis lancez `npm run build`.

| Page | Ce qui s'ajoute |
|------|-----------------|
| Connexion | La passkey, parmi les [méthodes proposées](#les-étapes-de-la-connexion). Le navigateur les propose aussi dans le champ de l'identifiant |
| « Mon compte » | Ajouter et supprimer ses passkeys, avec le mot de passe actuel. Aussi [celle de son téléphone](#ajouter-la-passkey-de-son-téléphone) |
| Fiche d'un utilisateur | « Retirer les passkeys », pour un utilisateur root |

Un email prévient l'utilisateur à chaque ajout et à chaque suppression, si `mail.from` est réglé.

> Avec `required_roles`, un utilisateur qui n'a qu'une passkey ne peut plus se connecter avec son mot de passe. Conseillez-lui d'activer aussi la double authentification, en cas de perte de son appareil. Les autres cas sont dans [security-bundle](../../security-bundle/fr/passkeys.md#avec-la-double-authentification-obligatoire).

## Se connecter avec son téléphone

Pour un ordinateur sans passkey, la page de connexion peut proposer « Mon téléphone ». L'utilisateur scanne un QR code, et utilise la passkey de son téléphone.

1. Activez d'abord les [passkeys](#passkeys), puis l'option :

   ```yaml
   # config/packages/austral_admin.yaml
   austral_admin:
       security:
           passkey: true
           passkey_phone: true
   ```

2. Ajoutez `passkey_phone` au firewall. `access_control` ne change pas :

   ```yaml
   # config/packages/security.yaml
   security:
       firewalls:
           austral_admin:
               # ... avec passkey
               passkey_phone:
                   login_path: austral_admin_security_login
                   check_path: austral_admin_security_phone_login_check
                   default_target_path: austral_admin_index
   ```

3. Derrière un proxy, réglez [`trusted_proxies`](../../security-bundle/fr/connexion-par-telephone.md#2-le-proxy).

4. Lancez `npm run build`.

| Appareil | Ce qu'il montre |
|----------|-----------------|
| Ordinateur | Le QR code, un nombre à deux chiffres, le temps restant, « Nouveau code ». Il se connecte tout seul |
| Téléphone | Le navigateur et l'adresse IP de l'ordinateur, trois nombres, et « Ce n'est pas moi » |

L'utilisateur doit d'abord avoir une passkey sur son téléphone. Il l'ajoute [depuis l'ordinateur](#ajouter-la-passkey-de-son-téléphone), ou en ouvrant « Mon compte » sur le téléphone.

> Lisez [ce que cette connexion ne bloque pas](../../security-bundle/fr/connexion-par-telephone.md#ce-que-cette-connexion-ne-bloque-pas) avant de l'activer sur un site sensible.

### Ajouter la passkey de son téléphone

Avec `passkey_phone: true`, « Mon compte » propose « Sur mon téléphone » quand on ajoute une passkey. L'utilisateur ne se connecte pas sur le téléphone :

1. Sur l'ordinateur, il donne son mot de passe et choisit « Sur mon téléphone ». Un QR code s'affiche.
2. Sur le téléphone, il scanne le code, vérifie le compte et continue. Un nombre à deux chiffres s'affiche.
3. Sur l'ordinateur, il choisit ce nombre parmi trois.
4. Sur le téléphone, il crée la passkey, avec son empreinte, son visage ou son code.
5. Sur l'ordinateur, il lui donne un nom. **C'est ce qui l'enregistre.**

Un mauvais nombre, ou « Ce n'est pas mon téléphone », annule tout. L'ordinateur reste connecté, les autres appareils sont déconnectés.

> Si l'utilisateur ne donne pas de nom à temps, la passkey reste sur son téléphone mais ne marche pas. Il doit la supprimer dans les réglages du téléphone, puis recommencer.

Un utilisateur qui doit protéger son compte (`required_roles`) a le même choix dans la fenêtre qui le guide.

## Mon compte

`/austral-admin/me` est ouverte à tous les administrateurs : nom, email, langue, thème clair ou sombre, avatar (image ou couleur), mot de passe. Pour changer ses champs, étendez sa classe :

```php
<?php

declare(strict_types=1);

namespace App\Admin;

use Austral\AdminBundle\Event\FormAdminEvent;
use Austral\SecurityBundle\Bridge\Admin\AccountAdmin as BaseAccountAdmin;

final class AccountAdmin extends BaseAccountAdmin
{
  public function configureFormMapper(FormAdminEvent $event): void
  {
    parent::configureFormMapper($event);
    $event->getMapper()->remove('username');
  }
}
```

```yaml
austral_admin:
    modules:
        account: { class: App\Admin\AccountAdmin }
```

## La page de connexion

```yaml
austral_admin:
    security:
        background: /images/cuisine.jpg       # null : pas d'image
        website_url: https://www.example.com/ # null : pas de lien de retour
        credits: { label: ~ }                 # retire « Powered by »
```

## Changer l'adresse, ou utiliser un sous-domaine

```yaml
austral_admin:
    path: /gestion
```

Pour `admin.example.com`, à la racine :

```yaml
austral_admin:
    host: admin.example.com
    path: /
    security:
        website_url: https://www.example.com/
```

`path: /` n'est accepté qu'avec `host`. L'administration répond alors 404 sur les autres domaines. Ajoutez le domaine au firewall et à **chaque** règle d'accès de l'administration :

```yaml
security:
    firewalls:
        austral_admin:
            pattern: ^%austral_admin.path%
            host: '%austral_admin.host%'
            # ...
    access_control:
        - { path: '^%austral_admin.path%/(login|logout|password)', host: '%austral_admin.host%', roles: PUBLIC_ACCESS }
        - { path: '^%austral_admin.path%', host: '%austral_admin.host%', roles: ROLE_ADMIN_ACCESS }
```

> Avec `path: /`, une règle sans `host` s'applique à tout le site : vos visiteurs devraient se connecter. En production, réglez aussi `framework.trusted_hosts`.

### Partager la connexion avec le site

Le site et l'administration ont chacun leur session. Avec le même `context`, un utilisateur connecté à l'administration est aussi reconnu sur le site :

```yaml
security:
    firewalls:
        austral_admin:
            context: austral
            # ...
        main:
            context: austral
            provider: austral_security_user
            # ...
```

C'est nécessaire pour [modifier depuis le site](modifier-depuis-le-site.md). Entre sous-domaines, il faut en plus `framework.session.cookie_domain`. Tous les sous-domaines reçoivent alors le cookie : ne le faites que s'ils sont tous à vous. Avec la double authentification, chaque firewall du même `context` qui connecte des utilisateurs doit aussi la demander ; sinon, le cache ne se construit pas.
