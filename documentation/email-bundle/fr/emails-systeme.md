# Les emails système

[Sommaire](README.md)

L'administration envoie elle-même des emails, pour la sécurité des comptes. Avec admin-bundle et design-bundle, le menu **Emails > Emails système** permet de les voir et de changer leurs textes.

| Email | Clé du modèle | Variables |
|-------|---------------|-----------|
| Changez votre mot de passe | `system-password-reset` | `%name%`, `%url%`, `%expires_at%` |
| Votre lien de connexion | `system-login-link` | `%name%`, `%url%`, `%expires_at%` |
| Votre code de connexion | `system-two-factor-code` | `%name%`, `%code%`, `%expires_at%` |
| Double authentification activée | `system-two-factor-enabled` | `%name%`, `%method%` |
| Double authentification modifiée | `system-two-factor-changed` | `%name%`, `%method%` |
| Double authentification retirée | `system-two-factor-disabled` | `%name%` |
| Passkey ajoutée à votre compte | `system-passkey-added` | `%name%`, `%passkey%`, `%date%` |
| Passkey retirée de votre compte | `system-passkey-removed` | `%name%`, `%passkey%`, `%date%` |

Ils partent seulement si l'expéditeur [`austral_admin.mail.from`](../../admin-bundle/fr/connexion.md#les-emails) est réglé. Sans lui, la page affiche un avertissement.

## Personnaliser

| Bouton | Effet |
|--------|-------|
| Aperçu | Montre l'email, avec des valeurs d'exemple |
| M'envoyer un test | L'envoie à votre adresse |
| Personnaliser | Crée un modèle avec le texte d'origine, dans chaque langue, et ouvre son formulaire |
| Revenir à l'original | Supprime votre texte |

Le modèle se modifie [comme les autres](administration.md#écrire-un-modèle), avec son gabarit et ses langues. Seules ses adresses ne se changent pas : l'email va toujours à l'utilisateur concerné.

## Le lien et le code

`%url%` et `%code%` donnent accès au compte. Le formulaire les contrôle :

- ils doivent être dans le texte ;
- ce sont un texte visible, ou l'adresse **entière** d'un lien ou d'un bouton : `<a href="%url%">` ;
- ils sont refusés ailleurs : dans l'objet, une image, un formulaire ou une partie d'une autre adresse.

Sinon, lire l'email pourrait donner le compte à un autre site.

## Un email part toujours

Le texte d'origine est envoyé quand le modèle est désactivé, n'existe pas dans la langue de l'utilisateur, contient une erreur ou ne passe pas le contrôle. Un modèle ne peut donc empêcher personne de se connecter. L'erreur est dans les logs.

## L'historique

Chaque envoi a sa ligne dans l'[historique](historique.md) : expéditeur, destinataire, objet, statut. Le contenu n'est **jamais** gardé, et l'email ne peut pas être renvoyé. Avec `history.anonymize`, l'adresse est masquée.

## Les droits

| Action | Rôle |
|--------|------|
| Voir la liste | `ROLE_EMAIL_SYSTEM` |
| Aperçu | `ROLE_EMAIL_SYSTEM_PREVIEW` |
| S'envoyer un test | `ROLE_EMAIL_SYSTEM_TEST` |
| Personnaliser, modifier le texte | `ROLE_EMAIL_SYSTEM_CUSTOMIZE`, avec `ROLE_EMAIL_TEMPLATE_EDIT` |
| Restaurer : revenir à l'original | `ROLE_EMAIL_SYSTEM_RESTORE` |

> Celui qui personnalise ces emails écrit à tous les utilisateurs de l'administration. Gardez `ROLE_EMAIL_SYSTEM_CUSTOMIZE` pour les administrateurs.

## Retirer la page

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        email:
            children:
                system: { enabled: false }
```
