# phpList 4 base distribution

[![Build Status](https://github.com/phpList/base-distribution/workflows/phpList%20Base%20Dist%20Build/badge.svg)](https://github.com/phpList/base-distribution/actions)
[![Latest Stable Version](https://poser.pugx.org/phplist/base-distribution/v/stable.svg)](https://packagist.org/packages/phpList/base-distribution)
[![Total Downloads](https://poser.pugx.org/phplist/base-distribution/downloads.svg)](https://packagist.org/packages/phpList/base-distribution)
[![Latest Unstable Version](https://poser.pugx.org/phplist/base-distribution/v/unstable.svg)](https://packagist.org/packages/phpList/base-distribution)
[![License](https://poser.pugx.org/phplist/base-distribution/license.svg)](https://packagist.org/packages/phpList/base-distribution)

## About phpList

phpList is an open source newsletter manager. This project is a rewrite of the
[original phpList](https://github.com/phpList/phplist3).


## About this package

This module is the basis for a phpList 4 installation. It will pull in the
`phplist/core` module (the phpList 4 core) and by default also the
`phplist/rest-api` module (the new REST API package). The rest-api dependency
is optional.

This package is intended to be cloned and then modified. It is not intended to
be updated via Composer after the initial install (although updating the
dependencies via composer update is fine).

This (i.e., the downloaded package) is also the place where configuration files
will be stored (or symlinked to).


## Installation

1. Download and install [composer](https://getcomposer.org/download/).
2. Run `composer create-project -s dev --no-dev phplist/base-distribution your-project`
   (use any name you like for the `your-project` directory).
3. Switch to the `your-project` directory.
4. If you would like to not have the REST API, edit the `composer.json`,
   remove the corresponding `phplist/rest-api` requirement, and run
   `composer update`.


## Configuring and running phpList on a web server

The phpList application is configured so that the built-in PHP web server can
run in development and testing mode, while Apache can run in production mode.

### Production on Apache

1. In the Apache virtual host configuration, set the directory `public/` as the
   document root.
2. Set a random 40-character hex secret and the phpList database credentials
   in the Apache virtual host configuration. Your Apache 2.4 configuration
   then could look like this:

```
<VirtualHost *:80>
    ServerName domain.tld
    ServerAlias www.domain.tld

    DocumentRoot /var/www/project/public
    <Directory /var/www/project/public>
        AllowOverride All
        Require all granted
    </Directory>

    # uncomment the following lines if you install assets as symlinks
    # or run into problems when compiling LESS/Sass/CoffeeScript assets
    # <Directory /var/www/project>
    #     Options FollowSymlinks
    # </Directory>

    SetEnv PHPLIST_SECRET f75365ecb07c725ba05d5361e415a328880360e5
    SetEnv PHPLIST_DATABASE_NAME phplist
    SetEnv PHPLIST_DATABASE_USER phplist
    SetEnv PHPLIST_DATABASE_PASSWORD correctHorseBatteryStaple

    ErrorLog /var/log/apache2/project_error.log
    CustomLog /var/log/apache2/project_access.log combined
</VirtualHost>
```

Then reload or restart Apache to activate the configuration changes.

If you cannot set any environment variables in your Apache configuration, you
can also set the database credentials in `config/parameters.yml`.
However, this should only be used as a last resort as this reduces security (as an
attacker with read access to the files on the web server then could read that
file, whereas they then still would not be able to access the environment
variables).

Use the following optimized configuration to disable .htaccess support and
increase web server performance:

```
<VirtualHost *:80>
    ServerName domain.tld
    ServerAlias www.domain.tld

    DocumentRoot /var/www/project/public
    <Directory /var/www/project/public>
        AllowOverride None
        Order Allow,Deny
        Allow from All

        <IfModule mod_rewrite.c>
            Options -MultiViews
            RewriteEngine On
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteRule ^(.*)$ app.php [QSA,L]
        </IfModule>
    </Directory>

    SetEnv PHPLIST_SECRET f75365ecb07c725ba05d5361e415a328880360e5
    SetEnv PHPLIST_DATABASE_NAME phplist
    SetEnv PHPLIST_DATABASE_USER phplist
    SetEnv PHPLIST_DATABASE_PASSWORD correctHorseBatteryStaple

    ErrorLog /var/log/apache2/project_error.log
    CustomLog /var/log/apache2/project_access.log combined
</VirtualHost>
```

### Development

For running the application in development mode using the built-in PHP server,
use this command:

```bash
php -S 127.0.0.1:8000 -t public/
```

The server will then listen on `http://127.0.0.1:8000`. You can stop it with
CTRL + C.

### Testing

To run the server in testing mode (which normally will only be needed for the
automated tests), set `APP_ENV`:

```bash
APP_ENV=test php -S 127.0.0.1:8000 -t public/
```

### Routes provided by modules

Modules can register routes in the same place (e.g. `/` or `/api/v2/`). Symfony does not warn about overlaps:
a route with an already used **path** is silently ignored (the first one wins), and a route with an already used
**name** silently replaces the earlier one (the last one wins).

- Composer installs required packages first, so a module that extends the routes of an official package (e.g.
  `phplist/web-frontend`) should `require` it. That way the official route is registered first and wins.
- Use a unique `name_prefix` in your module's routing configuration so your route names cannot replace official ones.
- `tests/Integration/Compatibility/RouteConflictTest.php` fails if two installed modules provide the same path and
  method, or if a route was replaced by another one with the same name.

## Useful Composer scripts

You can get a list of all installed phpList modules with this command:

```bash
composer run-script list-modules
```

To publish the `phplist/web-frontend` assets into `public/build` (used by
the web frontend Twig templates), run:

```bash
composer run-script build-web-frontend-assets
```

This copies the pre-built bundle already shipped in
`vendor/phplist/web-frontend/dist` — no Node.js/Yarn is required here.


## Creating a .tar.gz package of this distribution

To create a package for a version (default: `4.0.x-dev`), e.g. with the file
name `phplist-base-distribution-4.0.x-dev.tar.gz`, run:

```bash
scripts/create-package.sh 4.0.x-dev [output-dir]
```

The script runs `composer create-project --no-dev` in a temporary directory and
packs the result, leaving out `var/cache` and `var/logs`. It does not need
database credentials. It requires `tar` and `composer` (named `composer`,
not `composer.phar`) in your path.


## Deployment with Deployer

For servers without Docker, `deploy.php` configures [Deployer](https://deployer.org/), which deploys atomic
releases over SSH: each deployment is built in a new `releases/<n>` directory, and `current` is switched to it only
after everything succeeded, so a failed deployment never affects the running site. The last 5 releases are kept.

Deployer is installed on the machine you deploy *from*, not on the server and not as a dependency of this project
(e.g. `composer global require deployer/deployer`, or download the phar). The server needs PHP, `composer`, `git` and
SSH access for the deploy user.

1. In `deploy.php`, set the host name, the remote user, the deploy path and (if you use a fork) the repository and
   branch. Point the Apache `DocumentRoot` to `<deploy_path>/current/public`.
2. Run `dep deploy production`.
3. The first deployment generates the `.env` file and stores it as `<deploy_path>/shared/.env`. Edit it (database
   credentials etc.) and deploy again if the first deployment stopped at the database migrations.

Each deployment then:

- checks out the branch and runs `composer install --no-dev` (which generates the configuration),
- links `shared/.env`, `var/logs` and `var/sessions` into the release, so that the secret, the logs and the sessions
  survive deployments,
- warms the production cache,
- runs the database migrations (`doctrine:migrations:migrate`), and
- switches `current` to the new release.

To go back to the previous release, run `dep rollback production`. Rolling back does not undo database migrations.

Other PHP deployment tools (Phing, Rocketeer, Mage, Surf) are not used: most of them are no longer maintained, and
Deployer's release/rollback workflow is all that is needed here.


## Contributing to this package

Please read the [contribution guide](.github/CONTRIBUTING.md) on how to
contribute and how to run the unit tests and style checks locally.

### Code of Conduct

This project adheres to a [Contributor Code of Conduct](CODE_OF_CONDUCT.md).
By participating in this project and its community, you are expected to uphold
this code.


### TODO

- Set `"minimum-stability": "dev"` in `composer.json`, so that the already configured `"prefer-stable": true` takes
  effect (stable releases are preferred, but the `dev-dev` phpList packages stay installable without `-s dev`).
  Check first what this changes for `composer update` and `composer create-project`.


## Docker deployment

The project includes a Docker setup to run phpList with Apache and MySQL.

Quick start (development/test):

- Set a secret (the image ships without one): `export PHPLIST_SECRET=$(openssl rand -hex 20)`
- Build and start the stack: `docker compose up --build`
- Open [http://localhost:8081](http://localhost:8081)

The app container is configured to read database settings from environment variables that match config/parameters.yml defaults. The provided docker-compose.yml sets:

- PHPLIST_DATABASE_HOST=db
- PHPLIST_DATABASE_PORT=3306
- PHPLIST_DATABASE_NAME=phplistdb
- PHPLIST_DATABASE_USER=phplist
- PHPLIST_DATABASE_PASSWORD=phplist

Notes:

- For production deployments, build and push the image, then run it behind a reverse proxy or load balancer. Example:
  - `docker build -t your-registry/phplist-base:latest .`
  - `docker run -p 8080:80 --env PHPLIST_DATABASE_HOST=... --env PHPLIST_DATABASE_NAME=... --env PHPLIST_DATABASE_USER=... --env PHPLIST_DATABASE_PASSWORD=... --env PHPLIST_SECRET=... your-registry/phplist-base:latest`
- The image contains no `PHPLIST_SECRET`. Generate one once (`openssl rand -hex 20`) and pass the same value on every run, or mount an edited `.env`; changing it invalidates the security tokens signed with the old one.
- Persist the MySQL data using the db_data volume defined in docker-compose.yml, or bind mount your own volume.
- You can also mount ./var to persist logs/cache between restarts. See commented volume in docker-compose.yml.
- The container uses Apache with DocumentRoot set to /var/www/html/public and mod_rewrite enabled.
- The base image uses PHP 8.2 (php:8.2-apache-bookworm) to match the Composer constraint (^8.2) and to ensure the IMAP build dependencies are available. You can bump to a newer 8.x tag (e.g., 8.3) if your deployment prefers it, but ensure IMAP build deps are present for that base.


```bash
docker exec -it base-distribution-app bash
```
