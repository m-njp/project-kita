> [!IMPORTANT]
> **This project is officially retired.** This repository is archived as a historical record and receives no further updates, fixes or support.

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/brand/kita-logo-reverse.svg">
    <img src="docs/brand/kita-logo.svg" alt="Kita" width="360">
  </picture>
</p>

<p align="center"><strong>CAGAYAN, SEEN</strong></p>

<p align="center">
  A map-based platform of audited government finances, census population and registered businesses<br>
  for the Provincial Government of Cagayan.
</p>

<p align="center">
  <a href="#quick-start">Quick Start</a> &emsp;
  <a href="INSTALLATION.md">Installation Guide</a> &emsp;
  <a href="INSTALLATION.md#ask-kita-keys-groq-and-upstash">Ask Kita Keys</a> &emsp;
  <a href="INSTALLATION.md#commands">Commands</a> &emsp;
  <a href="INSTALLATION.md#troubleshooting">Troubleshooting</a> &emsp;
  <a href="docs/README.md">Documentation</a>
</p>

## 2nd Runner-Up, Digital Innovation Challenge 2026

Kita placed **2nd Runner-Up** in Cagayan's first ever **Digital Innovation Challenge** and won **₱50,000**. This repository keeps the system as it stood at its final release.

| Project record | |
| :- | :- |
| **Status** | Retired and archived, December 2026 |
| **Award** | 2nd Runner-Up |
| **Prize** | ₱50,000 |
| **Event** | Digital Innovation Challenge 2026, the first in Cagayan |
| **Built for** | Provincial Government of Cagayan |
| **Final release** | [v0.5.0](https://github.com/m-njp/project-kita/tree/v0.5.0) |
| **Turnover** | The challenge guidelines require winning teams to turn over the system |

---

## Contents

1. [About Kita](#about-kita)
2. [Technology Stack](#technology-stack)
3. [Quick Start](#quick-start)
4. [Before You Change Anything](#before-you-change-anything)
5. [Hosting Status](#hosting-status)
6. [Repository Layout](#repository-layout)
7. [Documentation](#documentation)
8. [AI-Assisted Development](#ai-assisted-development)

---

## About Kita

Kita brings together audited local government finances from the Commission on Audit (COA), census population from the Philippine Statistics Authority (PSA), and registered business records, for Cagayan's 29 local government units (LGUs) and 820 barangays. It was built for the PGC Digital Innovation Challenge 2026.

It has two sides:

| Side | Who | What they get |
| :- | :- | :- |
| **Public** | Anyone, no login | A province map; audited Income, Expenses and financial condition per LGU, each linked to its source page; a business directory; a business wish form; the Ask Kita question box; a read-only public API |
| **Capitol workspace** | Super Admin, Admin, Staff | Data entry and review for finance figures, population and business records; dashboards and analytics; community wishes; activity logs |

> **About the data.** Boundaries and population are real. All government finance figures, without exception, come from the audited [COA Annual Audit Reports](https://www.coa.gov.ph/reports/annual-audit-reports/aar-local-government-units/), extracted and read by the parser. Business records are simulated for the demonstration, including every business name, location and industry, because no official business registry was available to the developers; they load only when `CAGAYAN_SIMULATED=true`, and every screen that shows them says "Simulated data". The Tuguegarao City wishes on the Economy page are sample data and are labeled.

How it works is described in the [System Technical Overview](docs/01-system-overview.md).

## Technology Stack

| Layer | Technology |
| :- | :- |
| Server | PHP 8.3, Laravel 13, Laravel Fortify (login), Laravel Wayfinder (typed routes) |
| Front end | React 19, TypeScript 5.9, Inertia.js 3, Tailwind CSS 4, shadcn/ui on Radix, MapLibre GL, Recharts |
| Build | Vite+ (`vp`) 1.4, Node 22 |
| Database | PostgreSQL 17 with PostGIS 3.5, in Docker |
| COA parser | Python 3.13, pdfplumber, pypdfium2 |
| Tests | Pest 4, PHPStan (Larastan), Pint, Node test runner, pytest |
| External services | Groq and Upstash Vector (Ask Kita, optional), OpenFreeMap (basemap, optional) |
| Hosting | Runs locally; Laravel Cloud planned, postponed |

Exact versions are in [Technology Stack](docs/02-technology-stack.md).

## Quick Start

For a machine that already has every [prerequisite](INSTALLATION.md#prerequisites), with Docker Desktop running:

```powershell
git clone https://github.com/m-njp/cagayan-central-businesses.git
```

```powershell
cd cagayan-central-businesses
```

```powershell
composer setup
```

```powershell
composer dev
```

Open http://localhost:8000. The workspace login is at http://localhost:8000/staff-sign-in, with quick sign-in buttons for each role on a local machine. The [Installation Guide](INSTALLATION.md) explains these commands step by step: prerequisites, configuration, the Ask Kita keys, signing in, data, tests, every command and troubleshooting.

## Before You Change Anything

Read these rules once. The Git hooks enforce most of them.

1. **Work on a branch.** `main` is production and `staging` is development. Start from `staging`:

   ```powershell
   git switch staging
   ```

   ```powershell
   git pull --ff-only
   ```

   ```powershell
   git switch -c feat/short-description
   ```

   Use the prefix `feat`, `bug`, `data`, `docs` or `chore`. Work reaches `staging` through a pull request and `main` only through a release.
2. **Never commit secrets.** `.env`, API keys, tokens and passwords stay out of Git. A new setting goes in `.env.example` with a safe default and a comment.
3. **Never skip the hooks.** A refused commit or push names the failed check and its fix. `--no-verify` and force pushes to shared branches are not used.
4. **A merged migration stays as it is.** Schema changes go in a new migration.
5. **Business sales never leave the server one business at a time.** Every sales figure goes through the privacy guard ([Privacy Rules](docs/reference/privacy.md)).
6. **Thresholds live in `config/cagayan.php`,** never as literals in PHP, SQL or React.
7. **Read the standard for the area first:** [Backend](docs/reference/backend.md), [Frontend](docs/reference/frontend.md), [Design](docs/reference/design.md), [Metrics](docs/reference/metrics.md), [Testing](docs/reference/testing.md).
8. **Keep the database volume.** Never run `docker compose down -v` or `docker volume rm`; they delete the database. Use `docker compose stop`.

Branches, commits, pull requests and releases are described in [Contributing](docs/reference/contributing.md).

## Hosting Status

The system was planned for deployment on Laravel Cloud. Deployment was postponed due to the time constraints of the competition, and the system currently runs on developer machines with its database in Docker. The prepared Laravel Cloud setup is kept in [Deployment Plan](docs/reference/deployment.md).

Before the system goes public, remove the local quick sign-in and the demo accounts, as listed in [Quick sign-in is for local development only](INSTALLATION.md#quick-sign-in-is-for-local-development-only).

## Repository Layout

```
app/            Laravel code: controllers, requests, Queries, Actions, Services, Data objects, models
config/         Configuration; config/cagayan.php holds every product threshold
database/       Migrations, seeders, factories, metric SQL
data/           Source data: boundaries, census, COA reports and parsed finance CSVs
resources/      React pages and components, CSS tokens, content, fonts
routes/         web, public, capitol and api routes
tests/          Pest and Node tests
tools/coa/      Python COA parser
docs/           Technical documentation and brand assets
.githooks/      Commit and push checks
.github/        CI, pull request and issue templates
```

## Documentation

| Deliverable | Where |
| :- | :- |
| Installation guide | [INSTALLATION.md](INSTALLATION.md) |
| Documentation index | [docs/](docs/README.md) |
| System technical overview | [docs/](docs/01-system-overview.md) |
| System architecture diagram | [System Architecture](docs/05-architecture.md) |
| Database schema and ERD | [Database Structure](docs/06-database.md), `database/migrations/` |
| System workflows | [Workflows](docs/07-workflows.md) |
| Third-party services and licenses | [Third-Party Services](docs/08-third-party.md) |
| Known limitations | [Known Limitations](docs/09-known-limitations.md) |
| Engineering standards | [docs/reference/](docs/README.md#engineering-reference) |
| Contributing workflow | [Contributing](docs/reference/contributing.md) |

## AI-Assisted Development

Developers working with a coding agent also follow [AGENTS.md](AGENTS.md), which links the project rules in `.claude/rules/` and the task skills in `.claude/skills/`.
