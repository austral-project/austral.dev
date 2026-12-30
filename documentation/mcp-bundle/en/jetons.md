# Personal tokens

[Contents](README.md)

A personal token links an AI to an account. The AI sends it with each request, in a header:

```
Authorization: Bearer austral_mcp_…
```

It suits the tools where you set this header yourself, such as Claude Code. For the others, see [OAuth](oauth.md).

> A token is worth a password. Write it neither in the repository, nor in an address. A token passed in the address is refused anyway.

## In My account

Each administrator manages their tokens in **My account**, **MCP tokens** block:

1. They give a name, for example "Claude on my laptop", and a duration in days.
2. The next page shows the token, the address of the server and the command for Claude Code. **This is the only time the token is visible.**
3. They can revoke it at any time. A revoked token stays in the list until it is deleted.

## On the command line

```bash
php bin/console austral:mcp:token:create you@example.com --name="Claude" --days=30
php bin/console austral:mcp:token:list                    # all the tokens
php bin/console austral:mcp:token:list you@example.com    # those of an account
php bin/console austral:mcp:token:revoke <id>             # the id is given by the list
```

The account is given by its email, its username or its id. The list shows its email.

| Option of `create` | Default | Limit |
|--------------------|------------|--------|
| `--name` | `MCP` | 100 characters |
| `--days` | `90` | From 1 to 365 |

A token always expires: plan to replace it.

## When a token stops working

| Event | Effect |
|-----------|-------|
| Expiration date passed | Refused |
| Token revoked | Refused from the next request |
| Account disabled | Refused, as long as the account is not enabled again |
| Account deleted | Token deleted |
| Rights of the account changed | The AI has the new rights from the next request |
| Password reset with "forgotten password" | All the tokens of the account are revoked |
| **Password changed in another way** | **The token still works** |

A refused token gives a 401 response.

### Forgotten or changed password

The "forgotten password" link cuts **all the MCP accesses of the account**: personal tokens, connected applications, and connections in progress. This applies in the back office as well as in your member area. The other accounts are not affected. The user then creates a new token and reconnects their applications.

A voluntary change cuts nothing, whether it is made in "My account", by an administrator, on the command line or by your code.

> After the theft of a password, changing it is therefore not enough. Also revoke the accesses:
>
> - the user, in **My account**, blocks **MCP tokens** and **Connected applications**;
> - for the tokens of another account, `austral:mcp:token:list <account>` then `austral:mcp:token:revoke <id>`.
>
> For the applications of another account, there is no command: ask its owner to use "forgotten password", or disable the account.

## Monitor

The module **MCP > MCP tokens** shows the tokens of all the accounts: name, start of the token, dates, last use, state. It is read-only. To revoke the token of someone else, use the command.

Only a root account sees this module. To open it to a group, give it the role `ROLE_MCP_TOKENS`. To remove it:

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        mcp:
            children:
                tokens: { enabled: false }
```

The date of last use is saved once per minute at most.

## From your code

The service `Austral\McpBundle\Security\AccessTokenIssuer` creates a token with the same rules:

```php
$issued = $this->issuer->issue($user, 'Claude', 30);
$issued->token;    // the token, to hand over right away
$issued->entity;   // what is saved: without the token
```

`revoke($issued->entity)` revokes it.
