<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/brand/kita-logo-reverse.svg">
    <img src="docs/brand/kita-logo.svg" alt="Kita" width="280">
  </picture>
</p>

# Installation Guide

How to install, configure and run Kita on a developer machine, from a clean Windows laptop to a signed-in workspace. What the system is and how it is built is in the [README](README.md) and the [documentation](docs/README.md).

The short version, for a machine that already has every prerequisite and Docker Desktop running:

```powershell
composer setup
```

```powershell
composer dev
```

Then open http://localhost:8000.

## Contents

1. [Prerequisites](#prerequisites)
2. [Installation](#installation)
3. [Configuration](#configuration)
4. [Ask Kita Keys (Groq and Upstash)](#ask-kita-keys-groq-and-upstash)
5. [Running the System](#running-the-system)
6. [A First Tour](#a-first-tour)
7. [Data and the Database](#data-and-the-database)
8. [COA Parser](#coa-parser)
9. [Testing and Checks](#testing-and-checks)
10. [Commands](#commands)
11. [Troubleshooting](#troubleshooting)

---

## Prerequisites

The guide is written for Windows and PowerShell. Install each tool, open a **new** PowerShell window, and run its check.

| Tool | Version | Get it | Check |
| :- | :- | :- | :- |
| Git | any recent | https://git-scm.com/download/win | `git --version` |
| PHP | 8.3.36 or a newer 8.3 patch | WAMP, Laravel Herd or https://php.new | `php -v` |
| Composer | 2.x | https://getcomposer.org/download | `composer --version` |
| Node.js | 22 or newer | https://nodejs.org (LTS) | `node --version` |
| Docker Desktop | any recent | https://www.docker.com/products/docker-desktop | `docker --version` |
| Python | 3.13 (only to run the COA parser) | https://www.python.org | `python --version` |
| GitHub CLI | optional | `winget install GitHub.cli` | `gh --version` |

Install the latest PHP 8.3 security patch for both the command line and any web server, and keep `session.upload_progress.enabled=0` in `php.ini`.

### PHP extensions

The application talks to PostgreSQL through `pdo_pgsql` and `pgsql`.

1. Run `php --ini` and note the "Loaded Configuration File".
2. In that file, remove the `;` in front of `extension=pdo_pgsql` and `extension=pgsql`.
3. Open a new PowerShell window and run `php -m`. Both extensions must be listed.

With WAMP, the command line reads `php.ini` and the web server reads `phpForApache.ini`, so other projects are unaffected.

## Installation

1. **Start Docker Desktop** and wait for "Engine running". `docker info` must print details, not an error.

2. **Set your Git identity** (use your GitHub email):

   ```powershell
   git config --global user.name "Your Name"
   ```

   ```powershell
   git config --global user.email "you@example.com"
   ```

3. **Clone the repository:**

   ```powershell
   git clone https://github.com/m-njp/cagayan-central-businesses.git
   ```

   ```powershell
   cd cagayan-central-businesses
   ```

4. **Run the setup:**

   ```powershell
   composer setup
   ```

   It runs these steps in order, and is safe to run again:

   | Step | Command it runs |
   | :- | :- |
   | Install PHP packages | `composer install` |
   | Create `.env` from `.env.example` (only when `.env` is missing) | `php -r "copy(...)"` |
   | Generate the app key | `php artisan key:generate` |
   | Turn on the Git hooks | `git config core.hooksPath .githooks` |
   | Start the database and wait for it | `docker compose up -d --wait`, `php artisan app:wait-for-db` |
   | Create the tables | `php artisan migrate --force` |
   | Load reference data, demo accounts and sample wishes | `php artisan db:seed --force` |
   | Build the summary tables | `php artisan metrics:refresh` |
   | Install and build the front end | `npm install`, `npm run build` |
   | Check the machine | `php artisan app:doctor` |

   **Check:** the last part prints every doctor check as PASS. A failed check prints its fix.

5. **Check the Git hooks:**

   ```powershell
   git config core.hooksPath
   ```

   It prints `.githooks`. If not, run `git config core.hooksPath .githooks`.

6. **Optional: add the Ask Kita keys** as described in [Ask Kita Keys](#ask-kita-keys-groq-and-upstash). The app runs without them.

## Configuration

Settings live in `.env`, created from [`.env.example`](.env.example). `.env` is ignored by Git and is never committed. `.env.example` holds safe defaults only and explains every setting in comments.

| Variable | Default | Purpose |
| :- | :- | :- |
| `APP_ENV`, `APP_DEBUG`, `APP_URL` | `local`, `true`, `http://localhost:8000` | Environment. `APP_DEBUG=false` on any machine others can reach |
| `APP_KEY` | generated | Encryption key. Created by `composer setup`; never shared |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `127.0.0.1`, `5432`, `cagayan_business`, `cagayan`, `secret` | Database connection |
| `FORWARD_DB_PORT` | `5432` | Host port Docker publishes. Change it together with `DB_PORT` when 5432 is taken |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database` | Sessions, cache and the queue in PostgreSQL. No Redis is needed |
| `CAGAYAN_ADMIN_LOGIN_PATH` | `staff-sign-in` | The workspace login path. Use a long random value on any shared machine |
| `CAGAYAN_SIMULATED` | `false` | `true` loads the simulated business records for a presentation |
| `DEMO_SUPER_ADMIN_*`, `DEMO_ADMIN_*`, `DEMO_STAFF_*` | demo accounts | Local demo accounts, one per role. Change the passwords on any shared machine |
| `GROQ_API_KEY` | empty | Ask Kita answers and voice |
| `UPSTASH_VECTOR_REST_URL`, `UPSTASH_VECTOR_REST_TOKEN` | empty | Ask Kita knowledge search |
| `ASK_NAMESPACE` | empty (uses `APP_ENV`) | This environment's namespace in the Upstash index |

Product thresholds (privacy rules, limits, years) live in `config/cagayan.php`, not in `.env`. After editing `.env`, run `php artisan config:clear`.

## Ask Kita Keys (Groq and Upstash)

Ask Kita is the public question box. It works in two levels:

| Keys set | What Ask Kita does |
| :- | :- |
| None | Answers from verified figures and knowledge text, matches words locally, reads answers with the browser voice |
| Groq | Writes answers with a Groq model, writes spoken questions down, and speaks answers in Kita's voice |
| Groq and Upstash Vector | All of the above, and finds knowledge entries by meaning instead of by words |

Use free-tier keys. Put real values only in your own `.env`, and in the host's environment settings once the system is hosted. Never paste them into `.env.example`, a commit, an issue or a chat.

### Groq

1. Sign in at https://console.groq.com/home.
2. Open **API Keys**, then **Create API Key**. Name it after the environment (for example `kita-local`).
3. Copy the key at once; Groq does not show it again.
4. In `.env`, set `GROQ_API_KEY=` to the key.

### Upstash Vector

1. Sign in at https://console.upstash.com/ and open **Vector**, then **Create Index**.
2. Use these settings. The embedding model matters: the app sends plain text and lets Upstash embed it.

   | Setting | Value |
   | :- | :- |
   | Name | `kita-ask` |
   | Region | `us-east-1` |
   | Type | Dense |
   | Similarity metric | COSINE |
   | Embedding model | `openai/text-embedding-3-small` |

3. Open the index's **Connect** tab and copy the REST URL and REST token into `.env`:

   ```
   UPSTASH_VECTOR_REST_URL=
   UPSTASH_VECTOR_REST_TOKEN=
   ```

4. Leave `ASK_NAMESPACE` empty. The app then uses `APP_ENV`, so local, staging and production share one index without sharing entries.

### Load and check

```powershell
php artisan config:clear
```

```powershell
php artisan ask:index
```

`ask:index` sends only the public knowledge entries that changed. Use `php artisan ask:index --fresh` to empty this environment's namespace and send every entry again. Then open http://localhost:8000 and ask a question in the Ask Kita box.

Ask Kita sends Groq and Upstash only public text: the question, knowledge entries and verified government figures. It never sends business records, sales or a wish's reason ([Privacy Rules](docs/reference/privacy.md)).

### Upstash Redis

The app does not use Redis. Sessions, cache and the queue run on the database. `.env.example` lists `UPSTASH_REDIS_REST_URL` and `UPSTASH_REDIS_REST_TOKEN` as commented placeholders only; no code reads them.

### If a key is exposed

1. Create a new key in the console (Groq: **API Keys**; Upstash: the index's token settings) and revoke the old one.
2. Put the new value in `.env` (and in the host's environment settings once the system is hosted).
3. Run `php artisan config:clear`.

## Running the System

```powershell
composer db:up
```

```powershell
composer dev
```

`composer dev` runs three processes together and labels their output:

| Name | Process | Purpose |
| :- | :- | :- |
| `server` | `php artisan serve` | The app at http://localhost:8000 |
| `queue` | `php artisan queue:listen --tries=1` | Background jobs, such as reading an uploaded COA report |
| `vite` | `npm run dev` | Front-end live reload |

Only one dev server runs per machine; `php artisan dev:guard` refuses a second. Press `Ctrl+C` to stop it, and run `docker compose stop` to stop the database. Your data stays in the Docker volume.

## A First Tour

### Demonstration data

The government finances are real: every figure comes from audited COA Annual Audit Reports, read by the parser. Business records are simulated for the demonstration, because no official business registry was available. To see businesses on the map, in the directory and in the workspace, turn the simulated set on and rebuild:

1. In `.env`, set `CAGAYAN_SIMULATED=true`.
2. Run `php artisan config:clear`, then `composer db:reset`.

Every screen then shows the "Simulated data" label. Set it back to `false` and run `composer db:reset` again to remove them.

Gaps in the finance trends are expected: the parser holds every figure that needs human verification until a person signs it off, so nothing unverified is published.

### Public side

| Page | URL |
| :- | :- |
| Home and province map | http://localhost:8000/ |
| Economy (government finances) | http://localhost:8000/economic-performance |
| Businesses | http://localhost:8000/businesses |
| Wishes | http://localhost:8000/wishes |
| About the Data | http://localhost:8000/about-the-data |
| Public API | http://localhost:8000/api/v1/businesses |

### Capitol workspace

| What | URL |
| :- | :- |
| Workspace login | http://localhost:8000/staff-sign-in |
| Workspace home | http://localhost:8000/capitol |

The login path comes from `CAGAYAN_ADMIN_LOGIN_PATH` (default `staff-sign-in`). No public page links to it, so open it by typing the URL.

1. Open http://localhost:8000/staff-sign-in.
2. Press a quick sign-in button for **Super Admin**, **Admin** or **Staff**, or type the email and password from the `DEMO_*` lines in `.env`.
3. The workspace opens at http://localhost:8000/capitol. The sidebar shows only the pages the role may open ([User Roles](docs/04-user-roles.md)).

### Quick sign-in is for local development only

The quick sign-in buttons log in as a seeded demo account with one click, without a password. They exist so developers and presenters can switch roles fast on their own machine.

- They appear only while `APP_ENV=local`. On any other environment the buttons are not shown and their route answers 404 (`DemoLoginQuery`, `DemoLoginController`).
- The demo accounts use the passwords in `.env` (`password` by default).

**Before the system goes public, remove quick sign-in and the demo accounts:**

1. Delete the quick sign-in feature: the `admin.login.demo` route in `routes/web.php`, `app/Http/Controllers/DemoLoginController.php`, `app/Queries/DemoLoginQuery.php`, `app/Data/DemoLoginOption.php`, the `demoLogins` shared prop in `HandleInertiaRequests` and its types in `resources/js/types/`, the buttons on the login page, and `tests/Feature/Auth/DemoLoginTest.php`.
2. Never run `DemoAccountSeeder` or plain `db:seed` on the public environment. Create real accounts and give them roles with `php artisan workspace:role`.
3. Delete any demo account already in that database.
4. Set `APP_ENV=production`, `APP_DEBUG=false` and a long random `CAGAYAN_ADMIN_LOGIN_PATH`. Production refuses to serve the default `staff-sign-in` path.

The prepared hosting setup, environment variables and seeding rules are in the [Deployment Plan](docs/reference/deployment.md).

### Demo accounts

To change a demo login, edit the `DEMO_*` lines in `.env`, then run:

```powershell
php artisan db:seed --class=DemoAccountSeeder
```

To give an existing account a role:

```powershell
php artisan workspace:role someone@example.com admin
```

## Data and the Database

The database files are part of the repository:

| What | Where |
| :- | :- |
| Schema | `database/migrations/` |
| Reference and sample data | `database/seeders/`, `data/` |
| Metric SQL | `database/sql/metrics/` |
| Schema description and ERD | [Database Structure](docs/06-database.md) |
| Where each data set comes from | [Data Sources](docs/reference/data-sources.md) |

Connect with DBeaver or pgAdmin while the database runs:

| Setting | Value |
| :- | :- |
| Host | `127.0.0.1` |
| Port | `5432` (or `DB_PORT`) |
| Database | `cagayan_business` (tests use `cagayan_business_test`) |
| User | `cagayan` |
| Password | `secret` |

To see the shapes, add a PostgreSQL connection in QGIS with the same settings, then add the `barangays` table.

Rebuild or reload data:

| Task | Command |
| :- | :- |
| Rebuild everything from scratch (deletes local data) | `composer db:reset` |
| Reload town figures and barangay population from CSV | `composer data:towns` |
| Reload parsed COA figures and replay sign-offs | `composer data:finances` |
| Save workspace sign-offs back to the CSVs | `php artisan finances:export` |
| Rebuild every summary table | `php artisan metrics:refresh` |

## COA Parser

`tools/coa/` is a Python program that reads COA Executive Summary PDFs into figures for review. The first run creates `tools/coa/.venv` and installs the pinned packages from `tools/coa/requirements-dev.txt` by itself.

| Task | Command |
| :- | :- |
| Read every committed report | `composer data:finances:extract` |
| Parser tests | `composer data:finances:test` |
| Parser format and lint | `composer data:finances:lint` |

Every value change in the extraction diff is checked against its PDF page before it is imported. The full guide is in [COA Parser](docs/reference/coa-parser.md).

## Testing and Checks

Tests run against PostgreSQL with PostGIS, so start the database first (`composer db:up`).

| Check | Command |
| :- | :- |
| One test file | `php artisan test --compact tests/Feature/Public/PublicBusinessesTest.php` |
| One test by name | `php artisan test --compact <file> --filter="name"` |
| All PHP tests | `composer test:fast` |
| Front-end helper tests | `composer test:frontend` |
| PHP static analysis | `composer types:check` |
| Front-end format, lint, types, build | `npm run check`, `npm run types:check`, `npm run build` |
| Everything CI runs | `composer ci:check` |

Run the smallest relevant test while working, and `composer ci:check` before a push. The full guide is in [Testing](docs/reference/testing.md).

## Commands

| Command | What it does |
| :- | :- |
| `composer setup` | First-time setup. Safe to rerun |
| `composer dev` | Runs the app, the queue worker and Vite with live reload |
| `composer db:up` | Starts the database container |
| `composer db:reset` | Deletes local data and rebuilds the database with reference data |
| `composer doctor` | Checks PHP, extensions, Docker and the database, with a fix for each failure |
| `composer data:towns` | Loads town figures and barangay population from CSV |
| `composer data:finances` | Loads parsed COA figures and replays sign-offs |
| `composer ask:index` | Sends changed Ask Kita knowledge entries to Upstash Vector |
| `php artisan metrics:refresh` | Rebuilds the summary tables |
| `php artisan workspace:role <email> <role>` | Gives an existing account the `super_admin`, `admin` or `staff` role |
| `composer test:fast` | Runs all PHP tests |
| `php artisan test --compact <file>` | Runs one test file |
| `composer test:frontend` | Runs the front-end helper tests |
| `composer ci:check` | Everything CI checks: front-end format and lint, TypeScript, Node tests, PHP format, static analysis, PHP tests |
| `composer lint` | Fixes PHP formatting |
| `npm run check:fix` | Fixes front-end formatting and lint |
| `npm run build` | Builds the front end |
| `composer data:finances:extract` | Runs the COA parser over every committed report |

## Troubleshooting

Run `composer doctor` first. It prints the fix for anything wrong.

| Problem | Fix |
| :- | :- |
| Port 5432 is already in use | Set `DB_PORT=5433` and `FORWARD_DB_PORT=5433` in `.env`, then `composer db:up` |
| `could not find driver` | The PostgreSQL extensions are off for the command line. Redo [PHP extensions](#php-extensions) with the file `php --ini` shows |
| `failed to connect to the docker API` or `Cannot connect to the database` | Start Docker Desktop, wait for "Engine running", then `composer db:up` |
| `php -v` shows 8.2 or lower | Install PHP 8.3 and put its folder first in `PATH` |
| A commit or push is refused | Read the message; it names the failed check and its fix, usually `composer lint` or `npm run check:fix`. A push needs the database running |
| The map is empty | `composer db:reset` |
| Ask Kita answers without a model or voice | `GROQ_API_KEY` is empty or wrong. Set it, then `php artisan config:clear` |
| Ask Kita finds no knowledge by meaning | Set the Upstash Vector URL and token, then `php artisan config:clear` and `php artisan ask:index` |
| A changed `.env` value has no effect | `php artisan config:clear` |
| PHPStan runs out of memory | Use `composer types:check`, which sets `--memory-limit=1G` |
| `npm install` fails with `EPERM` | Stop `composer dev` completely, then install again |
| A COA upload stays Waiting | The queue worker is not running; `composer dev` includes it |
| `composer dev` refuses to start | Another dev server already runs on this machine. Use it, or stop it first |
