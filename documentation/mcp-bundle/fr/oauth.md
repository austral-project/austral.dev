# OAuth

[Sommaire](README.md)

Avec OAuth, l'utilisateur ajoute l'adresse du site dans son IA, se connecte à l'administration et accepte. Il n'a pas de jeton à copier. C'est ce que demandent les connecteurs de Claude et de ChatGPT.

## L'activer

```yaml
# config/packages/austral_mcp.yaml
austral_mcp:
    oauth:
        enabled: true
```

La recette l'active déjà. Sans elle, OAuth est désactivé par défaut.

Il faut aussi :

- le firewall `austral_mcp_oauth` de l'[installation](README.md#2-le-firewall) ;
- `framework.trusted_hosts`, avec les domaines du site ;
- HTTPS.

Sur `localhost`, les deux derniers ne sont pas nécessaires. Pour vérifier, ouvrez `https://www.example.com/.well-known/oauth-authorization-server` : vous devez voir du JSON.

> Une erreur 404 à cette adresse signifie qu'une condition manque. Derrière un proxy qui gère HTTPS, réglez `framework.trusted_proxies`, avec les adresses de vos vrais proxys seulement. Si `trusted_hosts` manque, un avertissement est écrit dans les logs.

## Connecter une IA

1. Dans **Mon compte**, bloc **Applications connectées**, copiez l'adresse du serveur MCP. Les étapes y sont rappelées.
2. Dans l'IA, ajoutez un connecteur MCP personnalisé et collez l'adresse.
3. L'IA ouvre l'administration. L'utilisateur se connecte s'il ne l'est pas.
4. Une page montre le nom de l'application, son adresse et les droits demandés. L'utilisateur accepte ou refuse.

Le nom vient de l'application elle-même : il est marqué « non vérifié ». Regardez surtout son adresse avant d'accepter.

L'utilisateur doit avoir accès à l'administration. S'il était reconnu grâce à « se souvenir de moi », il doit se reconnecter.

## Lecture ou écriture

| Droit | Outils permis |
|-------|---------------|
| `mcp:read` | `list`, `get` et les outils en `McpReadOnlyToolInterface` |
| `mcp:write` | Tous, lecture comprise |

Sur la page d'accord, l'utilisateur peut décocher l'écriture. Ces droits limitent l'application, ils n'ajoutent jamais rien à ceux de l'utilisateur. Pour les changer, il révoque l'application et la reconnecte.

Un jeton personnel a toujours les deux.

## Autoriser une autre application

Une application n'est acceptée que si son adresse de retour est sur un domaine connu :

```yaml
austral_mcp:
    oauth:
        allowed_redirect_hosts: [ claude.ai, chatgpt.com, localhost, 127.0.0.1, ia.example.org ]
```

**Votre liste remplace celle par défaut** : reprenez les quatre premières valeurs si vous en avez besoin. Le port ne compte pas.

`localhost` sert aux programmes installés sur l'ordinateur, comme Claude Code. La page d'accord affiche alors un avertissement, car n'importe quel programme de cet ordinateur pourrait recevoir l'accès. Retirez `localhost` et `127.0.0.1` si personne ne s'en sert.

## Applications connectées

Dans **Mon compte**, le bloc **Applications connectées** explique comment connecter une IA et liste celles que l'utilisateur a acceptées. « Révoquer » coupe l'accès immédiatement. Le lien « mot de passe oublié » les révoque toutes : voir [Mot de passe oublié ou changé](jetons.md#mot-de-passe-oublié-ou-changé).

Le module **MCP > Applications connectées** montre celles de tous les comptes, en lecture seule. Son rôle est `ROLE_MCP_APPLICATIONS`. Il disparaît quand OAuth est désactivé.

## Durées

| Option | Par défaut | Limites | Rôle |
|--------|------------|---------|------|
| `access_token_lifetime` | 3600 (1 heure) | 300 à 86400 | Accès de l'application |
| `refresh_token_lifetime` | 2592000 (30 jours) | 3600 à 7776000 | Au-delà, sans utilisation, l'utilisateur doit reconnecter l'application |
| `code_lifetime` | 60 | 10 à 600 | Temps pour terminer la connexion |

Toutes sont en secondes. L'application renouvelle son accès seule.

## Nettoyer chaque jour

```bash
php bin/console austral:mcp:oauth:purge
```

Lancez cette commande une fois par jour. Elle supprime les codes et les accès expirés, les autorisations révoquées, et les applications sans autorisation après 30 jours (`purge.unused_client_days`). Elle ne touche pas aux jetons personnels.

## Limiter les inscriptions

Une application s'inscrit elle-même avant de demander l'accord. Chaque adresse IP a droit à 20 inscriptions par heure, refusées comprises. Les utilisateurs d'une même IA en ligne partagent ses adresses IP : augmentez ce nombre s'ils sont nombreux.

```yaml
# config/packages/framework.yaml
framework:
    rate_limiter:
        austral_mcp_oauth_registration:
            policy: sliding_window
            limit: 100
            interval: '1 hour'
```

## Détails du protocole

> Pour ceux qui écrivent un client MCP.

- OAuth 2.1, code d'autorisation avec PKCE `S256` obligatoire.
- Clients publics seulement, inscrits par Dynamic Client Registration (RFC 7591). Pas de secret, pas d'OpenID Connect, pas de Client ID Metadata Documents.
- Le jeton de renouvellement change à chaque usage. Présenter un ancien jeton, ou deux fois le même code, révoque toute l'autorisation.
- `resource` (RFC 8707) est l'adresse du serveur MCP. Un jeton obtenu sur un domaine est refusé sur un autre.
- La réponse contient `iss` (RFC 9207).
- Un droit insuffisant donne 403, avec `error="insufficient_scope"` dans `WWW-Authenticate`.

Les adresses sont dans la [référence](reference.md#routes).
