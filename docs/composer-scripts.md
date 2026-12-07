# Useful Composer scripts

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

The `post-install-cmd`, `post-update-cmd` and `post-create-project-cmd` hooks create the binaries and the public web
directory, generate the configuration (including `.env`), warm the cache and publish the frontend assets.
