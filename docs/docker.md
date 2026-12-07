# Docker deployment

The project includes a Docker setup to run phpList with Apache and MySQL
(`Dockerfile`, `docker-compose.yml` and the Apache configuration in `docker/apache/`).

## Quick start (development/test)

- Set a secret (the image ships without one): `export PHPLIST_SECRET=$(openssl rand -hex 20)`
- Build and start the stack: `docker compose up --build`
- Open [http://localhost:8081](http://localhost:8081)

To open a shell in the running application container:

```bash
docker exec -it base-distribution-app bash
```

## Configuration

The app container is configured to read database settings from environment variables that match
`config/parameters.yml` defaults. The provided `docker-compose.yml` sets:

- `PHPLIST_DATABASE_HOST=db`
- `PHPLIST_DATABASE_PORT=3306`
- `PHPLIST_DATABASE_NAME=phplistdb`
- `PHPLIST_DATABASE_USER=phplist`
- `PHPLIST_DATABASE_PASSWORD=phplist`

## Production

For production deployments, build and push the image, then run it behind a reverse proxy or load balancer.
The container's Apache listens on port 8081. Example:

```bash
docker build -t your-registry/phplist-base:latest .
docker run -p 8080:8081 \
  --env PHPLIST_DATABASE_HOST=... --env PHPLIST_DATABASE_NAME=... \
  --env PHPLIST_DATABASE_USER=... --env PHPLIST_DATABASE_PASSWORD=... \
  --env PHPLIST_SECRET=... your-registry/phplist-base:latest
```

## Notes

- The image contains no `PHPLIST_SECRET`. Generate one once (`openssl rand -hex 20`) and pass the same value on every run,
  or mount an edited `.env`; changing it invalidates the security tokens signed with the old one.
- Persist the MySQL data using the `db_data` volume defined in `docker-compose.yml`, or bind mount your own volume.
- You can also mount `./var` to persist logs/cache between restarts. See the commented volume in `docker-compose.yml`.
- The container uses Apache with `DocumentRoot` set to `/var/www/html/public` and `mod_rewrite` enabled.
- The base image uses PHP 8.2 (`php:8.2-apache-bookworm`) to match the Composer constraint (`^8.2`) and to ensure the
  IMAP build dependencies are available. You can bump to a newer 8.x tag (e.g., 8.3) if your deployment prefers it,
  but ensure IMAP build deps are present for that base.
