# Deploying Nazorat

## Option A: Docker Compose (recommended)

Requirements: a Linux server with Docker Engine and the Compose plugin, a domain name and a TLS
certificate (or a reverse proxy that terminates TLS).

```bash
git clone <repo-url> nazorat && cd nazorat
cp .env.example .env
# Edit .env:
#   APP_ENV=production, APP_DEBUG=false, APP_URL=https://nazorat.example.tj
#   DB_PASSWORD=<long random password>
#   SESSION_SECURE_COOKIE=true
#   TRUSTED_PROXIES=<IP of your reverse proxy>
docker compose run --rm app php artisan key:generate --show   # copy the key into APP_KEY in .env
docker compose up -d --build
docker compose exec app php artisan db:seed --force            # roles + 122 institutions (first install only)
docker compose exec -it app php artisan nazorat:create-admin admin@example.tj
```

The app listens on `HTTP_PORT` (default 8080). Put your TLS reverse proxy (Nginx, Caddy, a load
balancer) in front of it and forward `X-Forwarded-*` headers.

Services:

| Service | Role |
|---|---|
| `db` | PostgreSQL 17, data in the `db-data` volume |
| `app` | PHP-FPM; runs migrations on start |
| `web` | Nginx, serves static files and passes PHP to `app` |
| `scheduler` | Runs `php artisan schedule:work`: daily backup at 02:00 |

> Every pull request and push to `main` builds these images and starts the full stack on GitHub
> Actions (`.github/workflows/docker.yml`): it logs in, opens the main pages, downloads an Excel
> export and runs a backup. Still check `docker compose logs app` after the first start on your server.

### Updating

```bash
git pull
docker compose up -d --build     # migrations run automatically
```

## Option B: plain server (Nginx + PHP-FPM + PostgreSQL)

1. Install PHP 8.3+ with `pdo_pgsql`, `intl`, `zip`, `gd`, `mbstring`, `bcmath`; PostgreSQL 14+; Node 20+ (build only); Composer.
2. `composer install --no-dev --optimize-autoloader && npm ci && npm run build`
3. Configure `.env` as above (with `DB_HOST=127.0.0.1`), then:
   `php artisan key:generate && php artisan migrate --force && php artisan db:seed --force && php artisan optimize`
4. Point the Nginx web root to `public/` (see `docker/nginx.conf`) and make `storage/` and `bootstrap/cache/` writable by the PHP user.
5. Add the scheduler to cron: `* * * * * cd /path/to/nazorat && php artisan schedule:run >> /dev/null 2>&1`
6. Create the first administrator: `php artisan nazorat:create-admin admin@example.tj`

## Backups

`php artisan nazorat:backup` writes a PostgreSQL dump (`nazorat-db-*.dump`) and an archive of uploaded
prescription copies (`nazorat-files-*.tar.gz`) to `BACKUP_PATH` and deletes copies older than
`BACKUP_KEEP_DAYS`. It runs every night at 02:00 through the scheduler.

**Copy the backup folder to another machine regularly.** A backup on the same server does not protect
against losing the server.

Restore:

```bash
pg_restore --clean --no-owner -d nazorat nazorat-db-YYYYMMDD-HHMMSS.dump
tar -xzf nazorat-files-YYYYMMDD-HHMMSS.tar.gz -C storage/app
```

Test a restore on a separate machine at least once before going live.

## Security checklist

- `APP_DEBUG=false` and `APP_ENV=production` in production.
- HTTPS only; `SESSION_SECURE_COOKIE=true`.
- There are no default accounts or passwords. Administrators create every account; passwords need
  at least 12 characters with letters and numbers; failed logins are rate-limited.
- Deactivate the accounts of staff who leave (Users → edit → Active).
- Uploaded prescriptions are stored outside the public web root and served only to authorised users.
- Every change to institutions, users, reports and journal entries is recorded in the audit log.
- Keep the server, PHP and PostgreSQL updated; restrict SSH access; firewall PostgreSQL from the internet.
- Check Tajikistan's personal-data rules for hosting location: patient codes and prescription copies
  are personal data. Do not enter patient names in the journal.
