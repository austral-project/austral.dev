# La sécurité des pages

[Sommaire](README.md)

## Les en-têtes de sécurité

Le bundle ajoute ces en-têtes à toutes les pages :

| En-tête | Valeur | Protège contre |
|---------|--------|----------------|
| `X-Content-Type-Options` | `nosniff` | Un fichier lu comme un script |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | L'adresse complète de vos pages envoyée aux autres sites |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` | L'accès à la caméra, au micro et à la position |
| `Strict-Transport-Security` | `max-age=31536000` | Un retour en HTTP. Envoyé en HTTPS seulement |

Un en-tête déjà posé par votre contrôleur n'est jamais remplacé.

Pour en ajouter, en changer ou en retirer :

```yaml
austral_http:
    security_headers:
        default:
            X-Frame-Options: SAMEORIGIN                 # ajouté
            Permissions-Policy: 'geolocation=(self)'    # changé
            Referrer-Policy: ~                          # retiré
```

> **`Strict-Transport-Security` oblige le navigateur à rester en HTTPS pendant un an.** Avant la mise en production, vérifiez que tout le site fonctionne en HTTPS.
>
> Derrière un proxy ou un répartiteur de charge, réglez `framework.trusted_proxies`. Sinon, Symfony croit être en HTTP et l'en-tête n'est pas envoyé.

## La Content Security Policy

La Content Security Policy (CSP) dit au navigateur d'où peuvent venir les scripts, les styles et les images. Un script injecté par un pirate est alors bloqué.

Un réglage trop strict bloque aussi vos propres scripts. Avancez donc en deux temps.

### 1. Observer

```yaml
austral_http:
    content_security_policy:
        default:
            enabled: true
            report_only: true    # signale, ne bloque rien
            report: true         # enregistre les problèmes
```

C'est la configuration de la recette Austral. Les navigateurs envoient leurs rapports à l'adresse `/_austral/csp-report`, qui doit exister :

```yaml
# config/routes/austral_http.yaml
austral_http:
    resource: '@AustralHttpBundle/config/routes.yaml'
```

Sans cette route, aucun rapport n'est envoyé, et rien ne le signale. Les rapports arrivent dans les logs, canal `austral_csp`. La console du navigateur les montre aussi.

### 2. Bloquer

Quand il n'y a plus de rapport gênant :

```yaml
austral_http:
    content_security_policy:
        default:
            enabled: true
            report_only: false
            report: true
```

### La politique par défaut

| Directive | Autorisé |
|-----------|----------|
| `default-src` | Votre site |
| `script-src`, `style-src` | Votre site, et le code signé par un [nonce](#écrire-un-script-ou-un-style-dans-un-template) |
| `img-src` | Votre site et les images `data:` |
| `frame-ancestors` | Votre site : personne d'autre ne peut l'afficher dans une iframe |
| `base-uri` | Votre site |
| `object-src` | Rien |

### Autoriser un service extérieur

```yaml
austral_http:
    content_security_policy:
        default:
            directives:
                script-src: ["'self'", "'nonce'", 'https://www.googletagmanager.com']
                img-src:    ["'self'", 'data:', 'https://cdn.exemple.fr']
                frame-src:  ['https://www.youtube-nocookie.com']
```

> **Votre liste remplace la liste par défaut.** N'oubliez pas de répéter `'self'` et `'nonce'`. Les mots entre apostrophes gardent leurs apostrophes.

`false` retire une directive : `frame-ancestors: false`.

### Des règles différentes pour l'admin et pour le site

`admin` et `website` reprennent tout ce qu'ils ne redéfinissent pas de `default` :

```yaml
austral_http:
    content_security_policy:
        default:
            enabled: true
        website:
            directives:
                img-src: ["'self'", 'data:', 'https://cdn.exemple.fr']
        admin:
            report_only: true
```

`security_headers` fonctionne de la même façon.

Une page peut aussi avoir sa propre politique : posez l'en-tête `Content-Security-Policy` dans le contrôleur, le bundle n'y touchera pas.

## Écrire un script ou un style dans un template

Avec la CSP, le navigateur refuse le code écrit directement dans la page, sauf s'il porte le **nonce** du jour : un code aléatoire, nouveau à chaque réponse.

```twig
<script nonce="{{ austral_csp_nonce() }}">
  console.log('autorisé');
</script>

<style nonce="{{ austral_csp_nonce() }}">
  .titre { color: red }
</style>
```

| À éviter | À la place |
|----------|------------|
| `<script>…</script>` sans nonce | Ajoutez le nonce, ou un fichier `.js` |
| `<a onclick="…">` | `addEventListener()` dans un fichier `.js` |
| `<p style="color: red">` | Une classe CSS |

Un nonce ne protège pas les attributs `onclick` et `style` : ils sont toujours refusés.

> - `APP_SECRET` est obligatoire. S'il est vide, `austral_csp_nonce()` lève une erreur.
> - N'utilisez cette fonction que dans une page web normale. Dans un email, un PDF ou une réponse envoyée au fil de l'eau (`StreamedResponse`), le nonce n'est pas remplacé.
> - Un fragment de page gardé en cache par Austral fonctionne : le nonce est mis au dernier moment.
> - Une page gardée par un cache HTTP partagé (CDN, Varnish) a le même nonce pour tous les visiteurs, tant qu'elle reste en cache.

En PHP, `CspNonce::get()` donne le nonce de la requête.

## Avant la mise en production

1. **Firewall :** `/_austral/csp-report` doit rester accessible sans connexion. C'est le navigateur qui l'appelle.

2. **Alertes :** tout le monde peut envoyer un rapport. Retirez le canal `austral_csp` des alertes par email ou Slack :

   ```yaml
   # config/packages/monolog.yaml
   monolog:
       handlers:
           mail:
               # ...
               channels: ['!austral_csp']
   ```

3. **Données personnelles :** les paramètres des adresses sont retirés des rapports, mais pas leur chemin. Une adresse comme `/client/dupont` y apparaît.

4. **log-bundle** n'enregistre par défaut qu'à partir du niveau `error`, et les rapports sont au niveau `warning`. Changez `content_security_policy_report.log_level` pour les y voir.
