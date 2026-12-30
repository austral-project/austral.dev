# Référence

[Sommaire](README.md)

## Configuration complète

```yaml
# config/packages/austral_security.yaml
austral_security:
    entities:
        user:   App\Entity\Austral\SecurityBundle\User
        role:   App\Entity\Austral\SecurityBundle\Role
        group:  App\Entity\Austral\SecurityBundle\Group
        object_right: App\Entity\Austral\SecurityBundle\ObjectRight   # seulement pour les droits par objet
        passkey: App\Entity\Austral\SecurityBundle\Passkey           # seulement pour les passkeys
    password_reset:
        lifetime:         3600        # secondes, 60 au minimum
        request_interval: 60          # secondes entre deux liens pour un compte, lien de connexion compris
    two_factor:                       # sans effet sans SchebTwoFactorBundle
        methods:          [ totp, email ]
        issuer:           Austral     # nom affiché dans l'application
        encryption_key:   ~           # 32 octets aléatoires en base64
        required_roles:   [ ]         # comptes qui doivent activer une méthode
        recovery_codes:   10          # de 1 à 50
        email_code:
            lifetime:     600         # secondes, 60 au minimum
            interval:     60          # secondes entre deux codes, moins que lifetime
        attempts:
            limit:        5           # essais par compte dans l'intervalle
            interval:     900         # secondes, 60 au minimum
    passkey:                          # sans effet sans passkey dans le firewall
        relying_party_id:   ~         # vide : domaine de la page
        relying_party_name: Austral
        phone:                        # connexion et ajout d'une passkey avec un téléphone
            lifetime:       120       # secondes, de 60 à 600
            unlock_network: true      # accepter un téléphone sur un autre réseau
```

La durée du lien de connexion, « Rester connecté » et la limite d'essais du mot de passe se règlent dans `security.yaml`.

## Commandes

### `austral:security:user`

Crée un compte ou change son mot de passe.

| Option | Rôle |
|--------|------|
| `--email` | Email du compte. Obligatoire |
| `--username`, `-u` | Identifiant d'un nouveau compte. L'email par défaut. Refusé s'il désigne déjà un autre compte |
| `--password`, `-p` | Mot de passe. Demandé si absent, obligatoire avec `--no-interaction` pour créer un compte |
| `--root`, `--admin` | Type du compte. Ni l'un ni l'autre : `user` pour un nouveau compte, inchangé sinon |
| `--create`, `-c` | Crée le compte. Erreur si l'email existe |
| `--if-not-exist` | Avec `--create` : ne fait rien si l'email existe |
| `--disabled`, `-d` | Désactive le compte. Sans cette option, il est **activé** |

