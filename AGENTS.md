# Cagayan Business

A map-based dashboard of registered businesses for the Provincial Government of Cagayan, built for the PGC Digital Innovation Challenge (prototype video due October 30, 2026). Two audiences: the role-protected Capitol workspace (Super Admin, Admin, Staff) and the public (no login, sales as bands only, a start-a-business guide, citizen wishes).
MVP: Tuguegarao City's 49 barangays, with real boundaries, population and COA finances. No official business registry was available, so the demonstration uses the simulated business set, opt-in and labeled "Simulated data"; the system is built for real records. Every finance figure comes from COA audited reports. Hosting on Laravel Cloud is planned and postponed (`docs/reference/deployment.md`).

## Stack

Laravel 13 (PHP 8.3), Inertia 3, React 19 with TypeScript, Vite 8 (through vite-plus, `vp`), Tailwind CSS 4, shadcn/ui on Radix, Fortify for login, Wayfinder for typed routes, PostgreSQL 17 with PostGIS 3.5 in Docker, Pest 4. Controllers render React pages through Inertia. The one JSON API is the public read-only `/api/v1`, with no keys.

## Start Every Session

1. **Work in this folder, `cagayan-business-kickoff`,** switching branches here. Worktrees, second clones, repository copies and worktree isolation for agents are off limits (`docs/reference/contributing.md`).
2. **Get on a work branch.** Run `git branch --show-current`. On `main` or `staging`: `git switch staging`, `git pull --ff-only`, `git switch -c <type>/short-description` with type `feat`, `bug`, `data`, `docs` or `chore`. `main` is production, `staging` is development, and work branches merge back into `staging` only. Done when the current branch is a work branch.
3. **Read the doc and path rule for the area** ("Where the Rules Live" below). The Data object is the contract between the frontend developer, the backend developer and the data and content member (`docs/reference/contributing.md`, "Roles"). Build the smallest agreed slice that works end to end.

Several agents share this checkout: read a file from disk before editing it, leave other sessions' changes in the diff as they are, and re-read your files before finishing (`/handoff`, "Working in the Shared Checkout").

## Commands

Everything runs in PowerShell. New tasks become Composer scripts.

- `composer dev` runs the app at http://localhost:8000 (server, queue, Vite). There is one dev server per machine: reuse the running one. `php artisan dev:guard` refuses a second.
- `composer setup` prepares a fresh clone. `composer doctor` checks the machine and database and prints a fix for each failure.
- **Tests are targeted** (`docs/reference/testing.md`, "Choose Checks From the Change"): run the smallest relevant test, file or group while working, carry forward results that still hold, and rerun only affected coverage after an isolated fix. `php artisan test --compact <file> --filter="name"` runs one test. `composer test:fast` runs all Pest tests and `composer test:frontend` all Node suites. `composer ci:check` is the integration and pre-push gate. Run one test command at a time; parallel workers inside one command are fine.
- **Every change to `resources/js/`, `resources/css/` or Vite config** ends with `npm run check`, `npm run types:check` and `npm run build`. Fix formatting with `npm run check:fix` and PHP with `composer lint`.
- **Data:** `composer db:up` starts the database and `composer db:reset` rebuilds the demo dataset. `composer data:towns` and `composer data:finances` load town, barangay and COA figures (`docs/reference/data-sources.md#town-figures`, `docs/reference/data-sources.md#government-finances`); `php artisan finances:export` saves sign-offs back to the CSVs; `php artisan metrics:refresh` rebuilds every `stats_` table. The COA parser runs through `composer data:finances:extract`, `:test` and `:lint`.
- **Search with `rg -g`:** PowerShell does not expand wildcard paths, so search a directory and filter with `-g` (not `app/Queries/*Finance*`).
- **Git hooks** run fast checks on commit and `ci:check` plus a build on push. Fix what they report and commit again; `--no-verify` is never used.

## How a Request Flows

```
route -> Form Request -> controller -> Query (read) or Action (write) -> Data object -> Inertia page -> components
```

- **Routes** are named `public.*` or `capitol.*`. Capitol routes live in one group with `auth` and `can:capitol`.
- **Controllers** call one Query or Action, then render one page or redirect.
- **Queries** (`app/Queries/`) read `stats_` tables and return Data objects. **Actions** (`app/Actions/`) do one write each. **Services** (`app/Services/`) hold rules several of them share, such as the privacy guard.
- **Data objects** (`app/Data/`) are plain readonly classes with exactly the fields a page needs.
- **Pages** (`resources/js/pages/`) receive typed props, with an `index.tsx` and private sections and hooks beside it. Shared UI goes in `resources/js/components/`.

## How to Write Code

