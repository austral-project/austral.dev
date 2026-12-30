# Sign in with your phone

[Contents](README.md)

Some computers do not support [passkeys](passkeys.md), for example with Firefox on Linux or without Bluetooth. The user can then use the passkey of their phone:

1. The computer shows a QR code and a number.
2. The user scans the code with their phone, and touches the same number.
3. They use their finger or show their face. The computer is signed in, not the phone.

They type neither a username, nor a password, nor a two-factor authentication code.

> This QR code is not the one that some browsers show for a passkey: that one needs Bluetooth on both devices.

## Enable it

The option is off at first. For the back office, follow [admin-bundle](../../admin-bundle/en/connexion.md#sign-in-with-your-phone), which provides the pages. For a member area:

### 1. The firewall

The [passkeys](passkeys.md#enable-it) must already work. There is no table to create.

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            # ... with passkey
            passkey_phone:
                login_path: app_login
                check_path: app_login_phone_check
                default_target_path: app_home
```

```yaml
# config/routes.yaml
app_login_phone_check:        # without a controller: the firewall answers
    path: /login/phone/check
    methods: [ POST ]
```

### 2. The proxy

Behind a proxy, declare it. Otherwise, no phone will be recognized [on the same network](#the-same-network):

```yaml
# config/packages/framework.yaml
framework:
    trusted_proxies: '10.0.0.0/8'     # only your proxies
    trusted_headers: [ 'x-forwarded-for', 'x-forwarded-proto', 'x-forwarded-port' ]
```

With several servers, `cache.app` must be shared, with Redis for example: the requests are kept there.

### 3. The settings

```yaml
# config/packages/austral_security.yaml
austral_security:
    passkey:
        phone:
            lifetime: 120          # seconds to answer, or for each step of an addition, from 60 to 600
            unlock_network: true   # false: a phone on another network is always refused
```

## What the user needs

- A passkey of the site **on their phone**. They add it [from the computer](#add-the-passkey-from-the-computer), or on the phone once signed in.
- The site in HTTPS, on the same domain name as on the computer.
- The phone on the same network as the computer, most often over Wi-Fi.

## The same network

Both devices must have the same public IPv4 address, or the same IPv6 network (`/64`). Otherwise, the phone shows a warning instead of the numbers. The user can continue if they are in front of the computer, except with `unlock_network: false`.

These cases always count as another network:

- the phone uses 4G or 5G;
- one device is in IPv4 and the other in IPv6;
- the site is opened through a local address, a VPN or `localhost`;
- the proxy is not declared.

## What this login does not block

A code is used only once, and only for the computer that shows it. A wrong number refuses the request for good.

> **A user can still be deceived.** Someone opens the login page at home and sends the QR code and the number to your user. If the user confirms despite the warning, or if they are on the same network, they open their account to this person.

A passkey used directly by the computer resists this trap. For a sensitive site, choose `unlock_network: false`, or do not enable the option.

A network can make 30 requests in 10 minutes. Beyond that, it waits. The other ways to sign in still work.

## Add the passkey from the computer

A user signed in on a computer can create a passkey on their phone, without signing in on it. In the back office, it is [ready to use](../../admin-bundle/en/connexion.md#add-the-passkey-of-your-phone).

Here, it is the **phone** that shows the number, and the computer that chooses it. Someone who saw the QR code, on a photo or during a screen share, therefore cannot add their own phone to the account, unless the user chooses at random: they then have one chance in three. Also show the browser and the system of the phone.

For your own pages, `PhoneRegistrationManager` (`austral.security.phone_registration`) follows the steps in order:

| Step | Device | Method |
|-------|----------|---------|
| 1 | Computer | `start($request, $user)`, after the current password. The QR code contains `$registration->id` |
| 2 | Phone | `retrieve($id)` to show `$registration->account`, then `claim($request, $id)` in POST. Show `$registration->number` |
| 3 | Computer | `confirm($request, $user, $number)`, with the numbers of `$registration->choices` |
| 4 | Phone | `claimed($request, $id)?->options`, for `navigator.credentials.create()`, then `complete($request, $id, $response)` |
| 5 | Computer | `register($request, $user, $name)` |

- `current($request, $user)` gives the current step to the computer, or `null` if the request has expired.
- When `$registration->isSameNetwork` is `false`, warn the user, then call `unlock($request, $user)`.
- `refuse($request, $user)` corresponds to "It is not my phone".
- The network, the limit of 30 requests and `cache.app` follow the same rules as the login. The firewall needs nothing more.

> Always show the account on the phone before `claim()`. Otherwise, someone could make your user add the passkey of another account. Each action is sent in POST, with a CSRF token.

## Write your pages

`PhoneLoginManager` (`austral.security.phone_login`) manages the requests. Your project writes two pages and draws the QR code.

| Page | Method | Role |
|------|---------|------|
| Computer | `current($request)` | The current request, or `null` |
| Computer | `start($request)` | A new request. Throws `TooManyPhoneLoginsException` beyond the limit |
| Phone | `retrieve($id)` | The request of the QR code. `null`: unknown, expired or already used |
| Phone | `isSameNetwork($login, $request)` | `false`: warn, and hide the numbers |
| Phone | `isUnlockAllowed()` | Can the user accept another network? |
| Phone | `approve($request, $id, $number, $response, $unlock)` | Confirms. Throws `InvalidPhoneLoginException` if the answer is wrong |
| Phone | `refuse($id)` | "This wasn’t me" |

The page of the computer:

```php
$login = $this->phoneLogins->current($request) ?? $this->phoneLogins->start($request);
// To show: $login->number, and a QR code with the complete address of the page of the phone, which contains $login->id
```

It then asks for the status every few seconds, with `current($request)?->status`. When it is `approved`, it sends a form in POST to `check_path`, with the CSRF token `passkey_phone` in `_csrf_token`.

The page of the phone shows `$login->userAgent`, `$login->ip`, `$login->createdAt` and the numbers of `$login->choices`. It asks for the passkey with the options of [`PasskeyManager::startLogin()`](passkeys.md#the-pages), then calls `approve()` in POST, with a CSRF token.

> The identifier of the request is in the address. Send these two pages with `Cache-Control: no-store` and `Referrer-Policy: no-referrer`.
