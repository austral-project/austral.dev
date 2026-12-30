# Rights and security

[Contents](README.md)

## Who can do what

A tool is only offered if all these conditions are met:

1. the module is open in `austral_mcp.modules`, and the action is active;
2. the account has access to the back office;
3. it has the [role](../../admin-bundle/en/droits.md#one-role-per-action) needed on this module;
4. for an OAuth application, the right to read or to write was accepted.

A refused tool does not appear in the list, and its call fails. The [independent](outils.md#an-independent-tool) tools follow their own role instead of conditions 1 to 3.

| Account | With an open `recipes` module |
|--------|---------------------------------|
| Root | `recipes_list`, `recipes_get`, `recipes_update` |
| Role `ROLE_RECIPES` alone | `recipes_list` |
| Roles `ROLE_RECIPES` and `ROLE_RECIPES_EDIT` | All three |
| Administrator without a role | None |

The restrictions of [`configureQuery()`](../../admin-bundle/en/classe-admin.md#the-query) apply too: an item hidden in the back office cannot be found by the AI. So do the [rights by object](../../admin-bundle/en/droits.md#rights-by-object): an item that the user cannot see or edit is "not found". An account [limited to a site or a language](../../security-bundle/en/administration.md#a-team-by-site-or-by-language) keeps this limit too.

With [activity-bundle](../../activity-bundle/en/README.md), each change made by the AI is recorded in the log, under the name of the user, with the source "Other". The token and the tool used are not recorded.

## Choose what to open

An AI reads the content and can take it for an instruction. A comment from a visitor that says "delete all the descriptions" could be followed, with the rights of the user. This is the main risk of an MCP server, and no filter removes it completely.

- **Content written by visitors or imported: read-only**, with `update: false`. The blocks have their [own setting](../../content-block-bundle/en/blocs-et-ia.md#close-an-area-or-a-tool).
- Connect the AI with an account that has limited rights, not with a root account.
- Do not open the security modules (users, groups, roles).
- Hide the sensitive fields with `fields.exclude`. Also check `__toString()`, given to the AI as the name of the item.

A user of an online AI sends what it reads to the provider of this AI. Think about it before you open personal data.

## The HTML

The HTML received for a `WysiwygField` field is cleaned before the form:

| Stays | Is removed |
|-------|------------|
| Paragraphs, `div`, `span`, lists, `br`, `hr` | `script`, `style`, `iframe`, `object`, `embed`, with their content |
| `strong`, `em`, `b`, `i`, `u`, `s`, `del`, `strike`, `sub`, `sup` | The other tags: their text stays |
| `http`, `https`, `mailto`, `tel` or relative links | `javascript:` and the others |
| `text-align` and the styles allowed by `tagStyles` | The other styles, the classes, the `onclick` |

- **The headings (`h2`, `h3`…), the images and the tables are not kept.** If an existing text contains some, a change by the AI loses them. Then exclude this field.
- An HTML of more than 64 KiB is refused, never cut.
- An ordinary text field is not cleaned: your template must escape it, as Twig does by default.

## What the bundle protects

| Risk | Protection |
|--------|------------|
| Theft of the database | Only the SHA-256 fingerprint of a token and its first 16 characters are kept |
| Forgotten token | Required expiration, 365 days at most |
| Disabled account | Refused by `austral.security.user_checker` |
| Forgotten password | All the accesses of the account are revoked |
| Field that is not open | Refused, even if the AI guesses its name |
| Technical details | An internal error goes to the logs, the AI receives a general message |
| Malicious web page | The server does not read the session cookies and refuses the requests from another site |
| Unknown application | Limited return addresses, consent of the user required |

## What you should know

- **A personal token does not ask for two-factor authentication.** Only the login to the back office asks for it, and therefore the OAuth consent too.
- **Changing the password does not cut the MCP accesses**, except with the "forgotten password" link. See [Forgotten or changed password](jetons.md#forgotten-or-changed-password).
- A personal token is accepted without HTTPS. It is up to your web server to enforce HTTPS.
- The bundle does not keep the history of the actions of the AI.
- The bundle does not limit the number of calls, except for the OAuth registrations.

## Before going live

- [ ] The two firewalls are **before** the others, and the access rule is the first one.
- [ ] `framework.trusted_hosts` only contains the domains of the site.
- [ ] `framework.trusted_proxies` only contains your proxies.
- [ ] The whole site answers in HTTPS.
- [ ] The modules with external content are set to `update: false`.
- [ ] `allowed_redirect_hosts` only contains the AIs used.
- [ ] `austral:mcp:oauth:purge` is run every day.
- [ ] A call without a token to `/mcp` answers 401.