- **Simple first:** the shortest clear code that solves today's task, with layers and options added when a task needs them.
- **Performance by default:** eager load with `with()` (lazy loading throws outside production), paginate lists, stream exports with `lazyById()`, aggregate in SQL, and send only the props a page renders.
- **Reuse before writing:** search `app/Queries`, `app/Services`, `app/Data`, model scopes, `resources/js/components` and `components/ui` first. Extract shared code on the third copy.
- **Trace before deleting:** check real consumers, including Laravel conventions, registrations, dynamic imports, build entries and published asset paths.
- **Comments say why,** in one short line, when the code cannot. PHPDoc only where PHPStan needs types.
- **Follow sibling files** for naming and structure, and create files with `php artisan make:* --no-interaction`.
- **Packages need the owner's yes** and a row in `docs/08-third-party.md`.
- **Laravel, Inertia, Pest, Fortify, Wayfinder or Tailwind API in play:** read `.claude/laravel-boost.md` and call the Boost `search-docs` tool for the installed version. Run `vendor/bin/pint --dirty --format agent` after editing PHP.

## Rules That Are Never Broken

- No single business's sales leaves the server, and every sales figure comes from the privacy guard.
- Pages get Data objects, never models, including shared props.
- Admin fields stay behind login, and every full record view is logged.
- Every screen and export with simulated business records shows "Simulated data". Simulated records stay off unless `CAGAYAN_SIMULATED` is true.
- Thresholds live in `config/cagayan.php` as config values.
- Metrics are defined in `docs/reference/metrics.md` and computed in SQL. A definition changes only with a human-approved doc change.
- Checklist content needs an official source and a verification date from a team member, never memory.
- Tests run on PostGIS.
- A merged migration stays as it is; changes go in a new migration.
- Docker (`compose.yaml`, `docker/`) is shared by the team and CI: change it only for a Docker task, as its own `chore/` pull request, with per-laptop settings in `.env`. Commands that delete the database (`docker compose down -v`, `docker volume rm`) are never run.
- Work reaches `staging` through pull requests, and `main` only through a release from `staging`. No direct commits or pushes to either, no force push to a shared branch, no skipped hooks.
- Commits and pull requests carry no attribution trailers or generated-by text.

If a product rule, metric or privacy rule looks wrong, or two docs disagree, stop and ask.

## Where the Rules Live

Claude Code loads each path rule when matching files are touched; other agents open it from here.

| Working on | Read | Path rule |
| :- | :- | :- |
| Any feature | `docs/03-features.md`, `docs/09-known-limitations.md` | |
| Routes, controllers, Queries, Services | `docs/reference/backend.md` | `.claude/rules/backend.md` |
| Pages, components, styling, copy | `docs/reference/frontend.md`, `docs/reference/design.md` ("Working on Existing Screens" first) | `.claude/rules/frontend.md` |
| Capitol workspace screens, roles, session | `docs/reference/design.md`, "Capitol Dashboard" | `.claude/rules/capitol.md` |
| Government finances, COA figures, economic maps | `docs/reference/metrics.md` (M19 to M31), `docs/reference/data-sources.md#government-finances` | `.claude/rules/finance.md` |
| COA parser and source collection | `docs/reference/coa-parser.md`, `docs/reference/coa-parser.md#glossary` | `.claude/rules/finance.md`, `.claude/rules/coa-collection.md` |
| Business data anywhere | `docs/reference/privacy.md` | `.claude/rules/privacy.md` |
| Any number on screen | `docs/reference/metrics.md` | |
| Migrations, models, factories, seeders | `docs/06-database.md` | `.claude/rules/database.md` |
| Tests | `docs/reference/testing.md` | `.claude/rules/testing.md` |
| Start-a-business guide content | `docs/06-database.md`, "Content outside the database" | `.claude/rules/content.md` |
| Docker | | `.claude/rules/docker.md` |
| Town figures, barangay population, boundaries | `docs/reference/data-sources.md#town-figures`, `docs/reference/data-sources.md#barangay-population`, `docs/reference/data-sources.md#boundaries` | |
| A package or an external service | `docs/08-third-party.md` | |
| Branches, commits, pull requests | `docs/reference/contributing.md` | |

## Skills

Project skills live in `.claude/skills/`. Laravel Boost owns the five listed in `boost.json`; edit the project's own.

- `/feature-builder <feature>`: build one feature as a tested vertical slice.
- `/metric-builder M10`: build one metric in SQL, test first.
- `/db-change <what>`: change the schema with its model, factory, seeder and doc.
- `/checklist-content <item>`: add a start-a-business guide item from an official source.
- `/ui-builder <screen>`: build or restyle a screen; `/design-check` reviews it before committing.
- `/privacy-check`: before committing anything that touches business data; it runs the `privacy-reviewer` agent and the privacy tests.
- `/handoff`: write or validate a handoff for another agent.
- `/commit`: review the diff, commit, and print the pull request description.
- `/open-pr`: push and open the pull request into `staging`.

## Done Means

Acceptance checks met. Relevant tests and the required static and build checks pass under `docs/reference/testing.md`, with carried-forward and targeted results reported as such. Loading, empty, not available, hidden and error states handled. The "Simulated data" label shown wherever simulated records are on. Wording follows `design.md` and `privacy.md`. `docs/03-features.md` and `docs/09-known-limitations.md` updated when a feature lands. When an agent gets something wrong twice, the correction goes into this file or the matching path rule in the same pull request.
