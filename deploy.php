<?php

declare(strict_types=1);

/**
 * Deployer (https://deployer.org/) configuration for deploying phpList to a server without Docker.
 *
 * Deployer is installed on the machine you deploy *from*, not as a dependency of this project, e.g. with
 * `composer global require deployer/deployer` or by downloading the phar. Deploy with `dep deploy production`.
 * See docs/deployment.md.
 */

namespace Deployer;

require 'recipe/common.php';

set('application', 'phplist');
set('repository', 'https://github.com/phpList/base-distribution.git');
set('branch', 'main');
set('keep_releases', 5);

// Kept between releases. (The .env file with the secret and the database credentials is shared, too, see the
// "phplist:env" task.)
set('shared_dirs', ['var/logs', 'var/sessions']);
set('writable_dirs', ['var/cache', 'var/logs', 'var/sessions']);

// Same as for the package: no development dependencies. The Composer scripts create the generated configuration
// and the public/ directory in the new release.
set('composer_options', '--no-dev --prefer-dist --no-interaction --optimize-autoloader');

host('production')
    ->setHostname('example.org')
    ->setRemoteUser('deploy')
    ->setDeployPath('/var/www/phplist');

desc('Keeps the .env file (secret and database credentials) in shared/ instead of in each release');
task('phplist:env', function (): void {
    // "composer install" generates the .env file (with a new secret) if it does not exist yet, so it cannot be
    // linked to the shared one before that. The first release moves its generated file to shared/ for later releases.
    run('if [ -f {{deploy_path}}/shared/.env ]; then rm -f {{release_path}}/.env; '
        . 'else mv {{release_path}}/.env {{deploy_path}}/shared/.env; fi');
    run('ln -sfn {{deploy_path}}/shared/.env {{release_path}}/.env');
    // The web entry point runs in production by default, but bin/console runs in development by default.
    run('rm -rf {{release_path}}/var/cache/*');
    run('{{bin/php}} {{release_path}}/bin/console cache:warmup --env=prod');
});

desc('Runs the database migrations of the new release');
task('phplist:migrate', function (): void {
    run('{{bin/php}} {{release_path}}/bin/console doctrine:migrations:migrate --env=prod --no-interaction --allow-no-migration');
});

desc('Deploys phpList');
task('deploy', [
    'deploy:prepare',
    'deploy:vendors',
    'phplist:env',
    'phplist:migrate',
    'deploy:publish',
]);

after('deploy:failed', 'deploy:unlock');
