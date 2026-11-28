# Installation

1. Download and install [composer](https://getcomposer.org/download/).
2. Run `composer create-project -s dev --no-dev phplist/base-distribution your-project`
   (use any name you like for the `your-project` directory).
3. Switch to the `your-project` directory.
4. If you would like to not have the REST API, edit the `composer.json`,
   remove the corresponding `phplist/rest-api` requirement, and run
   `composer update`.

The installation generates the configuration (`config/*.yml`) and a `.env` file with a freshly generated
`PHPLIST_SECRET`. No database credentials are needed to install.

Next, [configure your web server](web-server.md), or use the [Docker setup](docker.md).

## TODO

- Set `"minimum-stability": "dev"` in `composer.json`, so that the already configured `"prefer-stable": true` takes
  effect (stable releases are preferred, but the `dev-dev` phpList packages stay installable without `-s dev`).
  Check first what this changes for `composer update` and `composer create-project`.
