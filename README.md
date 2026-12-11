# ANUBIS
**Your digital infrastructure guardian.**  
*Monitor. Detect. Protect.*

ANUBIS is a subscription-based (SaaS) website uptime monitoring and infrastructure lifecycle management web application. Designed with a sleek, guardian-inspired aesthetic, ANUBIS helps developers, agencies, and businesses keep a watchful eye over their digital assets—ensuring nothing goes offline or expires unnoticed.

> *"Watch everything. Miss nothing."*

---

## 🎯 Core Philosophy

Inspired by the mythological guardian, the ANUBIS workflow follows a continuous cycle of vigilance without sacrificing modern, developer-centric SaaS usability:

**Watch** $\rightarrow$ **Detect** $\rightarrow$ **Alert** $\rightarrow$ **Protect**

---

## 🚀 Core Modules

ANUBIS is architected around seven core modules to provide complete visibility into your infrastructure health:

* 🖥️ **Uptime Monitoring** — Real-time availability and performance checks for websites, APIs, and web services.
* 🌐 **Domain Watch** — Automated tracking of domain registrations and upcoming expiration dates.
* 🏢 **Hosting Watch** — Lifecycle tracking for server instances and hosting plan renewals.
* 🔐 **SSL Watch** — Continuous monitoring of SSL/TLS certificates to prevent unexpected security warnings and expirations.
* 🔔 **Alerts** — Instant multi-channel notifications for service downtime, degraded performance, and upcoming asset renewals.
* 📊 **Dashboard** — A unified, high-level command center displaying overall infrastructure health at a glance.
* 📝 **Assets** — Centralized inventory management to manually organize and track domains, hosts, services, and metadata.

---

## Tech stack

Anubis runs on Linux, Apache 2.4, PHP 8.3+, and Laravel 13. MySQL 8.4 is the primary deployment target, and MariaDB 11.4 is the secondary target. SQLite is available for local development and tests. Livewire, Flux, Tailwind CSS, and Vite Plus provide the UI and asset build. Laravel supports database-backed queues, cache, and sessions. Billing provider selection is still open.

---

## 🗺️ Roadmap

* [ ] **Phase 1: Prototype & MVP**
  * [x] User authentication & personal workspace setup with tenant isolation
  * [x] Basic HTTP/HTTPS Uptime Monitoring engine
  * [x] Core Dashboard & Assets CRUD
* [ ] **Phase 2: Lifecycle Watches & Alerts**
  * [x] SSL certificate expiration tracking on monitored endpoints
  * [ ] Domain WHOIS expiration lookup
  * [x] Manual domain expiration and hosting renewal reminders
  * [x] Lifecycle email alerts
  * [ ] Webhook alert integrations
* [ ] **Phase 3: SaaS & Monetization**
  * [ ] Tiered subscription plans & billing integration
  * [ ] Team member invitations & role-based access control (RBAC)
  * [ ] Public status pages

---

## 💻 Getting Started

### Workspaces and inventory

Each signup creates a personal workspace and an owner membership in the same database transaction as the account. Existing accounts get theirs automatically on the first authenticated, verified dashboard or inventory visit. The server resolves the active workspace from the signed-in account. Workspace policies require the owner membership, and asset lookups and dashboard totals are scoped to that workspace.

The dashboard displays inventory totals by type and the latest uptime state counts. Open **Assets** to add, view, edit, or delete websites, domains, hosting, and services. Each asset has a name and an HTTP or HTTPS URL, hostname, or IP address. Environment and notes are optional.

Personal workspaces cannot be transferred or deleted separately. Password-confirmed account deletion removes the account's workspace, memberships, and assets. Shared workspaces and ownership transfer are deferred.

### Local development

From the repository root, use PHP 8.3 or newer with PDO, `pdo_sqlite` for SQLite, or `pdo_mysql` for MySQL and MariaDB. Install Composer 2 and Node.js 22.18+ on the 22.x line or 24.11+ on the 24.x line. Check the rest of the PHP extensions with `composer check-platform-reqs --lock`.

```bash
cp -n .env.example .env
composer setup
composer dev
```

