# System emails

[Contents](README.md)

The back office sends emails itself, for the security of the accounts. With admin-bundle and design-bundle, the menu **Emails > System emails** lets you see them and change their texts.

| Email | Keyname of the template | Variables |
|-------|---------------|-----------|
| Change your password | `system-password-reset` | `%name%`, `%url%`, `%expires_at%` |
| Your login link | `system-login-link` | `%name%`, `%url%`, `%expires_at%` |
| Your login code | `system-two-factor-code` | `%name%`, `%code%`, `%expires_at%` |
| Two-factor authentication enabled | `system-two-factor-enabled` | `%name%`, `%method%` |
| Two-factor authentication changed | `system-two-factor-changed` | `%name%`, `%method%` |
| Two-factor authentication removed | `system-two-factor-disabled` | `%name%` |
| Passkey added to your account | `system-passkey-added` | `%name%`, `%passkey%`, `%date%` |
| Passkey removed from your account | `system-passkey-removed` | `%name%`, `%passkey%`, `%date%` |

They are only sent if the sender [`austral_admin.mail.from`](../../admin-bundle/en/connexion.md#the-emails) is set. Without it, the page shows a warning.

## Customize

| Button | Effect |
|--------|-------|
| Preview | Shows the email, with example values |
| Send me a test | Sends it to your address |
| Customize | Creates a template with the original text, in each language, and opens its form |
| Back to the original | Deletes your text |

The template is edited [like the others](administration.md#write-a-template), with its layout and its languages. Only its addresses cannot be changed: the email always goes to the user concerned.

## The link and the code

`%url%` and `%code%` give access to the account. The form checks them:

- they must be in the text;
- they are a visible text, or the **whole** address of a link or a button: `<a href="%url%">`;
- they are refused elsewhere: in the subject, an image, a form or a part of another address.

Otherwise, reading the email could give the account to another site.

## An email is always sent

The original text is sent when the template is disabled, does not exist in the language of the user, contains an error or does not pass the check. A template can therefore prevent nobody from signing in. The error is in the logs.

## The history

Each sending has its line in the [history](historique.md): sender, recipient, subject, status. The content is **never** kept, and the email cannot be sent again. With `history.anonymize`, the address is masked.

## The rights

| Action | Role |
|--------|------|
| See the list | `ROLE_EMAIL_SYSTEM` |
| Preview | `ROLE_EMAIL_SYSTEM_PREVIEW` |
| Send yourself a test | `ROLE_EMAIL_SYSTEM_TEST` |
| Customize, change the text | `ROLE_EMAIL_SYSTEM_CUSTOMIZE`, with `ROLE_EMAIL_TEMPLATE_EDIT` |
| Restore: go back to the original | `ROLE_EMAIL_SYSTEM_RESTORE` |

> Whoever customizes these emails writes to all the users of the back office. Keep `ROLE_EMAIL_SYSTEM_CUSTOMIZE` for the administrators.

## Remove the page

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        email:
            children:
                system: { enabled: false }
```
