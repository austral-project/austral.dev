# Pare-feu et connexion

[Sommaire](README.md)

Le firewall s'écrit dans le `security.yaml` de votre projet. Le bundle n'en ajoute jamais.

## Un firewall complet

```yaml
# config/packages/security.yaml
security:
    firewalls:
        dev:
            pattern: ^/(_profiler(/|$)|(_wdt|assets|build)/)
            security: false

        main:
            lazy: true
            provider: austral_security_user
            user_checker: austral.security.user_checker
            form_login:
                login_path: app_login
                check_path: app_login
                default_target_path: app_account
                enable_csrf: true
            login_throttling:
                max_attempts: 5
                interval: '15 minutes'
            remember_me:
                secret: '%kernel.secret%'
                lifetime: 604800                            # une semaine, en secondes
                signature_properties: [ password, isActive ]
            logout:
                path: app_logout
                target: app_home

    access_control:
        - { path: ^/compte, roles: ROLE_USER_ACCESS }
```

| Ligne | Pourquoi |
|-------|----------|
| `provider` | Cherche le compte par id, puis par email ou identifiant |
| `user_checker` | Refuse un compte désactivé. **Sans cette ligne, il peut se connecter** |
| `enable_csrf` | Refuse un formulaire envoyé par un autre site |
| `login_throttling` | Freine les essais de mots de passe. Demande `symfony/rate-limiter` |
| `remember_me` | Garde la connexion si la case `_remember_me` est cochée |
| `signature_properties` | Annule ce cookie quand le mot de passe change ou que le compte est désactivé |

La recette place `provider`, `password_hashers` et `role_hierarchy` dans `austral_security.yaml`. Symfony assemble les deux fichiers, mais tous les firewalls doivent rester dans un seul.

Pour ajouter la case au formulaire :

```twig
<label><input type="checkbox" name="_remember_me"> Rester connecté</label>
```

## Le firewall de l'administration

Il s'appelle `austral_admin` et se place **avant** `main` : Symfony prend le premier firewall qui correspond à l'adresse.

```yaml
security:
    firewalls:
        austral_admin:
            pattern: ^%austral_admin.path%
            lazy: true
            provider: austral_security_user
            user_checker: austral.security.user_checker
            form_login:
                login_path: austral_admin_security_login
                check_path: austral_admin_security_login
                default_target_path: austral_admin_index
                enable_csrf: true
            login_throttling:
                max_attempts: 5
                interval: '15 minutes'
            logout:
                path: austral_admin_security_logout
                target: austral_admin_security_login
        main:
            # ...

    access_control:
        - { path: '^%austral_admin.path%/(login|logout|password)', roles: PUBLIC_ACCESS }
        - { path: '^%austral_admin.path%', roles: ROLE_ADMIN_ACCESS }
        - { path: ^/compte, roles: ROLE_USER_ACCESS }
```

Le projet de départ d'Austral contient déjà ce firewall. Les deux espaces utilisent les mêmes comptes, mais une connexion à l'un n'ouvre pas l'autre.

## Ce qui se passe à la connexion

1. Le compte est cherché par email, sans tenir compte des majuscules, puis par identifiant.
2. Un compte désactivé est refusé avec le même message qu'un mauvais mot de passe.
3. Si la méthode de hachage a changé, le mot de passe est haché à nouveau et enregistré.

La session garde l'id, l'email, l'identifiant, le type, l'état, les rôles et une empreinte du mot de passe haché. Elle ne contient ni le mot de passe ni les jetons.

## Quand une session se ferme

Le compte est relu en base à chaque requête d'une page protégée. L'utilisateur est déconnecté quand :

- son mot de passe change ;
- ses droits changent : type, rôles, groupes, rôles d'un groupe ou de ses parents ;
- son compte est désactivé ou supprimé ;
- sa méthode de double authentification est activée, remplacée ou retirée ;
- une [passkey](passkeys.md) est ajoutée ou retirée, sur ses autres appareils.

Un nouvel email ou un nouvel identifiant garde la session ouverte : elle est liée à l'id du compte.

L'utilisateur déconnecté se reconnecte avec ses nouveaux droits : voir [Retirer un droit tout de suite](droits.md#retirer-un-droit-tout-de-suite).

## Ce que le bundle protège

| Risque | Protection |
|--------|------------|
| Vol de la base | Mots de passe hachés par Symfony. Seule l'empreinte des jetons et des codes est gardée. Les secrets des applications de double authentification sont chiffrés |
| Mot de passe changé après un vol | Les autres sessions se ferment, le lien « mot de passe oublié » en cours est annulé |
| Compte désactivé | Connexion, session et liens refusés |
| Se faire passer pour un autre avec son email comme identifiant | La valeur est [refusée](utilisateurs.md#un-login-un-seul-compte), et la session est liée à l'id |
| Droit retiré | Les sessions ouvertes du compte se ferment |
| Recherche de comptes existants | Les services de [liens par email](liens-par-email.md) ne disent jamais si un compte existe |
| Lien intercepté plus tard | Durée limitée. Un lien de nouveau mot de passe ne sert qu'une fois |
| Essais de codes de double authentification | Nombre d'essais limité, toutes sessions confondues |

## Avant la mise en production

Le reste appartient au projet :

1. **`user_checker`** dans chaque firewall qui connecte des comptes Austral.

2. **HTTPS** partout, et des cookies de session sécurisés. Les en-têtes de sécurité sont dans [http-bundle](../../http-bundle/fr/securite.md).

3. **`APP_SECRET`** défini, long, aléatoire et hors du dépôt. Il signe les cookies et les liens de connexion.

4. **Domaines autorisés.** Les liens des emails reprennent le domaine de la requête. Sans cette liste, un pirate peut faire envoyer un lien vers son propre site :

   ```yaml
   # config/packages/framework.yaml
   framework:
       trusted_hosts: [ '^www\.example\.com$' ]
   ```

   Derrière un proxy, réglez aussi `trusted_proxies` : la limite par adresse IP en dépend.

5. **Limites d'essais** : `login_throttling` sur la connexion, et une [limite sur les pages qui envoient des emails](liens-par-email.md#limiter-les-demandes).

6. **Force des mots de passe** : à vérifier dans vos formulaires. Seuls ceux de l'administration le font.

7. **`access_control`** : seule la première règle qui correspond est appliquée. Placez les plus précises d'abord, et vérifiez aussi les droits [dans les contrôleurs](droits.md).

8. **Comptes root** : le moins possible, nominatifs, avec la [double authentification](double-authentification.md) ou une [passkey](passkeys.md).

## Erreurs fréquentes

| Message ou symptôme | Cause |
|---------------------|-------|
| Un compte désactivé se connecte | `user_checker` oublié |
| Connexion refusée avec le bon mot de passe | Compte désactivé, ou mot de passe enregistré par `flush()` au lieu de `updateUser()` |
| `The repository of the user class … must extend …` | Votre repository n'étend pas `UserRepository` |
