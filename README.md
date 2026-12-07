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

- **Phase 1:** login and roles, Tajik/Russian UI, institution registry
  (122 institutions imported from the official lists), substance catalogue, user management, audit log.
- **Phase 2:** the three 2026 report forms (Usage, Destruction, Import/Export): creation per institution,
  year and period (3/6/9/12 months, cumulative from 1 January), row entry grouped in the four official
  groups, live closing stock, validation, opening stock carried over from last year's report,
  submission by the institution head with locking, print view and PDF matching the official templates.

Next phases: review workflow (accept / return with comments), submission tracker and regional
summaries with Excel export, daily operations journal.

## Roles

| Role | Access |
|---|---|
| `super_admin` | Everything, including user management and deletions |
| `inspector` | All institutions and reports, catalogue, audit log; can enter a paper report on an institution's behalf |
| `institution_head` | Own institution; edits its requisites, prepares and **submits** reports |
| `institution_operator` | Own institution; prepares reports (cannot submit), read-only catalogue |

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

## Configuration

The addressee printed on the Usage and Import/Export forms is set in `.env`:
`NAZORAT_ADDRESSEE_POSITION`, `NAZORAT_ADDRESSEE_NAME`.
