# Deployment with Deployer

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
