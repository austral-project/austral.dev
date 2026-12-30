# Preview and webhook

[Contents](README.md)

## Read the drafts

A token has one of these two rights:

| Content read | What the API gives |
|--------------|--------------------|
| Published content | What the site shows |
| Published content and drafts | In addition, the drafts and the protected pages |

For the preview, create a second token with the second right, in the back office, module **API > API tokens**, or on the command line:

```bash
php bin/console austral:api:token:create "Preview of the site" --days=30 --preview
```

The token is shown **only once**. It lasts 90 days if you say nothing, 365 at most.

Send it in a header:

```bash
curl -H "Authorization: Bearer austral_api_0123…" https://www.example.com/api/v1/pages?url=/recipes
```

- A response with the drafts is never cached.
- An expired or revoked token answers 401, never the public content: you see the problem right away.

> **Keep the token on the server of your front end**, in an environment variable. In the browser, any visitor could read your drafts.

To see and remove the tokens:

```bash
php bin/console austral:api:token:list
php bin/console austral:api:token:revoke <id>
```

## Be told about a change

The webhook calls your front end when a page is created, changed, published or deleted. Changing only one of its blocks, its title or its address counts too. Your front end can then build the page concerned again.

### 1. Install

```bash
composer require symfony/http-client
```

### 2. Give the address to call

| Where | For |
|----|------|
| The record of a [site](../../domain-bundle/en/administration.md), "API (headless front-end)" part | One webhook per site |
| `AUSTRAL_API_WEBHOOK_URL` and `AUSTRAL_API_WEBHOOK_SECRET` | A single address, without domain-bundle or when no site has its own |

In the record, leave "Key of the signature" empty: a key is created when saving. Copy it to the configuration of your front end.

### 3. Receive the call

```json
{"event": "updated", "type": "pages", "id": "0193…", "urls": ["https://www.example.com/recipes"], "domain": "0193…", "date": "2026-06-01T10:00:00+00:00"}
```

`event` is `created`, `updated` or `deleted`. The `X-Austral-Signature` header proves that the call really comes from your site. Always check it:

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

### 4. Try again after a failure

With Messenger, send the calls in the background: the [worker](../../tools-bundle/en/worker-messenger.md) tries again those that fail.

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        routing:
            Austral\ApiBundle\Webhook\Message\WebhookMessage: async
```

Without Messenger, the call is sent at the end of the request, only once. A failure is recorded in the logs and never prevents saving.
