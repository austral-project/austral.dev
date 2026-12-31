# Install

[Contents](README.md)

There are two ways to do it:

| Method | What you need |
|--------|---------------|
| [With PHP](#with-php) | PHP 8.4 or later, Composer, Node.js 22.18 or 24.11 at least, a database |
| [With Docker](#with-docker) | Docker and Compose v2, nothing else |

PHP needs the extensions `gd`, `mbstring`, `sodium`, `fileinfo`, `dom`, `zlib` and the PDO driver of your database. Composer reports the missing ones, except the driver. `intl` is optional, but recommended.

> Austral 4.0 is not released yet: the commands install the development version, `4.x-dev`.

## With PHP

### 1. Create the project

```bash
composer create-project austral/skeleton my-recipes 4.x-dev
cd my-recipes
git init
```

Symfony Flex reads the Austral recipes and creates the configuration in `config/`, the entities in `src/Entity/Austral/`, `package.json` and `webpack.config.mjs`. The advice shown at the end is the one of each bundle. **The firewall of the back office is already written**: do not copy it again.

Delete a useless route, created by the recipe of the two-factor authentication:

```bash
rm config/routes/scheb_2fa.yaml
```

### 2. Set up your computer

Write `.env.local`, which is never committed:

```dotenv
DATABASE_URL="mysql://user:password@127.0.0.1:3306/mes_recettes?serverVersion=11.4.0-MariaDB&charset=utf8mb4"
AUSTRAL_HTTP_ENV=local
```

- MariaDB, MySQL and PostgreSQL all work. Give the real version of the server in `serverVersion`.
- For a quick try, SQLite is enough: `DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"`.
- `AUSTRAL_HTTP_ENV` is `prod` by default: the site is then open to search engines. Set another value everywhere except in production.

### 3. Create the database

```bash
php bin/console doctrine:database:create      # not with SQLite
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

The migration created is the first one of your project: commit it.

### 4. Build the styles and the scripts

```bash
npm install
npm run build     # npm run watch during development
```

The Sass warnings during the build have no consequence.

### 5. Create the first administrator

```bash
php bin/console austral:security:user --email=you@example.com --root --create
php bin/console austral:admin:roles
```

The first command asks for the password, without showing it. The second one creates the [rights](premier-module.md#6-give-the-rights) that you will give to the other administrators.

### 6. Open the back office

```bash
symfony serve                       # or: php -S localhost:8000 -t public
```

Open `http://localhost:8000/austral-admin`. Change your name in **My account**: it is "Lastname Firstname" at first.

The homepage of the site, `/`, answers 404: this is normal, there is [no site yet](site-public.md).

## With Docker

PHP, Composer, Node.js and MariaDB run in containers. The files created remain yours, in your folder.

### 1. Create the project

```bash
alias austral-php='docker run --rm -it -u "$(id -u):$(id -g)" -v "$PWD":/work -w /work australproject/php:8.4'

austral-php composer create-project austral/skeleton my-recipes 4.x-dev
cd my-recipes
git init
rm config/routes/scheb_2fa.yaml
```

### 2. Write the secrets

```bash
printf 'APP_SECRET=%s\nDATABASE_PASSWORD=%s\nAUSTRAL_HTTP_ENV=local\n' "$(openssl rand -hex 16)" "$(openssl rand -hex 12)" > .env.docker.local
alias dc='docker compose --env-file .env.docker --env-file .env.docker.local'
```

| File | Read by | Committed |
|---------|--------|---------|
| `.env.docker` | Docker Compose: ports, names, versions | Yes |
| `.env.docker.local` | Docker Compose: secrets, settings of this computer | No |
| `.env`, `.env.local` | Symfony | `.env` only |

> Do not export these variables in your terminal: an exported variable takes precedence over the one of the files.

### 3. Create the first migration

```bash
dc up -d database
. ./.env.docker.local
echo "DATABASE_URL=\"mysql://austral:$DATABASE_PASSWORD@database:3306/austral?serverVersion=11.4.0-MariaDB&charset=utf8mb4\"" >> .env.local

docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/work -w /work --network austral_default \
  australproject/php:8.4 php bin/console doctrine:migrations:diff --no-interaction
```

`austral_default` is the network of the project: `COMPOSE_PROJECT_NAME` of `.env.docker`, then `_default`. Give a different name to each project.

### 4. Start

```bash
dc up -d --build
dc exec -u www-data php php bin/console austral:security:user --email=you@example.com --root --create
dc exec -u www-data php php bin/console austral:admin:roles
```

Open `http://localhost:8080/austral-admin`. The `php` container applies the migrations at each start, and the styles are built in the image.

> **These containers hold a copy of your code**, in the `prod` environment. After a change, run `dc up -d --build` again. For everyday development, PHP on your computer is faster: you can keep only the database in Docker.

## Change the language

The project is created in English. For another language, French for example, change three files:

```yaml
# config/packages/translation.yaml
framework:
    default_locale: fr
```

```yaml
# config/packages/austral_http.yaml
austral_http:
    languages: [ fr ]
```

```yaml
# config/packages/austral_admin.yaml
austral_admin:
    name: My recipes
    languages:
        interface: [ fr, en ]
```

Change only these lines, and keep the rest of each file. The interface follows the language of the browser before the login, then the one chosen in **My account**.

## Common problems

| Message or symptom | Solution |
|---------------------|----------|
| `The build of the administration is missing` | Run `npm install` then `npm run build` |
| Composer stops on `Could not authenticate against github.com` | GitHub limits downloads without an account. Declare a [GitHub token](https://getcomposer.org/doc/articles/authentication-for-private-packages.md#github-oauth) in Composer, delete the folder created and start again |
| The project has no `src/` nor `bin/` folder | The recipes were not read, because of the network or of `--no-plugins`. Delete the folder and start again |
| `Operation … getCreateDatabaseSQL is not supported by platform` | With SQLite, skip `doctrine:database:create` |
| `set "framework.secret" (APP_SECRET)` | `APP_SECRET` is empty. In `dev`, it is in `.env.dev`. Elsewhere, provide it |
| `/austral-admin` answers 404 | `config/routes/austral_admin.yaml` is missing |
| Login refused with the right password | Account disabled, or five failures in 15 minutes: wait, or change the password with `austral:security:user --email=…` to enable the account again |
| `Set APP_SECRET in .env.docker.local` | Run Compose with both `--env-file` |
| Port 8080 is taken | `HTTP_PORT=8081` in `.env.docker.local` |

## Next

Create your [first module](premier-module.md).
