# Prévisualisation et webhook

[Sommaire](README.md)

## Lire les brouillons

Un jeton a l'un de ces deux droits :

| Contenus lus | Ce que l'API donne |
|--------------|--------------------|
| Contenus publiés | Ce que montre le site |
| Contenus publiés et brouillons | En plus, les brouillons et les pages protégées |

Pour la prévisualisation, créez un second jeton avec le second droit, dans l'administration, module **API > Jetons de l'API**, ou en ligne de commande :

```bash
php bin/console austral:api:token:create "Prévisualisation du site" --days=30 --preview
```

Le jeton est affiché **une seule fois**. Il dure 90 jours si vous ne dites rien, 365 au plus.

Envoyez-le dans un en-tête :

```bash
curl -H "Authorization: Bearer austral_api_0123…" https://www.example.com/api/v1/pages?url=/recettes
```

- Une réponse avec les brouillons n'est jamais gardée en cache.
- Un jeton expiré ou révoqué répond 401, jamais le contenu public : vous voyez tout de suite le problème.

> **Gardez le jeton sur le serveur de votre front**, dans une variable d'environnement. Dans le navigateur, tout visiteur pourrait lire vos brouillons.

Pour voir et retirer les jetons :

```bash
php bin/console austral:api:token:list
php bin/console austral:api:token:revoke <id>
```

## Être prévenu d'un changement

Le webhook appelle votre front quand une page est créée, modifiée, publiée ou supprimée. Changer un seul de ses blocs, son titre ou son adresse compte aussi. Votre front peut alors refaire la page concernée.

### 1. Installer

```bash
composer require symfony/http-client
```

### 2. Donner l'adresse à appeler

| Où | Pour |
|----|------|
| La fiche d'un [site](../../domain-bundle/fr/administration.md), partie « API (front headless) » | Un webhook par site |
| `AUSTRAL_API_WEBHOOK_URL` et `AUSTRAL_API_WEBHOOK_SECRET` | Une seule adresse, sans domain-bundle ou quand aucun site n'a la sienne |

Dans la fiche, laissez « Clé de la signature » vide : une clé est créée à l'enregistrement. Copiez-la dans la configuration de votre front.

### 3. Recevoir l'appel

```json
{"event": "updated", "type": "pages", "id": "0193…", "urls": ["https://www.example.com/recettes"], "domain": "0193…", "date": "2026-06-01T10:00:00+00:00"}
```

`event` vaut `created`, `updated` ou `deleted`. L'en-tête `X-Austral-Signature` prouve que l'appel vient bien de votre site. Vérifiez-le toujours :

```js
// app/api/revalidate/route.js (Next.js)
import { createHmac, timingSafeEqual } from 'node:crypto';
import { revalidatePath } from 'next/cache';

export async function POST(request) {
  const body = await request.text();
  const expected = 'sha256=' + createHmac('sha256', process.env.AUSTRAL_WEBHOOK_SECRET).update(body).digest('hex');
  const given = request.headers.get('x-austral-signature') ?? '';
  if (given.length !== expected.length || !timingSafeEqual(Buffer.from(given), Buffer.from(expected))) {
    return new Response(null, { status: 401 });
  }
  for (const url of JSON.parse(body).urls) {
    revalidatePath(new URL(url).pathname);
  }

  return Response.json({ revalidated: true });
}
```

### 4. Réessayer après un échec

Avec Messenger, envoyez les appels en arrière-plan : le [worker](../../tools-bundle/fr/worker-messenger.md) recommence ceux qui échouent.

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        routing:
            Austral\ApiBundle\Webhook\Message\WebhookMessage: async
```

Sans Messenger, l'appel part à la fin de la requête, une seule fois. Un échec est noté dans les journaux et n'empêche jamais l'enregistrement.
