# Go live

[Contents](README.md)

- On a server with PHP: follow this page in order.
- With the Docker images of the project: read the variables and the configuration, then go to [With Docker](#with-docker).

## The variables

| Variable | Value in production |
|----------|----------------------|
| `APP_ENV` | `prod` |
| `APP_SECRET` | `openssl rand -hex 16`. **When it is empty, the login page of the back office answers 500** |
| `DATABASE_URL` | The real database, with the real version of the server |
| `DEFAULT_URI` | The address of the site: `https://www.my-recipes.com`. Used for the links written outside a page |
| `AUSTRAL_HTTP_ENV` | `prod`. Another value on the other sites: `robots.txt` then blocks search engines there |
| `MAILER_DSN` | Your email server. `null://null` sends nothing |
| `AUSTRAL_TWO_FACTOR_KEY` | Only with [two-factor authentication](../../security-bundle/en/double-authentification.md) |

Put them in the environment of the server, in `.env.local` or in the [secrets of Symfony](https://symfony.com/doc/current/configuration/secrets.html). Never in the repository.

> Keep `APP_SECRET` from one deployment to the next, the same on every server of the site. If it changes, the remembered logins and the links sent by email no longer work. Clear the caches then: the pages kept have the address of their [images](../../entity-file-bundle/en/images.md#signed-addresses) signed with the old one.

## The configuration

```yaml
# config/packages/framework.yaml, to add
when@prod:
    framework:
        trusted_hosts: ['^www\.my-recipes\.com$']
        # Only behind a proxy (Traefik, Caddy, load balancer)
        trusted_proxies: 'private_ranges'
        trusted_headers: ['x-forwarded-for', 'x-forwarded-host', 'x-forwarded-proto', 'x-forwarded-port']
```

- `trusted_hosts` refuses the other host names (error 400). The links of the emails and the sitemap use the host of the request: without this list, an attacker can put their own there. Also add the hosts of your other domains and of the staging site.
- `trusted_proxies` gives Symfony the address of the visitor and the HTTPS. Without it, all the visitors share the same limit of password attempts, and [signing in with a phone](../../security-bundle/en/connexion-par-telephone.md#the-same-network) recognizes no network.

> `private_ranges` trusts the whole private network. If machines other than your proxy can reach PHP, write the address of the proxy.

Also set the sender of the emails, in `austral_email.yaml` (`defaults.vars`) and, for the forgotten password, in [`austral_admin.yaml`](../../admin-bundle/en/connexion.md#the-emails).

## Deploy

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console cache:clear
php bin/console austral:cache:rebuild
php bin/console austral:admin:roles --no-interaction
php bin/console messenger:stop-workers      # only with Messenger
```

- `npm ci` needs `vendor/`: some of the scripts come from the bundles. Run it after Composer. You can also build elsewhere and copy `public/build/`.
- `austral:cache:rebuild` clears the [Austral cache](../../cache-bundle/en/README.md#clear-the-cache). `cache:clear` is not enough when this cache is in Redis.
- Back up the database before the migrations.
- For a long update, show the [maintenance page](../../http-bundle/en/maintenance.md): you keep seeing the site.
- For a heavy migration or a restore, [close the whole site](../../http-bundle/en/maintenance.md#close-the-whole-site) with `austral:http:close`, then open it again with `austral:http:open`.
- After an update of Austral, also clear the HTTP cache or the CDN placed in front of the site.
- Run the migrations **before** you open the new code to visitors. Without the columns of the groups of security-bundle, no account that belongs to a group can sign in. Without the table of [trash-bundle](../../trash-bundle/en/README.md#installation), the lists fail.

At the first deployment, create an administrator, then the banner if you have a site:

```bash
php bin/console austral:security:user --email=you@example.com --root --create
php bin/console austral:website:hero-banner
```

The web server must point to `public/`, never to the root of the project. PHP writes in `var/`, `public/uploads/`, `public/thumbnail/` and `storage/`: these folders stay from one deployment to the next, except `var/`.

## The Messenger worker

Without a worker, emails are sent while the page loads. This is enough for a small site. Otherwise:

```bash
composer require symfony/messenger symfony/doctrine-messenger
```

```yaml
# config/packages/messenger.yaml
framework:
    messenger:
        failure_transport: failed
        transports:
            async: '%env(MESSENGER_TRANSPORT_DSN)%'
            failed: 'doctrine://default?queue_name=failed'
        routing:
            'Austral\EmailBundle\Message\EmailSenderMessage': async
```

Create the table of the queue with `doctrine:migrations:diff`, then keep the worker running with Supervisor or systemd:

```bash
php bin/console messenger:consume async --time-limit=3600 --memory-limit=256M
```

Austral checks that the worker is running. If it is stopped, the email is sent right away instead of waiting.

> **The site and the worker in two containers do not see each other**, and the emails are still sent right away, without a message. Give them a shared cache:
>
> ```yaml
> # config/packages/austral_tools.yaml
> framework:
>     cache:
>         pools:
>             austral.status.cache:
>                 adapter: cache.adapter.doctrine_dbal
>
> austral_tools:
>     status:
>         cache_pool: austral.status.cache
> ```
>
> Then run `doctrine:migrations:diff` to create its table.

Retries and failures: [Send in the background](../../email-bundle/en/arriere-plan.md).

## The scheduled tasks

| Command | When | Why |
|----------|-------|----------|
| `austral:log:purge` | Every day | Deletes the old errors that are fixed |
| `austral:log:report` | Every hour | Sends the new errors by email, if the [report is enabled](../../log-bundle/en/suivre.md#the-report-by-email) |
| `austral:mcp:oauth:purge` | Every day | With mcp-bundle |
| `austral:trash:purge` | Every day | With [trash-bundle](../../trash-bundle/en/corbeille.md#the-purge): permanently deletes the items that have been in the trash for more than 30 days |
| `austral:activity:purge` | Every day | With [activity-bundle](../../activity-bundle/en/journal.md#the-purge): deletes the entries of the log that are more than one year old |

```
15 3 * * * cd /var/www/my-recipes && php bin/console austral:log:purge
0 * * * * cd /var/www/my-recipes && php bin/console austral:log:report
```

`austral:log:report` only exists if the report is enabled.

## With Docker

`dc` is the alias created during the [installation](installer.md#2-write-the-secrets). On the server, clone the repository, write a `.env.docker.local` specific to this server, then:

```bash
dc up -d --build
```

```dotenv
# .env.docker.local
APP_SECRET=...
DATABASE_PASSWORD=...
DEFAULT_URI=https://www.my-recipes.com
MAILER_DSN=smtp://user:password@smtp.example.com:587
HTTPS=auto
# Only with two-factor authentication
AUSTRAL_TWO_FACTOR_KEY=...
```

**On the staging site, add `AUSTRAL_HTTP_ENV=preprod`.** The default value is `prod`, open to search engines.

`HTTPS=auto` is for a proxy that handles HTTPS. The `php` container applies the migrations and warms up the cache at each start, with `script-auto/run.sh`. The Austral cache, in the container, starts from zero.

> If a migration fails, PHP starts anyway. Read `dc logs php` after each deployment.

The site can stay [closed](../../http-bundle/en/maintenance.md#close-the-whole-site) while the containers are replaced. Add a shared volume, mounted in every PHP service, and put the file there with `closed_file`:

```bash
dc exec -u www-data php php bin/console austral:http:close --retry-after=300
dc up -d --build
dc logs php                                      # did the migrations pass?
dc exec -u www-data php php bin/console austral:http:open
```

The folder of this volume must belong to `www-data`.

### What to add to `compose.yaml`

Only the variables written in `compose.yaml` go from `.env.docker.local` to the containers. The others keep the value of `.env`, copied into the image. To set one more on the server, add its line:

```yaml
x-php-environment: &php-environment
  RECAPTCHA_SECRET: ${RECAPTCHA_SECRET:-}
  # ... the existing lines
```

The worker and the tasks are two more services, with the same image:

```yaml
services:
  worker:
    image: ${PHP_IMAGE_NAME:-austral-php}
    user: www-data
    command: php bin/console messenger:consume async --time-limit=3600 --memory-limit=256M
    environment:
      <<: *php-environment
      SCRIPT_AUTO: "0"
    volumes: &php-volumes
      - uploads:/home/www-data/website/public/uploads
      - thumbnail:/home/www-data/website/public/thumbnail
      - storage:/home/www-data/website/storage
    healthcheck:
      disable: true
    depends_on:
      - php
    restart: unless-stopped

  cron:
    image: ${PHP_IMAGE_NAME:-austral-php}
    user: www-data
    command: supercronic /home/www-data/website/docker/crontab
    environment:
      <<: *php-environment
      SCRIPT_AUTO: "0"
    volumes: *php-volumes
    healthcheck:
      disable: true
    depends_on:
      - php
    restart: unless-stopped
```

```
# docker/crontab
15 3 * * * cd /home/www-data/website && php bin/console austral:log:purge
```

`SCRIPT_AUTO: "0"` prevents each service from running the migrations.

The files of the [private](../../entity-file-bundle/en/fichiers-prives.md) fields are in the `storage` volume. Only the PHP services have it: do not give it to `nginx`.

With several PHP containers, also move the [Austral cache](../../cache-bundle/en/README.md#choose-the-storage) and the sessions to Redis. This is also necessary if the worker or a task changes content shown on the site.

## Checklist

**Security**

- [ ] `APP_ENV=prod`, `APP_SECRET` long, random and outside the repository.
- [ ] HTTPS everywhere, and [`Strict-Transport-Security`](../../http-bundle/en/securite.md#the-security-headers) when everything works.
- [ ] `trusted_hosts` filled in, and `trusted_proxies` behind a proxy.
- [ ] Few root accounts, each for one person, with [two-factor authentication](../../admin-bundle/en/connexion.md#two-factor-authentication) or a [passkey](../../admin-bundle/en/connexion.md#passkeys).
- [ ] One group per job for the other administrators.
- [ ] The [Content Security Policy](../../http-bundle/en/securite.md#the-content-security-policy): it reports the problems without blocking. Set `report_only` to `false` when the reports are clean.
- [ ] The list of [security-bundle](../../security-bundle/en/connexion.md#before-going-live) if the site has a member area.

**Site**

- [ ] `AUSTRAL_HTTP_ENV=prod` here, and another value on the other sites: check `/robots.txt`.
- [ ] No `public/robots.txt` nor `public/sitemap.xml` file: they would hide those of seo-bundle.
- [ ] [Error pages](../../website-bundle/en/affichage.md#error-pages), 404 and general.

**Operations**

- [ ] [Maintenance](../../http-bundle/en/maintenance.md) is off, and the site did not stay closed.
- [ ] The database, `public/uploads/` and `storage/` are backed up, and a restore has been tried.
- [ ] The scheduled tasks run.
- [ ] The worker restarts by itself, and it is seen in **Configuration status**.
- [ ] A test email arrives, from the **Emails** module.
- [ ] **Logs > Errors** is empty, or followed by someone.
