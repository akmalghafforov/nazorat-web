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
#   SESSION_SECURE_COOKIE=true, SESSION_ENCRYPT=true
#   TRUSTED_PROXIES=<IP of your TLS reverse proxy>
#   BACKUP_AGE_RECIPIENT=<age public key, see Backups>
#   DOCKER_SUBNET=<only if 172.31.250.0/24 clashes with a network on the server>
docker compose run --rm app php artisan key:generate --show   # copy the key into APP_KEY in .env
docker compose up -d --build
docker compose exec app php artisan db:seed --force            # roles + 122 institutions (first install only)
docker compose exec -it app php artisan nazorat:create-admin admin@example.tj
```

The app listens on `HTTP_PORT` (default 8080). Put your TLS reverse proxy (Nginx, Caddy, a load
balancer) in front of it and forward `X-Forwarded-For` and `X-Forwarded-Proto`.

The app trusts forwarded headers only from the Compose network (`DOCKER_SUBNET`) and from
`TRUSTED_PROXIES`. If `TRUSTED_PROXIES` is wrong, every user appears to come from the same address
(one person's failed logins then slow down everyone's) and the app does not know it is served over
HTTPS. After the first start, sign in and check the audit log: the login entries should show the real
client addresses, and responses should carry a `Strict-Transport-Security` header.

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

### Behind a shared Traefik proxy

On a host where a shared Traefik owns ports 80/443 and reaches apps on the external `traefik-net`
network (for example `nazorat.oapteka.app`), add the overlay in `.env` instead of publishing `HTTP_PORT`:

```dotenv
COMPOSE_FILE=docker-compose.yml:docker-compose.traefik.yml
TRUSTED_PROXIES=<traefik-net subnet>,<Cloudflare ranges if Cloudflare proxies the domain>
```

The overlay names the Nginx container `nazorat-web`, joins it to `traefik-net` and publishes no
ports. Route the domain to `http://nazorat-web:80` in the proxy's configuration. Nginx reaches PHP-FPM
through the project-only alias `nazorat-app`, because other projects on `traefik-net` also use the
name `app`. Laravel reads `X-Forwarded-For` from the right, so trust every hop between the client and
Nginx: the proxy's network and, behind Cloudflare, Cloudflare's ranges (https://www.cloudflare.com/ips/).
The proxy itself must trust Cloudflare as well, or it replaces the client address.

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
`BACKUP_KEEP_DAYS`. It runs every night at 02:00 through the scheduler. Files are readable by their owner only.

**Encrypt the backups.** They contain patient codes and prescription copies. Create an
[age](https://age-encryption.org) key pair on a computer other than the server, keep the private key
(`key.txt`) off the server, and put the public key in `.env`:

```bash
age-keygen -o key.txt            # prints "Public key: age1..."
# .env on the server:
BACKUP_AGE_RECIPIENT=age1...
```

Each backup file is then written as `*.age` and the unencrypted copy is removed. Decrypt before
restoring: `age -d -i key.txt -o nazorat-db-….dump nazorat-db-….dump.age`.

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
- HTTPS only; `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`; `TRUSTED_PROXIES` set as above.
- A Content-Security-Policy is sent on every page. If a browser extension or a change breaks a page,
  `CSP_ENFORCE=false` sends it in report-only mode while you investigate (see the browser console).
- "Remember me" lasts at most 7 days. Changing or resetting a password, or deactivating a user, signs
  that user out on every other device.
- Staff of a deactivated institution can still sign in and read, but cannot record or edit anything.
- An inspector cannot accept a report they submitted themselves.
- There are no default accounts or passwords. Administrators create every account; passwords need
  at least 12 characters with letters and numbers; failed logins are rate-limited per address and
  per account (10 failures in 15 minutes lock that account's sign-in for 15 minutes).
- Deactivate the accounts of staff who leave (Users → edit → Active).
- Uploaded prescriptions are stored outside the public web root and served only to authorised users.
- Every change to institutions, users, reports and journal entries is recorded in the audit log.
- Keep the server, PHP and PostgreSQL updated; restrict SSH access; firewall PostgreSQL from the internet.
- Check Tajikistan's personal-data rules for hosting location: patient codes and prescription copies
  are personal data. Do not enter patient names in the journal.
