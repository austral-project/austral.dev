# OAuth

[Contents](README.md)

With OAuth, the user adds the address of the site in their AI, signs in to the back office and accepts. They have no token to copy. This is what the connectors of Claude and ChatGPT ask for.

## Enable it

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    oauth:
        enabled: true
```

The recipe already enables it. Without it, OAuth is disabled by default.

You also need:

- the `austral_mcp_oauth` firewall of the [installation](README.md#2-the-firewall);
- `framework.trusted_hosts`, with the domains of the site;
- HTTPS.

On `localhost`, the last two are not needed. To check, open `https://www.example.com/.well-known/oauth-authorization-server`: you must see JSON.

> A 404 error at this address means that a condition is missing. Behind a proxy that handles HTTPS, set `framework.trusted_proxies`, with the addresses of your real proxies only. If `trusted_hosts` is missing, a warning is written in the logs.

## Connect an AI

1. In **My account**, **Connected applications** block, copy the address of the MCP server. The steps are explained there.
2. In the AI, add a custom MCP connector and paste the address.
3. The AI opens the back office. The user signs in if they are not already.
4. A page shows the name of the application, its address and the rights requested. The user accepts or refuses.

The name comes from the application itself: it is marked "not verified". Above all, look at its address before you accept.

The user must have access to the back office. If they were recognized thanks to "remember me", they must sign in again.

## Read or write

| Right | Tools allowed |
|-------|---------------|
| `mcp:read` | `list`, `get` and the `McpReadOnlyToolInterface` tools |
| `mcp:write` | All of them, reading included |

On the consent page, the user can untick writing. These rights limit the application, they never add anything to those of the user. To change them, they revoke the application and reconnect it.

A personal token always has both.

## Allow another application

An application is only accepted if its return address is on a known domain:

```yaml
austral_mcp:
    oauth:
        allowed_redirect_hosts: [ claude.ai, chatgpt.com, localhost, 127.0.0.1, ia.example.org ]
```

**Your list replaces the default one**: repeat the first four values if you need them. The port does not count.

`localhost` is used by the programs installed on the computer, such as Claude Code. The consent page then shows a warning, because any program of this computer could receive the access. Remove `localhost` and `127.0.0.1` if nobody uses them.

## Connected applications

In **My account**, the **Connected applications** block explains how to connect an AI and lists those the user has accepted. "Revoke" cuts the access immediately. The "forgotten password" link revokes them all: see [Forgotten or changed password](jetons.md#forgotten-or-changed-password).

The module **MCP > Connected applications** shows those of all the accounts, read-only. Its role is `ROLE_MCP_APPLICATIONS`. It disappears when OAuth is disabled.

## Durations

| Option | Default | Limits | Role |
|--------|------------|---------|------|
| `access_token_lifetime` | 3600 (1 hour) | 300 to 86400 | Access of the application |
| `refresh_token_lifetime` | 2592000 (30 days) | 3600 to 7776000 | Beyond that, without use, the user must reconnect the application |
| `code_lifetime` | 60 | 10 to 600 | Time to finish the connection |

They are all in seconds. The application renews its access by itself.

## Clean up every day

```bash
php bin/console austral:mcp:oauth:purge
```

Run this command once a day. It deletes the expired codes and accesses, the revoked authorizations, and the applications without an authorization after 30 days (`purge.unused_client_days`). It does not touch the personal tokens.

## Limit the registrations

An application registers itself before it asks for the consent. Each IP address is entitled to 20 registrations per hour, refused ones included. The users of the same online AI share its IP addresses: increase this number if they are numerous.

```yaml
# config/packages/framework.yaml
framework:
    rate_limiter:
        austral_mcp_oauth_registration:
            policy: sliding_window
            limit: 100
            interval: '1 hour'
```

## Details of the protocol

> For those who write an MCP client.

- OAuth 2.1, authorization code with PKCE `S256` required.
- Public clients only, registered with Dynamic Client Registration (RFC 7591). No secret, no OpenID Connect, no Client ID Metadata Documents.
- The refresh token changes at each use. Presenting an old token, or the same code twice, revokes the whole authorization.
- `resource` (RFC 8707) is the address of the MCP server. A token obtained on one domain is refused on another.
- The response contains `iss` (RFC 9207).
- An insufficient right gives 403, with `error="insufficient_scope"` in `WWW-Authenticate`.

The addresses are in the [reference](reference.md#routes).
