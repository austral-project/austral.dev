# Les jetons personnels

[Sommaire](README.md)

Un jeton personnel relie une IA à un compte. L'IA l'envoie à chaque demande, dans un en-tête :

```
Authorization: Bearer austral_mcp_…
```

Il convient aux outils où l'on règle soi-même cet en-tête, comme Claude Code. Pour les autres, voir [OAuth](oauth.md).

> Un jeton vaut un mot de passe. Ne l'écrivez ni dans le dépôt, ni dans une adresse. Un jeton passé dans l'adresse est d'ailleurs refusé.

## Dans Mon compte

Chaque administrateur gère ses jetons dans **Mon compte**, bloc **Jetons MCP** :

1. Il donne un nom, par exemple « Claude sur mon portable », et une durée en jours.
2. La page suivante montre le jeton, l'adresse du serveur et la commande pour Claude Code. **C'est la seule fois où le jeton est visible.**
3. Il peut le révoquer à tout moment. Un jeton révoqué reste dans la liste jusqu'à sa suppression.

## En ligne de commande

```bash
php bin/console austral:mcp:token:create vous@example.com --name="Claude" --days=30
php bin/console austral:mcp:token:list                    # tous les jetons
php bin/console austral:mcp:token:list vous@example.com   # ceux d'un compte
php bin/console austral:mcp:token:revoke <id>             # l'id est donné par la liste
```

Le compte se désigne par son email, son identifiant de connexion ou son id. La liste affiche son email.

| Option de `create` | Par défaut | Limite |
|--------------------|------------|--------|
| `--name` | `MCP` | 100 caractères |
| `--days` | `90` | De 1 à 365 |

Un jeton expire toujours : prévoyez de le remplacer.

## Quand un jeton cesse de marcher

| Événement | Effet |
|-----------|-------|
| Date d'expiration passée | Refusé |
| Jeton révoqué | Refusé dès la demande suivante |
| Compte désactivé | Refusé, tant que le compte n'est pas réactivé |
| Compte supprimé | Jeton supprimé |
| Droits du compte modifiés | L'IA a les nouveaux droits dès la demande suivante |
| Mot de passe réinitialisé avec « mot de passe oublié » | Tous les jetons du compte sont révoqués |
| **Mot de passe changé autrement** | **Le jeton marche toujours** |

Un jeton refusé donne une réponse 401.

### Mot de passe oublié ou changé

Le lien « mot de passe oublié » coupe **tous les accès MCP du compte** : jetons personnels, applications connectées, et connexions en cours. Cela vaut dans l'administration comme dans votre espace membre. Les autres comptes ne sont pas touchés. L'utilisateur crée ensuite un nouveau jeton et reconnecte ses applications.

Un changement volontaire ne coupe rien, qu'il soit fait dans « Mon compte », par un administrateur, en ligne de commande ou par votre code.

> Après le vol d'un mot de passe, le changer ne suffit donc pas. Révoquez aussi les accès :
>
> - l'utilisateur, dans **Mon compte**, blocs **Jetons MCP** et **Applications connectées** ;
> - pour les jetons d'un autre compte, `austral:mcp:token:list <compte>` puis `austral:mcp:token:revoke <id>`.
>
> Pour les applications d'un autre compte, il n'y a pas de commande : demandez-lui de passer par « mot de passe oublié », ou désactivez le compte.

## Surveiller

Le module **MCP > Jetons MCP** montre les jetons de tous les comptes : nom, début du jeton, dates, dernière utilisation, état. Il est en lecture seule. Pour révoquer le jeton de quelqu'un d'autre, passez par la commande.

Seul un compte root voit ce module. Pour l'ouvrir à un groupe, donnez-lui le rôle `ROLE_MCP_TOKENS`. Pour le retirer :

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    modules:
        mcp:
            children:
                tokens: { enabled: false }
```

La date de dernière utilisation est enregistrée au plus une fois par minute.

## Depuis votre code

Le service `Austral\McpBundle\Security\AccessTokenIssuer` crée un jeton avec les mêmes règles :

```php
$issued = $this->issuer->issue($user, 'Claude', 30);
$issued->token;    // le jeton, à donner tout de suite
$issued->entity;   // ce qui est enregistré : sans le jeton
```

`revoke($issued->entity)` le révoque.
