# Se connecter avec son téléphone

[Sommaire](README.md)

Certains ordinateurs ne gèrent pas les [passkeys](passkeys.md), par exemple avec Firefox sur Linux ou sans Bluetooth. L'utilisateur peut alors utiliser la passkey de son téléphone :

1. L'ordinateur affiche un QR code et un nombre.
2. L'utilisateur scanne le code avec son téléphone, et touche le même nombre.
3. Il pose son doigt ou montre son visage. L'ordinateur est connecté, pas le téléphone.

Il ne tape ni identifiant, ni mot de passe, ni code de double authentification.

> Ce QR code n'est pas celui que certains navigateurs affichent pour une passkey : celui-là demande le Bluetooth sur les deux appareils.

## L'activer

L'option est coupée au départ. Pour l'administration, suivez [admin-bundle](../../admin-bundle/fr/connexion.md#se-connecter-avec-son-téléphone), qui fournit les pages. Pour un espace membre :

### 1. Le firewall

Les [passkeys](passkeys.md#lactiver) doivent déjà fonctionner. Il n'y a pas de table à créer.

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            # ... avec passkey
            passkey_phone:
                login_path: app_login
                check_path: app_login_phone_check
                default_target_path: app_home
```

```yaml
# config/routes.yaml
app_login_phone_check:        # sans contrôleur : le firewall répond
    path: /login/phone/check
    methods: [ POST ]
```

### 2. Le proxy

Derrière un proxy, déclarez-le. Sinon, aucun téléphone ne sera reconnu [sur le même réseau](#le-même-réseau) :

```yaml
# config/packages/framework.yaml
framework:
    trusted_proxies: '10.0.0.0/8'     # seulement vos proxys
    trusted_headers: [ 'x-forwarded-for', 'x-forwarded-proto', 'x-forwarded-port' ]
```

Avec plusieurs serveurs, `cache.app` doit être commun, avec Redis par exemple : les demandes y sont gardées.

### 3. Les réglages

```yaml
# config/packages/austral_security.yaml
austral_security:
    passkey:
        phone:
            lifetime: 120          # secondes pour répondre, ou pour chaque étape d'un ajout, de 60 à 600
            unlock_network: true   # false : un téléphone sur un autre réseau est toujours refusé
```

## Ce qu'il faut à l'utilisateur

- Une passkey du site **sur son téléphone**. Il l'ajoute [depuis l'ordinateur](#ajouter-la-passkey-depuis-lordinateur), ou sur le téléphone une fois connecté.
- Le site en HTTPS, au même nom de domaine que sur l'ordinateur.
- Le téléphone sur le même réseau que l'ordinateur, en Wi-Fi le plus souvent.

## Le même réseau

Les deux appareils doivent avoir la même adresse IPv4 publique, ou le même réseau IPv6 (`/64`). Sinon, le téléphone affiche un avertissement à la place des nombres. L'utilisateur peut continuer s'il est devant l'ordinateur, sauf avec `unlock_network: false`.

Ces cas comptent toujours comme un autre réseau :

- le téléphone utilise la 4G ou la 5G ;
- un appareil est en IPv4 et l'autre en IPv6 ;
- le site est ouvert par une adresse locale, un VPN ou `localhost` ;
- le proxy n'est pas déclaré.

## Ce que cette connexion ne bloque pas

Un code ne sert qu'une fois, et seulement pour l'ordinateur qui l'affiche. Un mauvais nombre refuse la demande pour de bon.

> **Un utilisateur peut quand même être trompé.** Quelqu'un ouvre la page de connexion chez lui et envoie le QR code et le nombre à votre utilisateur. Si celui-ci valide malgré l'avertissement, ou s'ils sont sur le même réseau, il ouvre son compte à cette personne.

Une passkey utilisée directement par l'ordinateur résiste à ce piège. Pour un site sensible, choisissez `unlock_network: false`, ou n'activez pas l'option.

Un réseau peut faire 30 demandes en 10 minutes. Au-delà, il attend. Les autres façons de se connecter marchent toujours.

## Ajouter la passkey depuis l'ordinateur

L'utilisateur connecté sur un ordinateur peut créer une passkey sur son téléphone, sans s'y connecter. Dans l'administration, c'est [prêt à l'emploi](../../admin-bundle/fr/connexion.md#ajouter-la-passkey-de-son-téléphone).

Ici, c'est le **téléphone** qui affiche le nombre, et l'ordinateur qui le choisit. Quelqu'un qui verrait le QR code, en photo ou pendant un partage d'écran, ne peut donc pas ajouter son propre téléphone au compte, sauf si l'utilisateur choisit au hasard : il a alors une chance sur trois. Affichez aussi le navigateur et le système du téléphone.

Pour vos propres pages, `PhoneRegistrationManager` (`austral.security.phone_registration`) suit les étapes dans l'ordre :

| Étape | Appareil | Méthode |
|-------|----------|---------|
| 1 | Ordinateur | `start($request, $user)`, après le mot de passe actuel. Le QR code contient `$registration->id` |
| 2 | Téléphone | `retrieve($id)` pour montrer `$registration->account`, puis `claim($request, $id)` en POST. Affichez `$registration->number` |
| 3 | Ordinateur | `confirm($request, $user, $number)`, avec les nombres de `$registration->choices` |
| 4 | Téléphone | `claimed($request, $id)?->options`, pour `navigator.credentials.create()`, puis `complete($request, $id, $response)` |
| 5 | Ordinateur | `register($request, $user, $name)` |

- `current($request, $user)` donne l'étape en cours à l'ordinateur, ou `null` si la demande a expiré.
- Quand `$registration->isSameNetwork` vaut `false`, avertissez l'utilisateur, puis appelez `unlock($request, $user)`.
- `refuse($request, $user)` correspond à « Ce n'est pas mon téléphone ».
- Le réseau, la limite de 30 demandes et `cache.app` suivent les mêmes règles que la connexion. Le firewall n'a rien de plus.

> Montrez toujours le compte sur le téléphone avant `claim()`. Sinon, quelqu'un pourrait faire ajouter à votre utilisateur la passkey d'un autre compte. Chaque action part en POST, avec un jeton CSRF.

## Écrire ses pages

`PhoneLoginManager` (`austral.security.phone_login`) gère les demandes. Votre projet écrit deux pages et dessine le QR code.

| Page | Méthode | Rôle |
|------|---------|------|
| Ordinateur | `current($request)` | La demande en cours, ou `null` |
| Ordinateur | `start($request)` | Une nouvelle demande. Lance `TooManyPhoneLoginsException` au-delà de la limite |
| Téléphone | `retrieve($id)` | La demande du QR code. `null` : inconnue, expirée ou déjà utilisée |
| Téléphone | `isSameNetwork($login, $request)` | `false` : avertissez, et cachez les nombres |
| Téléphone | `isUnlockAllowed()` | L'utilisateur peut-il accepter un autre réseau ? |
| Téléphone | `approve($request, $id, $number, $response, $unlock)` | Valide. Lance `InvalidPhoneLoginException` si la réponse est mauvaise |
| Téléphone | `refuse($id)` | « Ce n'est pas moi » |

La page de l'ordinateur :

```php
$login = $this->phoneLogins->current($request) ?? $this->phoneLogins->start($request);
// À afficher : $login->number, et un QR code avec l'adresse complète de la page du téléphone, qui contient $login->id
```

Elle demande ensuite le statut toutes les quelques secondes, avec `current($request)?->status`. Quand il vaut `approved`, elle envoie un formulaire en POST à `check_path`, avec le jeton CSRF `passkey_phone` dans `_csrf_token`.

La page du téléphone montre `$login->userAgent`, `$login->ip`, `$login->createdAt` et les nombres de `$login->choices`. Elle demande la passkey avec les options de [`PasskeyManager::startLogin()`](passkeys.md#les-pages), puis appelle `approve()` en POST, avec un jeton CSRF.

> L'identifiant de la demande est dans l'adresse. Envoyez ces deux pages avec `Cache-Control: no-store` et `Referrer-Policy: no-referrer`.
