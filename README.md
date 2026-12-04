# Mangrove and Tree Planting Monitoring System

A full-stack PHP (PDO) + MySQL + vanilla JS system for managing mangrove and tree
planting programs across Admin, Volunteer, and Citizen roles.

## Tech Stack
- PHP 8.1+ (PDO only, prepared statements everywhere)
- Required PHP extensions: `pdo_mysql`, `mbstring`, `gd` (uploaded-image handling
  and multi-byte string helpers will fatal-error without these — they are **not**
  enabled by default on a bare `php-cli` install, only in a full XAMPP bundle)
- MySQL / MariaDB
- HTML5 / CSS3 (Glassmorphism + Soft UI, no Bootstrap)
- Vanilla JavaScript (no frameworks)
- Font Awesome 6, Google Fonts (Plus Jakarta Sans)
- Chart.js (analytics), Leaflet.js (GPS maps), qrcodejs (event QR codes), jsQR
  (camera check-in) — bundled locally in `assets/vendor/` (with their licences) so
  maps, charts and QR check-in keep working on weak or filtered field connections.
  Map *tiles* still come from OpenStreetMap and need internet access.

## Folder Structure
```
mangrove/
├── admin/                 Admin portal pages + admin/actions/*.php (AJAX endpoints)
├── volunteer/              Volunteer portal pages + volunteer/actions/*.php
├── citizen/                 Citizen portal pages + citizen/actions/*.php
├── auth/                    login.php, register.php, logout.php, process_*.php
├── includes/
│   ├── config/               database.php (PDO connection), app.php (constants, session)
│   ├── functions/            auth.php, csrf.php, helpers.php, ajax_*.php
│   ├── partials/             head.php, sidebar.php, topbar.php, scripts.php
│   └── bootstrap.php         included by every page
├── assets/
│   ├── css/                  style.css (design system), landing.css, dashboard.css, auth.css
│   ├── js/                   main.js, landing.js, auth.js, dashboard.js
│   └── images/
├── database/
│   ├── schema.sql            full schema + seed data (species, sample site, admin row)
│   ├── migrations/           incremental upgrades (001_..., 002_..., ...)
│   ├── run_migrations.php    CLI: applies pending migrations, tracked in schema_migrations
│   ├── set_password.php      CLI: sets a user's password (e.g. the first admin)
│   └── backup_cli.php        CLI: scheduled database backup
├── uploads/                  profiles/ planting/ reports/ (write-permission required)
├── index.php                 public landing page
├── 403.php / 404.php
└── .htaccess
```

## Setup (XAMPP)

1. Copy the `mangrove/` folder into `C:\xampp\htdocs\` (or your `htdocs` equivalent).
2. Start Apache and MySQL from the XAMPP control panel.
3. Copy `.env.example` to `.env` and fill in your real DB and SMTP credentials.
   **Never commit `.env`** — it's already excluded via `.gitignore`. If you're
   working from a copy of this repo that had real SMTP credentials committed to
   `includes/config/app.php` in the past, treat that credential as compromised
   and rotate it (e.g. revoke the old Gmail App Password and generate a new one),
   even after this fix — removing it from the file doesn't undo an old exposure.
4. Open **phpMyAdmin** → **Import** → select `database/schema.sql` and run it.
   This creates the `mangrove_monitoring` database, all tables, tree species
   seed data, a sample planting site, and a placeholder admin row. A fresh import
   already includes every migration (they are pre-recorded in `schema_migrations`).
   **Upgrading an existing installation?** Don't re-import — back up first, then run
   from a terminal in the project folder:
   ```
   php database/run_migrations.php --status    # list applied / pending
   php database/run_migrations.php             # apply pending ones in order
   ```
   If your database was upgraded by hand before migration tracking existed, record
   what is already applied with `php database/run_migrations.php --mark-applied 001 002 ...`.
5. Set the admin password from a terminal (the seeded hash is only a placeholder,
   no password works until you do this):
   ```
   php database/set_password.php admin@mangrove.gov.ph --activate
   ```
   You are prompted for the password (8–72 characters); it is never stored in
   shell history. The same command resets any user's password.
6. Make sure the `uploads/` folder (and its subfolders) is writable by the web server.
7. If the app is not served from `http://localhost/mangrove`, set `APP_URL` in `.env`
   (e.g. `APP_URL=https://trees.example.gov.ph`), no trailing slash.
8. If the app runs behind a reverse proxy / load balancer / Cloudflare, list the
   proxy addresses in `TRUSTED_PROXIES` so login rate limiting sees real client IPs.
   Leave it empty otherwise — forwarded-IP headers from untrusted clients are ignored
   on purpose, because they can be forged to bypass rate limits.
9. Visit `http://localhost/mangrove/` — you should see the landing page.

## Registration & approval workflow

Public registration only allows `citizen` or `volunteer` roles — there is no
public path to create an `admin` account, by design. New accounts are created
with `status = 'pending'` and cannot log in until an administrator approves
them from **Admin → Users**. Additional admin accounts must be created
directly in the database (or by a future in-app "create admin" action
restricted to existing admins) — never by public self-registration.

## Security Features Implemented