Accept Artisan's prompt to create the SQLite file on the first run. `composer setup` installs dependencies from the lockfiles, generates a key only when one is missing, runs migrations, and builds assets. It is intended for development and refuses to run its key step under `APP_ENV=production`. Open `http://localhost:8000`, matching the default `APP_URL`. For local mail, start a mail catcher listening on `127.0.0.1:1025` or set SMTP variables for your development relay before testing verification and reset emails. Set `APP_DEBUG=true` only on a private development machine. Plain HTTP on localhost uses `SESSION_SECURE_COOKIE=false`.

To develop against a local MySQL or MariaDB instance, create a database and scoped user first, then set `DB_CONNECTION=mysql` or `DB_CONNECTION=mariadb` and configure `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` before running setup. Register through the app or run `php artisan db:seed` in `local` to create the verified `admin@anubis.local` account with password `password` and its personal workspace. Both seeders restrict this account to `local` and `testing`. Setup does not run the seeder automatically.

### Production on Linux and Apache

1. Install Apache 2.4 with `mod_rewrite` and `mod_ssl`, PHP with the Composer-required extensions and `pdo_mysql`, Composer 2, and a supported Node version on the build host. Configure Apache to serve PHP via PHP-FPM or a supported PHP module.
2. Provision the database and credentials outside the repository. Use an account scoped to the Anubis database. Prefer separate migration credentials with schema permissions and runtime credentials with only the privileges the application requires. Set the `DB_*` variables for the chosen connection.
3. Provide the following production settings through deployment secrets or a restricted `.env` outside the web root. Generate `APP_KEY` once with `php artisan key:generate --show`, capture it securely, and preserve it across deploys. Set `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS` for your SMTP provider. Use `MAIL_SCHEME=smtps` for implicit TLS when required by the provider.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://monitor.example.com
DB_CONNECTION=mysql
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
MAIL_MAILER=smtp
```

`APP_URL` must match the public HTTPS origin, including any non-default port, with no path or trailing slash. Passkeys use it to derive the relying party host and allowed origin. Preserve `PASSKEYS_USER_HANDLE_SECRET` if you explicitly provision one. It falls back to `APP_KEY`.

4. Point Apache at `public/`. Redirect HTTP to the canonical HTTPS host and configure a valid certificate on the TLS virtual host. For example, include the following in the HTTPS virtual host, alongside your certificate and PHP handler configuration.

```apache
ServerName monitor.example.com
DocumentRoot /srv/anubis/public

<Directory /srv/anubis/public>
    Options -Indexes -MultiViews
    AllowOverride FileInfo Options
    Require all granted
