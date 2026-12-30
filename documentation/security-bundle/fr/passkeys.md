# Passkeys

[Sommaire](README.md)

Avec une passkey, l'utilisateur se connecte avec son empreinte, son visage ou le code de son appareil, au lieu de son mot de passe. Le code de double authentification ne lui est pas demandé. Le mot de passe reste, et chacun peut avoir plusieurs passkeys.

L'option est facultative. Elle marche avec ou sans la [double authentification](double-authentification.md).

## L'activer

### 1. L'entité

Avec Symfony Flex, la recette a déjà copié l'entité `Passkey` : lancez seulement les migrations. Si vous n'utilisez pas les passkeys, supprimez ce fichier.

```bash
cp vendor/austral/security-bundle/src/Skeleton/Entity/Passkey.php src/Entity/Austral/SecurityBundle/
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

Une seule table est créée, `austral_security_passkey`.

### 2. Le firewall

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            # ...
            user_checker: austral.security.user_checker
            passkey:
                login_path: app_login
                check_path: app_login_passkey
                default_target_path: app_home
            remember_me:
                # ...
                signature_properties: [ password, isActive, trustedTokenVersion ]
```

```yaml
# config/routes.yaml
app_login_passkey:            # sans contrôleur : le firewall répond
    path: /login/passkey
    methods: [ POST ]
```

`trustedTokenVersion` change quand une passkey est ajoutée ou retirée : les anciens cookies « Rester connecté » s'arrêtent. Le conteneur refuse de se construire si l'un de ces réglages manque.

Pour l'administration, les adresses sont différentes : voir [admin-bundle](../../admin-bundle/fr/connexion.md#passkeys).

### 3. Les domaines du site

```yaml
# config/packages/framework.yaml
framework:
    trusted_hosts: [ '^www\.example\.com$', '^admin\.example\.com$' ]
```

Une passkey est liée à un domaine. Donnez les vôtres exactement, jamais un motif pour tous les sous-domaines.

> Les pages doivent être en **HTTPS**, sauf sur `localhost`. Derrière un proxy, réglez aussi `trusted_proxies`.

### 4. Les réglages

```yaml
# config/packages/austral_security.yaml
austral_security:
    passkey:
        relying_party_id: ~           # domaine des passkeys ; vide : celui de la page
        relying_party_name: Austral   # nom du site, montré par certains navigateurs
```

Une passkey ne marche que sur le domaine où elle a été créée. Pour la partager entre `www.example.com` et `admin.example.com`, mettez `relying_party_id: example.com` **avant** la première passkey : après un changement, les anciennes ne marchent plus.

## Les pages

Ce bundle vérifie et enregistre les passkeys. Les pages de l'administration viennent d'admin-bundle. Pour un espace membre, écrivez les vôtres avec `PasskeyManager` :

| Méthode | Rôle |
|---------|------|
| `startLogin($request)` | Options à donner au navigateur pour la connexion |
| `startRegistration($user, $request)` | Options pour créer une passkey |
| `register($user, $request, $response, $name)` | L'enregistre |
| `selectByUser($user)`, `hasPasskey($user)` | Celles d'un compte |
| `remove($passkey)`, `removeAll($user)` | Les retire |

Ajouter ou retirer une passkey ferme les autres sessions du compte.

> Demandez le mot de passe actuel avant `startRegistration()` et avant `remove()` : le service ne le fait pas.

## Un ordinateur sans passkey

L'utilisateur peut scanner un QR code et utiliser celle de son téléphone : voir [Se connecter avec son téléphone](connexion-par-telephone.md). Il peut aussi [y ajouter sa passkey](connexion-par-telephone.md#ajouter-la-passkey-depuis-lordinateur) sans s'y connecter.

## Avec la double authentification obligatoire

Une passkey suffit aux rôles de [`required_roles`](double-authentification.md#la-rendre-obligatoire). Voici ce qu'un tel compte peut faire :

| Passkey | Méthode de double authentification | Avec le mot de passe | Avec la passkey |
|---------|------------------------------------|----------------------|-----------------|
| Non | Non | Accepté, il doit choisir une protection | |
| Non | Oui | Le code est demandé | |
| Oui | Oui | Le code est demandé | Accepté, sans code |
| Oui | Non | **Refusé** : « Connectez-vous avec votre passkey. » | Accepté, sans code |

Ce refus est voulu : sinon, celui qui a volé le mot de passe entrerait, puis activerait sa propre méthode.

## Appareil perdu

```bash
php bin/console austral:security:passkey jane@example.com            # ses passkeys
php bin/console austral:security:passkey jane@example.com --remove   # les retire toutes
```

Vérifiez d'abord l'identité de la personne. Elle se reconnecte ensuite avec son mot de passe.

> Un nouveau mot de passe ne retire pas les passkeys. Si un compte a pu être volé, retirez-les aussi.