### Layer 9 — Rate Limiting
Persistent, database-backed throttling (`includes/functions/rate_limit.php`,
tables `rate_limits` / `rate_limit_blocks`) that replaces the old
session-only login counter, which reset the moment a cookie was cleared.
Applied to:
- `auth/process_login.php` — 5 attempts / 5 min per IP+email, then a 5-min lockout
- `auth/process_register.php` — 5 submissions / 10 min per IP
- `auth/process_forgot_password.php` — 3 requests / 10 min per IP+email (stops inbox-bombing)
- `auth/process_reset_password.php` — 8 attempts / 10 min per IP+email (stops token guessing)
- `citizen/actions/report_submit.php` — 5 reports / 10 min per user
- `volunteer/actions/record_submit.php` — 10 records / 10 min per user
- `volunteer/actions/event_join.php` — 15 joins / 5 min per user
- `admin/actions/backup_actions.php` — 5 backup/restore calls / 5 min per admin

Run `database/migrations/003_add_rate_limiting.sql` (or re-import
`schema.sql` on a fresh DB) to create the two new tables. Old rows are
disposable — call `rate_limit_cleanup($pdo)` occasionally (e.g. wire it
into an admin cron task) to keep the tables small.

### Layer 13 — Availability & Recovery
Pure-PHP database backup/restore (`includes/functions/backup.php`) — no
dependency on the `mysqldump` binary or `exec()`, since those are often
disabled on shared hosting and locked-down XAMPP installs.
- **Admin UI**: `admin/backup.php` — create a backup on demand, download
  any past backup as a `.sql` file, or restore from one (behind a
  type-to-confirm "RESTORE" step; a safety snapshot of the current state
  is taken automatically right before any restore).
- **Scheduled backups**: `database/backup_cli.php` is meant to run daily
  via Windows Task Scheduler or cron, so a backup exists even on days no
  admin logs in. It also prunes backups older than 30 days (keeping at
  least 5 recent ones).
- **Storage**: dumps are written to `backups/`, which has a `.htaccess`
  (`Require all denied`) blocking all direct web access — the files
  contain a full copy of the database, so they must never be
  browser-reachable.
- Run `database/migrations/003_add_rate_limiting.sql` and this project's
  updated `schema.sql`/`bootstrap.php` to pick up the new `backup.php`
  include; no new tables are needed for Layer 13 itself.

### Other Security Features
- PDO with prepared statements everywhere (zero string-concatenated SQL)
- Passwords hashed with `password_hash()` / verified with `password_verify()`
- CSRF tokens on the login form and verified server-side on every state-changing
  AJAX action that accepts form submissions
- Session hardening (httponly/samesite cookies, session regeneration on login,
  30-minute idle timeout, session fixation protection). The account is re-checked on
  every request, so suspending/archiving a user or changing their role takes effect
  immediately, not at their next login
- Role-based middleware (`require_role()`) on every protected page — an Admin
  cannot open Volunteer/Citizen URLs and vice versa; unauthorized access redirects
  to `403.php`
- Secure file uploads: MIME-type sniffing (not just extension), random filenames,
  5MB size cap, PHP execution disabled inside `uploads/` via `.htaccess`
- Output escaping via `clean()` (an `htmlspecialchars` wrapper) to prevent XSS
- `includes/` and `database/*.sql` are blocked from direct browser access via `.htaccess`

## Notes on Scope
This is a large capstone-scale system. The following are implemented with pragmatic,
dependency-free approaches appropriate for a PHP/XAMPP environment without Composer:
- **PDF export**: reports use the browser's native print-to-PDF (`window.print()`)
  with a print stylesheet that hides navigation chrome — no external PDF library needed.
- **Excel export**: served as an HTML table with an `.xls` extension, which Excel
  opens with formatting (it shows a "format and extension don't match" prompt).
  If you need a true `.xlsx`, drop in PhpSpreadsheet via Composer and swap the
  export handler in `admin/reports.php`.
- **QR attendance**: each event gets a unique QR token (`qrcodejs`, client-rendered).
  Volunteers check in at `volunteer/checkin.php` by scanning it with their phone
  camera (or typing the code); admins can also mark attendance from the
  participants list.
- **Announcements**: implemented via the existing `notifications` table (broadcast
  to all citizens) rather than a separate table, since the schema spec only
  listed 10 tables.

## Monitoring rules (how the numbers are calculated)
Defined once in `includes/functions/stats.php` and used by every dashboard, map,
report and the landing page:
- **Trees planted** = sum of quantities of *verified* planting records only.
- **Survival rate (per monitoring visit)** = healthy ÷ quantity planted × 100.
- **Current survival rate (overall / per site)** uses each record's *most recent*
  monitoring visit only, weighted by quantity: total healthy ÷ total planted of the
  monitored records. Records never monitored are excluded (unknown, not 0%).
- Trees not counted as healthy, dead or missing in a visit are treated as not
  surviving (healthy is the only count that adds to survival).

## Event lifecycle
`upcoming → ongoing → completed`, and `upcoming/ongoing → cancelled`. A cancelled
event can be reinstated to `upcoming` while its date has not passed. Admins change
status from the Events page; registered volunteers are notified of cancellations.

## Next Steps You Might Want
- Composer + PhpSpreadsheet/DomPDF for true .xlsx / PDF exports
- Automated test suite (PHPUnit) and CI
- Content-Security-Policy header once inline scripts are moved to files
