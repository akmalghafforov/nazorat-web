# Nazorat — narcotics reporting web app

Web application for the State Health and Social Protection Supervision Service (Sughd region, Tajikistan)
to collect the 2026 reports on narcotic drugs, psychotropic substances, potent and toxic substances
and precursors from medical institutions and pharmacies.

UI language: Tajik (default) and Russian.

## Stack

- Laravel 13 (PHP 8.3+), PostgreSQL 14+
- Blade + Livewire 4, Tailwind CSS 4 (Vite)
- spatie/laravel-permission (roles), spatie/laravel-activitylog (audit log)

## Status

**Phase 1 (this code):** login and roles, Tajik/Russian UI, institution registry
(122 institutions imported from the official lists), substance catalogue, user management, audit log.

Next phases: the three report forms (Usage, Destruction, Import/Export) with print/PDF,
submission and review workflow, dashboards, daily operations journal.

## Roles

| Role | Access |
|---|---|
| `super_admin` | Everything, including user management and deletions |
| `inspector` | All institutions, catalogue, audit log |
| `institution_head` | Own institution; may edit its requisites (address, contacts, signatories) |
| `institution_operator` | Own institution, read-only catalogue |

## Local setup

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# create a PostgreSQL database and user, then set DB_* in .env
php artisan migrate --seed          # roles + 122 institutions; no user accounts
php artisan nazorat:create-admin you@example.org   # asks for a password (min. 12 chars)
php artisan serve
```

There are no default passwords: the first administrator is created with the command above,
and every other account is created by an administrator in **Users**.

## Tests

Tests run against PostgreSQL (database `nazorat_test`, see `phpunit.xml`):

```bash
php artisan test
```

## Data notes

`database/data/institutions.json` was extracted from the official Word registries. The originals use the
legacy Tajik font encoding (Њ→Ҳ, Ї→Ӣ, Ѓ→Ғ, Ў→Ӯ, Љ→Ҷ, Ќ→Қ); names were converted to Unicode. The registries
list names only: districts were inferred from the names where possible, pharmacies are imported as retail,
and licence numbers, addresses and contacts must be filled in by the supervision service.