Lisez les [pièges de cette commande](utilisateurs.md#en-ligne-de-commande).

### `austral:security:two-factor`

Montre la double authentification d'un compte (`--email`), ou la retire (`--reset`). Existe seulement avec `SchebTwoFactorBundle`.

### `austral:security:passkey`

Montre les passkeys d'un compte, donné par son email ou son identifiant. `--remove` les retire toutes.

## Services

| Alias public | Classe (`Austral\SecurityBundle\…`) |
|--------------|-------------------------------------|
| `austral.entity_manager.user` | `EntityManager\UserEntityManager` |
| `austral.entity_manager.role` | `EntityManager\RoleEntityManager` |
| `austral.entity_manager.group` | `EntityManager\GroupEntityManager` |
| `austral.entity_manager.object_right` | `EntityManager\ObjectRightEntityManager`, si l'entité `ObjectRight` existe |
| `austral.security.user_provider` | `Security\UserProvider` |
| `austral.security.user_checker` | `Security\UserChecker` |
| `austral.security.password_updater` | `Password\PasswordUpdater` |
| `austral.security.password_reset` | `Password\PasswordResetManager` |
| `austral.security.login_link` | `LoginLink\LoginLinkRequester` |
| `austral.security.two_factor` | `TwoFactor\TwoFactorManager`, avec `SchebTwoFactorBundle` |
| `austral.security.passkey` | `Passkey\PasskeyManager`, si l'entité `Passkey` existe. Voir [Passkeys](passkeys.md#les-pages) |
| `austral.security.phone_login` | `Passkey\PhoneLoginManager`, si l'entité `Passkey` existe. Voir [Se connecter avec son téléphone](connexion-par-telephone.md#écrire-ses-pages) |
| `austral.security.phone_registration` | `Passkey\PhoneRegistrationManager`, si l'entité `Passkey` existe. Voir [Ajouter la passkey depuis l'ordinateur](connexion-par-telephone.md#ajouter-la-passkey-depuis-lordinateur) |

L'autowiring par classe fonctionne. Pour les utilisateurs, demandez plutôt `EntityManager\Interfaces\UserEntityManagerInterface`.

### Paramètres

| Paramètre | Valeur |
|-----------|--------|
| `austral.entity.user.class`, `.role.class`, `.group.class` | Classes du projet |
| `austral_security.password_reset.lifetime`, `.request_interval` | Réglages du même nom |

### TwoFactorManager

| Méthode | Effet |
|---------|-------|
| `getMethods()` | Méthodes que l'on peut activer |
| `isRequired($user)` | Un rôle du compte impose une méthode |
| `isSetupRequired($user)` | Elle est imposée, et le compte n'a ni méthode valable ni passkey |
| `isPasskeyRequired($user)` | Elle est imposée, et le compte n'a qu'une passkey : son mot de passe est refusé |
| `startTotp($user)` | Prépare une application, renvoie un `TotpSetup` (`secret`, `uri`) |
| `getPendingTotp($user)` | L'application préparée et non confirmée, ou `null` |
| `startEmail($user)`, `sendEmailCode($user)` | Envoie un code. `false` si le dernier est trop récent |
| `confirm($user, $method, $code)` | Active la méthode, renvoie les codes de secours |
| `verify($user, $code)` | Vérifie et consomme un code |
| `useRecoveryCode($user, $code)` | Vérifie et consomme un code de secours |
| `regenerateRecoveryCodes($user)` | Nouveaux codes de secours. Les anciens ne marchent plus |
| `forgetTrustedDevices($user)` | Redemande le code partout, ferme les autres sessions |
| `disable($user)` | Retrait par l'utilisateur. Refusé si la méthode est imposée |
| `reset($user)` | Retrait par un administrateur |

### Exceptions

Dans `Austral\SecurityBundle\Exception` :

| Exception | Cause |
|-----------|-------|
| `InvalidPasswordResetTokenException` | Lien de nouveau mot de passe expiré, utilisé ou faux |
| `InvalidTwoFactorCodeException` | Code refusé par `confirm()` |
| `TooManyTwoFactorAttemptsException` | Trop d'essais. `getInterval()` en secondes |
| `LoginConflictException` | Email ou identifiant qui est déjà celui d'un autre compte, au `flush()` |
| `InvalidPasskeyException` | Passkey refusée |
| `InvalidPhoneLoginException` | Réponse du téléphone refusée |
| `TooManyPhoneLoginsException` | Trop de demandes depuis ce réseau. `getInterval()` donne l'attente |
| `InvalidPhoneRegistrationException` | Étape refusée pendant l'ajout d'une passkey avec un téléphone |
| `TooManyPhoneRegistrationsException` | Trop d'ajouts demandés depuis ce réseau. `getInterval()` donne l'attente |
| `TwoFactorKeyException` | `encryption_key` absente, mal écrite ou changée |

## Événements

Les noms sont des constantes de `Austral\SecurityBundle\Event\SecurityEvents`. Tous les objets ont `getUser()`.

| Constante | Objet | Moment |
|-----------|-------|--------|
| `PASSWORD_RESET_REQUESTED` | `PasswordResetRequestedEvent` : `getUrl()`, `getToken()`, `getExpiresAt()` | Un lien doit être envoyé |
| `PASSWORD_RESET` | `PasswordResetEvent` | Le mot de passe a été changé par ce lien |
| `LOGIN_LINK_REQUESTED` | `LoginLinkRequestedEvent` : `getUrl()`, `getExpiresAt()` | Un lien de connexion doit être envoyé |
| `TWO_FACTOR_EMAIL_CODE_REQUESTED` | `TwoFactorEmailCodeRequestedEvent` : `getCode()`, `getExpiresAt()` | Un code doit être envoyé |
| `TWO_FACTOR_ENABLED` | `TwoFactorEvent` : `getMethod()`, `getPreviousMethod()` | Une méthode est activée ou remplacée |
| `TWO_FACTOR_DISABLED` | `TwoFactorEvent` | La méthode est retirée. `getMethod()` vaut `null` |
| `PASSKEY_ADDED`, `PASSKEY_REMOVED` | `PasskeyEvent` | Une passkey est ajoutée, retirée |

> N'écrivez jamais ces adresses, jetons ou codes dans les logs.

Le bundle écoute `austral.entity_manager.update` pour hacher le mot de passe.

## Tables

| Table | Contenu |
|-------|---------|
| `austral_security_user`, `austral_security_role`, `austral_security_group` | Les entités. Nom à changer dans vos classes |
| `austral_security_user_role`, `austral_security_user_group`, `austral_security_role_group` | Les liens entre elles |
| `austral_security_group_parent` | Les parents des groupes |

Avec l'entité `Passkey` : `austral_security_passkey`.

Avec l'entité `ObjectRight` : `austral_security_object_right` et `austral_security_object_right_group`, pour les [droits par objet](administration.md#droits-par-objet).

## Avatar

Le bundle déclare la règle d'envoi `avatar` d'entity-file-bundle (10 Mo, JPEG, PNG, GIF, SVG) et un recadrage carré du même nom. Pour les changer, voir sa [référence](../../entity-file-bundle/fr/reference.md).

## Contrainte

`Validator\UniqueLogin` vérifie qu'un email ou un identifiant ne désigne pas un autre compte. Options : `userId` (l'id du compte qui porte la valeur, vide pour un nouveau) et `message` (`errors.login.used`, domaine `validators`).

## Routes, Twig et textes

Le bundle n'a ni route, ni fonction Twig, ni template. Ses textes sont dans les domaines `austral` (administration) et `validators` (erreurs de formulaire), en français et en anglais. Les messages d'erreur de la connexion viennent du domaine `security` de Symfony.

## Migrer depuis la 3.1

Les changements incompatibles sont dans le fichier `UPGRADE-4.0.md` du dépôt. À retenir :

- les colonnes changent. La liaison entre comptes et groupes demande un renommage **avant** la migration automatique, sinon les groupes des comptes sont perdus ;
- les mots de passe n'ont plus de sel ;
- la page de connexion est dans admin-bundle ;
- `getUserIdentifier()` renvoie l'id, plus l'identifiant de connexion. Une colonne remplie avec cette valeur est à migrer. Les cookies « Rester connecté », les liens de connexion en cours et les appareils de confiance sont refusés une fois ;
- deux comptes ne peuvent plus partager un login. Le fichier donne la requête SQL qui trouve les conflits à corriger avant la mise à jour ;
- `isGranted('IS_AUTHENTICATED_FULLY')` n'est plus toujours vrai pour un compte root.
