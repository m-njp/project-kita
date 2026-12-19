# Contributing

How the team works in one repository without breaking `staging` or `main`. Setup is in the [Installation Guide](../../INSTALLATION.md).

## Roles

Every member has one role. The role owner decides on their area and reviews changes to it. Anyone can still help anywhere. Area owners are listed in `.github/CODEOWNERS`.

One member is also the **repository owner**: GitHub settings, branch protection and releases into `main`.

### Frontend developer

- **Owns:** `resources/js/`, `resources/css/`, the maps, charts, and how both audiences' screens look and read.
- **Reads first:** [Frontend Standards](frontend.md), [Design System](design.md).

### Backend developer

- **Owns:** `app/`, `routes/`, `database/migrations/`, `database/sql/metrics/`, `config/`, the Docker setup, the privacy guard, login, exports, CI and the hosting plan.
- **Reads first:** [Backend Standards](backend.md), [Database Structure](../06-database.md), [Metrics](metrics.md), [Privacy Rules](privacy.md).

### Data and content

- **Owns:** `data/`, `database/seeders/`, `resources/content/`, the COA source collection and the submission documents.
- **Reads first:** [Data Sources](data-sources.md), [COA Parser](coa-parser.md).

### How frontend and backend split a feature

The Data object is the contract between the two developers.

1. **Agree the shape first.** In the issue, list the Data object's fields and the matching TypeScript type. Both approve it.
2. **Backend** builds the route, controller, Query or Action, Data object and server tests.
3. **Frontend** builds the page against the agreed type, with sample props until the backend merges, then switches to the real props.
4. A small feature can stay one branch with one developer.

Changes to [Metrics](metrics.md), [Privacy Rules](privacy.md) and `app/Services/Privacy/` need two reviewers, because a mistake there reaches every screen.

## Branching

Two long-lived branches. All work happens in short branches created from `staging`.

| Branch | Is | Gets changes from |
| :- | :- | :- |
| `main` | **Production.** Always releasable | `staging` only, by a release pull request |
| `staging` | **Development.** The default branch on GitHub | Work branches, by pull request |
| `feat/...`, `bug/...` and the rest | **One task.** Created from `staging`, merged back into `staging`, never into `main` | Your commits |

```
main     ──●───────────────────────────●──────   production, tagged releases
            \                         / release (merge commit)
staging  ────●──────●───────────●────●──────────   development, default branch
              \    /  \        /
   feat/home-...●──●   bug/insert●                 work branches, squash merged into staging
```

Nobody commits or pushes directly to `main` or `staging`. The hooks and GitHub branch protection refuse it.

### Branch names

`type/short-description`, lower case with hyphens.

| Type | For | Example |
| :- | :- | :- |
| `feat/` | A feature, metric or improvement | `feat/barangay-profile` |
| `bug/` | Something broken | `bug/wish-count-refresh` |
| `data/` | Seeders, boundaries, source data, checklist content | `data/coa-2026-reports` |
| `docs/` | Documents only | `docs/design-tokens` |
| `chore/` | Setup, dependencies, tooling, CI, refactors, tests | `chore/upgrade-maplibre` |

Branch types and commit types are separate: a `bug/` branch has `fix(...)` commits.

### Everyday work

```powershell
git switch staging
git pull --ff-only
git switch -c feat/short-description
```

Bring in new work from `staging`:

```powershell
git fetch origin
git merge origin/staging
```

Finish: commit, `git push -u origin feat/short-description`, then open a pull request into `staging`. It is **squash merged**: the branch becomes one commit on `staging`, titled with the pull request title.

1. **One branch per task.** Split anything past two days or about 400 changed lines.
2. **Merge, do not rebase.** Squash merge flattens history anyway.
3. **No force push to shared branches.** Only to your own, with `--force-with-lease`.
4. **Depending on unmerged work:** wait if you can; otherwise branch from it, say so in the pull request, and retarget once it merges.
5. **One working copy.** Work in your one clone and switch branches there. No git worktrees or second clones: they split the database, `.env` and branch set.

### Releases

`main` changes only through a release from `staging`, once `staging` is stable and green:

1. Open a pull request from `staging` into `main`, titled `chore(infra): release v0.4.0`.
2. Merge it with **Create a merge commit**, not squash, so `main` and `staging` keep sharing history.
3. Tag the release on `main` and push the tag:

```powershell
git switch main
git pull --ff-only
git tag v0.4.0
git push origin v0.4.0
```

Hosting is postponed, so a release deploys nothing yet; the prepared Laravel Cloud setup is in the [Deployment Plan](deployment.md). An urgent fix follows the same path faster: a `bug/` branch into `staging`, then a release.

## Commits