</Directory>
```

The override settings allow the shipped `public/.htaccess` to handle Laravel routes. Give the deployment and PHP service users the access they need through a dedicated group or ACLs. Only `storage/` and `bootstrap/cache/` need application runtime write access. Keep source code, dependencies, built assets, and production secrets read-only to the PHP service account, with secret files readable only by the accounts that require them.

5. Build the release and run migrations with deployment credentials. If you use separate runtime credentials, switch back to them before caching configuration. Configure the scheduler and supervised queue worker as described below.

```bash
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan config:clear
php artisan migrate --force
php artisan config:cache
apachectl configtest
```

### Uptime monitoring

In **Assets**, enable monitoring for a Website or Service with a public HTTP or HTTPS URL. Existing inventory starts unmonitored. The scheduler selects due assets every minute and queues checks on the dedicated database-backed `uptime` queue. Apache validates URL syntax and obvious disallowed destinations on save. DNS resolution and HTTP requests run in the worker.

| Environment variable | Default | Behavior |
| --- | --- | --- |
| `UPTIME_INTERVAL_MINUTES` | `1` | Scheduler minute slots between checks. Worker delays can shift the completion time. |
| `UPTIME_ATTEMPTS` | `2` | One or two attempts. Timeouts, transport and DNS errors, and HTTP 5xx responses can retry once per cycle. |
| `UPTIME_DEGRADED_MS` | `1000` | A successful response at or above this threshold is degraded. |

A final HTTP 2xx response is healthy or degraded based on latency. Other outcomes are down. Each completed cycle stores its final outcome, elapsed milliseconds, HTTP code when available, reason, and timestamp under the asset. Editing monitoring settings resets the current state and preserves earlier results. The dashboard uptime summary and inventory refresh every minute while visible. Inventory polling pauses while the editor is open.

Run the scheduler every minute under the deployment service account.

~~~cron
* * * * * cd /srv/anubis && /usr/bin/php artisan schedule:run
~~~

Supervise the Linux worker with PHP cURL, PCNTL, and CLI subprocess support (`proc_open`). Keep the database queue visibility timeout above the 25-second job timeout and use the shared database cache for worker and scheduler locks. Restart workers after deployment with `php artisan queue:restart`. For a local check, run `php artisan uptime:dispatch` and then `php artisan queue:work database --queue=uptime --stop-when-empty`.

~~~bash
php artisan queue:work database --queue=uptime --timeout=25
~~~

Only standard HTTP and HTTPS ports are permitted. The worker rejects local and non-global IP ranges, validates all returned A and AAAA addresses, and pins an approved address with proxies disabled and TLS verification enabled. It validates and resolves each redirect separately, follows at most three hops, and blocks HTTPS downgrades. Each attempt has an eight-second deadline across hops, a two-second limit per DNS lookup and connection, and 16 KiB of headers and 64 KiB of body per hop.

### Lifecycle watches and alerts

Set domain expiration and hosting renewal dates in **Assets**. Calendar dates reach their deadline at 23:59:59 UTC. TLS expiry comes from the verified leaf certificate on the monitored hostname, including a same-host HTTP-to-HTTPS redirect. TLS requires the PHP cURL and OpenSSL extensions on the worker. A failed observation keeps the last verified expiry. Changing the monitored hostname or disabling tracking clears that observation. A certificate that has never been verified shows an unknown expiry.

The scheduler queues an evaluation every 15 minutes. Set `LIFECYCLE_LEAD_DAYS` to a comma-separated list of positive whole days from 1 to 365. The default is `30,14,7,1`. The evaluator uses the most urgent applicable threshold and also alerts at expiry. Acknowledging an alert hides its current tier. Later tiers remain eligible. When a later deadline moves a previously alerted watch outside the warning window, Anubis closes the old alert and records one recovery. Clearing a date closes its alerts.

The dashboard lists active lifecycle alerts and upcoming renewals. Under **Email settings**, the workspace owner can enable mail and enter up to 20 recipients. Email starts disabled. Anubis creates delivery requests for new alert and recovery events. Recipients added later receive future events. Configure SMTP as described under production setup and supervise a dedicated worker for the alert evaluation and notification queue alongside the uptime worker.

```bash
php artisan queue:work lifecycle --queue=alerts --timeout=240
```

The `lifecycle` connection uses the application's database and jobs table so delivery requests and queued jobs commit together. Keep its 300-second visibility timeout above the worker timeout. For a local end-to-end check, run `php artisan schedule:work` and start both the `uptime` and `alerts` workers separately from `composer dev`.

### Verification

```bash
# SQLite defaults to an isolated in-memory database for tests.
composer ci:check

# Create this disposable database and scoped user before running the suite.
# Export DB_PASSWORD from your local secret store first.
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
  DB_DATABASE=anubis_test DB_USERNAME=anubis_test composer ci:check
```

Use `DB_CONNECTION=mariadb` for the MariaDB check. Always use a dedicated test database. Pest refreshes its schema and the test database will be cleared. CI runs lint, static analysis, and Pest for SQLite, MySQL, and MariaDB on Linux.

After deploying behind Apache, check `/up`, the compiled assets, registration, verification and reset email delivery, authenticated Livewire requests, and browser passkey registration and sign-in. Verify that protected requests redirect correctly, session cookies carry `Secure` and `HttpOnly`, and requests for `/.env`, `/.git/config`, and `/storage/logs/laravel.log` do not expose files. Before enabling passkeys on MySQL or MariaDB, verify case-sensitive storage and lookup of base64url credential IDs. The current migration inherits the connection's case-insensitive collation.

---

## 📄 License

License confirmation is pending. The original README describes the project as proprietary with all rights reserved, while `composer.json` declares MIT. Confirm the intended license before distributing the project.
