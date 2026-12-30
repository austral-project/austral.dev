# Back office and deployments

[Contents](README.md)

With admin-bundle, three functions are added. Only the first one needs a setting of the hub, the last one a key.

| Situation | What the administrator sees |
|-----------|------------------------------|
| Another person opens the same record | Their initials and their name, at the bottom of the page |
| Another person deletes the open record | A banner, with a link to the list |
| The site is being deployed | A banner, until the end |

## See who is on the same record

1. Enable the `subscriptions` option of the hub:

   ```
   # Caddyfile of the hub
   mercure {
     # ...
     subscriptions
   }
   ```

2. Enable it in Austral:

   ```yaml
   # config/packages/austral_notify.yaml
   austral_notify:
       mercure:
           subscriptions: true
   ```

3. Install symfony/http-client, if it is missing. It reads the list of the people already present. Without it, only the next arrivals are seen.

The signed-in person does not see themselves. A person with several tabs appears once.

> It is information, not a lock: two people can save the same record, and the last one wins.

### The name shown

| User | Shown |
|-------------|-----------|
| Of security-bundle | First name and last name, or username, with the color of their avatar |
| Other | "Another user". Their identifier is never sent, only a fingerprint |

## Deleted record

Nothing to set. The other tabs open on the record receive a banner "This element has been deleted by another user.". The page stays in place, so that the person can copy their text.

Only the deletions **made in the back office** are announced. "Delete all" sends one message for 500 records.

## Announce a deployment

Your deployment script tells the back office before and after.

### 1. Create the key

```bash
openssl rand -hex 32
```

```dotenv
# .env.local
AUSTRAL_NOTIFY_DEPLOYMENT_KEY=the-key-you-got
```

At least 32 characters are needed. Without a key, or with a key that is too short, the addresses answer 404.

### 2. Call the two addresses

```bash
curl -X POST -H "X-Austral-Deployment-Key: $KEY" https://www.example.com/_austral/notify/deployment/start
# ... deployment ...
curl -X POST -H "X-Austral-Deployment-Key: $KEY" https://www.example.com/_austral/notify/deployment/stop
```

| Response | Meaning |
|---------|------|
| 200 | Saved. The message to the open pages is sent next, its failure is only in the logs |
| 403 | Wrong or missing key |
| 404 | No valid key on the server |
| 405 | Call in `GET` |
| 500 | The cache could not be written |

A page opened during the deployment also shows the banner.

If `austral_notify.mercure.domain` is empty, call the domain on which your administrators work.

### 3. Choose a cache that stays

The state is kept in `cache.app`, on the server. A deployment that clears this cache or changes container removes the banner too early. Give a shared cache:

```yaml
framework:
    cache:
        pools:
            cache.austral_notify:
                adapter: cache.adapter.redis
                provider: '%env(REDIS_URL)%'

austral_notify:
    deployment:
        cache_pool: cache.austral_notify
```

A deployment that never ends is forgotten after one hour (`deployment.max_duration`).

### 4. Protect the addresses

Call them in HTTPS: the key is in a header.

Limit the number of calls, for example with nginx (to adapt to your configuration):

```nginx
# in http { }
limit_req_zone $binary_remote_addr zone=austral_notify_deployment:1m rate=6r/m;

# in server { }
location ^~ /_austral/notify/deployment/ {
    limit_req zone=austral_notify_deployment burst=2 nodelay;
    try_files $uri /index.php$is_args$args;
}
```

If your whole site needs a login, open these addresses before your other rules:

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/_austral/notify/deployment/, roles: PUBLIC_ACCESS }
        # ...
```

## Check the configuration

The configuration page of the back office has a "Notifications" category: asynchronous sending, state of the worker, address of the hub, contexts, active subscriptions and deployment routes.

It does not test the hub: it shows its address, without calling it.

## Change what is shown

- The texts are in the `austral` domain, under [`notify.`](reference.md#texts-to-translate).
- The list of the people is replaced in `templates/bundles/AustralNotifyBundle/admin/multi-user/multi-user.html.twig`. Keep the attributes `data-notify-…` and `data-multi-user`, read by the script.
