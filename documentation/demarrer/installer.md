# Installer

[Sommaire](README.md)

Deux façons de faire, au choix :

| Méthode | Il vous faut |
|---------|--------------|
| [Avec PHP](#avec-php) | PHP 8.4 ou plus, Composer, Node.js 22.18 ou 24.11 au minimum, une base de données |
| [Avec Docker](#avec-docker) | Docker et Compose v2, rien d'autre |

PHP a besoin des extensions `gd`, `mbstring`, `sodium`, `fileinfo`, `dom`, `zlib` et du pilote PDO de votre base. Composer signale celles qui manquent, sauf le pilote. `intl` est facultative, mais conseillée.

> Austral 4.0 n'est pas encore publié : les commandes installent la version de développement, `4.x-dev`.

## Avec PHP

### 1. Créer le projet

```bash
composer create-project austral/skeleton mes-recettes 4.x-dev
cd mes-recettes
git init
```

Symfony Flex lit les recettes d'Austral et crée la configuration dans `config/`, les entités dans `src/Entity/Austral/`, `package.json` et `webpack.config.mjs`. Les conseils affichés à la fin sont ceux de chaque bundle. **Le firewall de l'administration est déjà écrit** : ne le recopiez pas.

Supprimez une route inutile, créée par la recette de la double authentification :

```bash
rm config/routes/scheb_2fa.yaml
```

### 2. Régler votre poste

Écrivez `.env.local`, qui n'est jamais commité :

```dotenv
DATABASE_URL="mysql://user:password@127.0.0.1:3306/mes_recettes?serverVersion=11.4.0-MariaDB&charset=utf8mb4"
AUSTRAL_HTTP_ENV=local
```

- MariaDB, MySQL et PostgreSQL conviennent. Donnez la vraie version du serveur dans `serverVersion`.
- Pour un essai rapide, SQLite suffit : `DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"`.
- `AUSTRAL_HTTP_ENV` vaut `prod` par défaut : le site est alors ouvert aux moteurs de recherche. Mettez autre chose partout ailleurs qu'en production.

### 3. Créer la base

```bash
php bin/console doctrine:database:create      # pas avec SQLite
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

La migration créée est la première de votre projet : commitez-la.

### 4. Construire les styles et les scripts

```bash
npm install
npm run build     # npm run watch pendant le développement
```

Les avertissements de Sass pendant la construction sont sans conséquence.

### 5. Créer le premier administrateur

```bash
php bin/console austral:security:user --email=vous@example.com --root --create
php bin/console austral:admin:roles
```

La première commande demande le mot de passe, sans l'afficher. La seconde crée les [droits](premier-module.md#6-donner-les-droits) que vous donnerez aux autres administrateurs.

### 6. Ouvrir l'administration

```bash
symfony serve                       # ou : php -S localhost:8000 -t public
```

Ouvrez `http://localhost:8000/austral-admin`. Changez votre nom dans **Mon compte** : il vaut « Lastname Firstname » au départ.

La page d'accueil du site, `/`, répond 404 : c'est normal, il n'y a [pas encore de site](site-public.md).

## Avec Docker

PHP, Composer, Node.js et MariaDB tournent dans des conteneurs. Les fichiers créés restent les vôtres, dans votre dossier.

### 1. Créer le projet

```bash
alias austral-php='docker run --rm -it -u "$(id -u):$(id -g)" -v "$PWD":/work -w /work australproject/php:8.4'

austral-php composer create-project austral/skeleton mes-recettes 4.x-dev
cd mes-recettes
git init
rm config/routes/scheb_2fa.yaml
```

### 2. Écrire les secrets

```bash
printf 'APP_SECRET=%s\nDATABASE_PASSWORD=%s\nAUSTRAL_HTTP_ENV=local\n' "$(openssl rand -hex 16)" "$(openssl rand -hex 12)" > .env.docker.local
alias dc='docker compose --env-file .env.docker --env-file .env.docker.local'
```

| Fichier | Lu par | Commité |
|---------|--------|---------|
| `.env.docker` | Docker Compose : ports, noms, versions | Oui |
| `.env.docker.local` | Docker Compose : secrets, réglages de ce poste | Non |
| `.env`, `.env.local` | Symfony | `.env` seulement |

> N'exportez pas ces variables dans votre terminal : une variable exportée passe avant celle des fichiers.

### 3. Créer la première migration

```bash
dc up -d database
. ./.env.docker.local
echo "DATABASE_URL=\"mysql://austral:$DATABASE_PASSWORD@database:3306/austral?serverVersion=11.4.0-MariaDB&charset=utf8mb4\"" >> .env.local

docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/work -w /work --network austral_default \
  australproject/php:8.4 php bin/console doctrine:migrations:diff --no-interaction
```

`austral_default` est le réseau du projet : `COMPOSE_PROJECT_NAME` de `.env.docker`, puis `_default`. Donnez un nom différent à chaque projet.

### 4. Démarrer

```bash
dc up -d --build
dc exec -u www-data php php bin/console austral:security:user --email=vous@example.com --root --create
dc exec -u www-data php php bin/console austral:admin:roles
```

Ouvrez `http://localhost:8080/austral-admin`. Le conteneur `php` applique les migrations à chaque démarrage, et les styles sont construits dans l'image.

> **Ces conteneurs contiennent une copie de votre code**, en environnement `prod`. Après une modification, relancez `dc up -d --build`. Pour développer tous les jours, PHP sur votre poste est plus rapide : vous pouvez garder seulement la base de données dans Docker.

## Passer en français

Le projet est créé en anglais. Trois fichiers à changer :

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
    name: Mes recettes
    languages:
        interface: [ fr, en ]
```

Changez seulement ces lignes, et gardez le reste de chaque fichier. L'interface suit la langue du navigateur avant la connexion, puis celle choisie dans **Mon compte**.

## Problèmes courants

| Message ou symptôme | Solution |
|---------------------|----------|
| `The build of the administration is missing` | Lancez `npm install` puis `npm run build` |
| Composer s'arrête sur `Could not authenticate against github.com` | GitHub limite les téléchargements sans compte. Déclarez un [jeton GitHub](https://getcomposer.org/doc/articles/authentication-for-private-packages.md#github-oauth) dans Composer, supprimez le dossier créé et recommencez |
| Le projet n'a pas de dossier `src/` ni `bin/` | Les recettes n'ont pas été lues, à cause du réseau ou de `--no-plugins`. Supprimez le dossier et recommencez |
| `Operation … getCreateDatabaseSQL is not supported by platform` | Avec SQLite, sautez `doctrine:database:create` |
| `set "framework.secret" (APP_SECRET)` | `APP_SECRET` est vide. En `dev`, il est dans `.env.dev`. Ailleurs, donnez-le |
| `/austral-admin` répond 404 | `config/routes/austral_admin.yaml` manque |
| Connexion refusée avec le bon mot de passe | Compte désactivé, ou cinq échecs en 15 minutes : attendez, ou changez le mot de passe avec `austral:security:user --email=…` pour réactiver le compte |
| `Set APP_SECRET in .env.docker.local` | Lancez Compose avec les deux `--env-file` |
| Le port 8080 est pris | `HTTP_PORT=8081` dans `.env.docker.local` |

## Ensuite

Créez votre [premier module](premier-module.md).