- Conventional Commits: `type(scope): subject`. The `commit-msg` hook checks the format.
- Types: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`, `data`.
- Scopes: `capitol`, `public`, `metrics`, `privacy`, `data`, `map`, `guide`, `infra`.
- Subject in the imperative, lower case, 72 characters or fewer, no period: `feat(capitol): add barangay profile page`.
- One logical change per commit. No attribution trailers or generated-by lines; the hook strips them.

## Checks that run on their own

`composer setup` points Git at `.githooks/`.

| When | What runs |
| :- | :- |
| `git commit` | Refuses commits on `main` and `staging`, secrets, build output and debugging leftovers. Then, for the file types changed: Pint, PHPStan, front-end format and lint, TypeScript. Docs-only commits skip the checks. Warns when dependency or Docker files change |
| Commit message | Strips attribution lines, checks the Conventional Commit format |
| `git push` | Refuses pushes to `main` and `staging`. Builds the front end and runs `composer ci:check`, including all tests. Needs the database running |
| Pull request | GitHub Actions runs CI on PostGIS and checks the title format |

If a hook fails, fix the cause: `composer lint` for PHP formatting, `npm run check:fix` for front-end formatting and lint. Never skip a hook with `--no-verify`.

## Pull requests

- Small: under about 400 changed lines, not counting lock and generated files.
- Work pull requests go into `staging`; only release pull requests go into `main`.
- The title is a Conventional Commit line.
- The description follows `.github/pull_request_template.md`. "How to check it" is required.
- One approval from the area owner; two for the files named under "Roles".
- CI must be green. Review within one working day.

## Definition of done

1. It meets the acceptance checks in its issue.
2. It has tests, including privacy cases if it touches business data ([Testing](testing.md)).
3. Relevant tests and the required static and build checks pass; `composer ci:check` passes at push.
4. It handles loading, empty, not available, hidden and error states.
5. It shows the "Simulated data" label wherever simulated business records appear.
6. Its wording follows the [Design System](design.md) and the phrases in [Privacy Rules](privacy.md).
7. Someone other than the author clicked through it.
8. The documentation it changes is updated in the same pull request, including [System Features](../03-features.md) and [Known Limitations](../09-known-limitations.md).

## The shared database

The database runs in Docker from `compose.yaml`, the same on every laptop, and CI uses the same image.

- **Daily work** only starts and stops it: `composer db:up`, `docker compose stop`.
- **Per-laptop settings go in `.env`:** `DB_PORT` and `FORWARD_DB_PORT` for a port clash, `DB_PASSWORD`. `compose.yaml` reads them.
- **A real change** (new image, new init script) is its own `chore/` pull request, reviewed by the backend developer, with the CI image kept in sync. The description says what teammates run after merging.
- **Something broken?** Run `composer doctor` first.
- **Never** `docker compose down -v`, `docker volume rm` or `docker system prune`. They delete your local database.
- **Before a rebuild** (`migrate:fresh`, `composer db:reset`), run `php artisan config:show database.connections.pgsql.database` to confirm which database it is. A rebuild deletes local accounts; restore them with `php artisan db:seed --class=DemoAccountSeeder`.
- **Before `npm ci` or `npm install`,** stop `composer dev` completely. On Windows a running Vite server locks Tailwind's native file and the install fails with `EPERM`.

## Not allowed

- Committing or pushing directly to `main` or `staging`, or force pushing a shared branch.
- Opening a work pull request into `main`.
- Skipping hooks with `--no-verify`.
- Creating git worktrees, extra clones or copies of the repository.
- Changing Docker files inside a feature branch.
- Editing a migration that has been merged.
- Committing `.env` files, database dumps or real business records.
- Adding a package without the owner's approval and a row in [Third-Party Services](../08-third-party.md).
- Changing a metric definition or a privacy rule without the two-reviewer pull request.
- Adding a checklist requirement without an official source and a verification date from a team member.

## Repository settings

Done once by the repository owner. Branch protection on a private repository needs GitHub Pro, Team or the Student Developer Pack.

1. Create `staging` from `main` without pushing to a protected branch:

   ```powershell
   git fetch origin
   gh api --method POST repos/drSabine/cagayan-central-businesses/git/refs -f ref=refs/heads/staging -f sha=$(git rev-parse origin/main)
   ```

2. Make `staging` the default branch, allow squash merges and merge commits, and delete branches after merging:

   ```powershell
   gh repo edit drSabine/cagayan-central-businesses --default-branch staging --enable-squash-merge --enable-merge-commit --enable-rebase-merge=false --delete-branch-on-merge
   ```

3. Protect both branches (one approval, CI green, no direct or force pushes):

   ```powershell
   gh api --method PUT repos/drSabine/cagayan-central-businesses/branches/main/protection --input .github/branch-protection.json
   gh api --method PUT repos/drSabine/cagayan-central-businesses/branches/staging/protection --input .github/branch-protection.json
   ```

4. Put each area owner's GitHub username in `.github/CODEOWNERS`.

## AI-assisted development

Developers working with a coding agent also follow [AGENTS.md](../../AGENTS.md), which links the project rules in `.claude/rules/` and the task skills in `.claude/skills/`.
