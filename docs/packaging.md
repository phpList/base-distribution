# Creating a .tar.gz package of this distribution

To create a package for a version (default: `4.0.x-dev`), e.g. with the file
name `phplist-base-distribution-4.0.x-dev.tar.gz`, run:

```bash
scripts/create-package.sh 4.0.x-dev [output-dir]
```

The script runs `composer create-project --no-dev` in a temporary directory and
packs the result, leaving out `var/cache` and `var/logs`. It does not need
database credentials. It requires `tar` and `composer` (named `composer`,
not `composer.phar`) in your path.
