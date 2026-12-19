---
name: commit
description: Review the diff, run the checks the change needs, make one Conventional Commit and print the branch's pull request description. Never pushes.
argument-hint: "[optional hint about what changed]"
disable-model-invocation: true
allowed-tools: Bash(git status*) Bash(git diff*) Bash(git log*) Bash(git show*) Bash(git branch*) Bash(git switch -c *) Bash(git rev-parse*) Bash(git merge-base*) Bash(git add *) Bash(git commit *) Bash(php artisan test*) Bash(composer lint) Bash(npm run check:fix)
---

# Commit

Make one commit a teammate understands from the log, then hand the person a ready pull request description. Hint from the person, if any: $ARGUMENTS

Rules: `docs/reference/contributing.md`, "Branching" and "Commits".

## 1. Check the Branch

Run `git branch --show-current`.

- `main` or `staging`: stop and propose a work branch (AGENTS.md, "Start Every Session", step 2). Create it when the person agrees; uncommitted changes come along. The hooks refuse commits on `main` and `staging` anyway.
- A name outside `type/short-description`: say so and carry on.

## 2. Read What Changed

Run `git status`, `git diff` and `git diff --staged`, and summarize the change in one sentence. When it holds more than one logical change (a migration plus an unrelated page fix), propose the split into separate commits and wait.

## 3. Review the Diff

Walk every row and report each finding before committing.

| Check | How | When found |
| :- | :- | :- |
| `.gitignore` changed | `git diff HEAD -- .gitignore` | Show it and ask why. A new rule can hide files the team needs; a removed one can expose `.env`, build output or dumps. Commit only with a clear reason. |
| Dependencies changed | Diff `composer.json`, `composer.lock`, `package.json`, `package-lock.json` | List each package and version. A new package needs the person's approval and a row in `docs/08-third-party.md`. Manifest and lock file go in one commit; development tools go in `require-dev` or `devDependencies`. |
| Files in `public/` | `git status -- public` | `public/build/`, `public/hot` and `public/storage` stay uncommitted. A small (under about 200 KB), used icon or image is fine. |
| Secrets and private data | File names and added lines | Stage `.env.example` only, never `.env` or `.env.*`, keys, tokens, passwords, dumps or real business records. A new env key goes in `.env.example` with a safe default. |
| Generated files | `git status` | `resources/js/routes/`, `resources/js/actions/`, `resources/js/wayfinder/`, `vendor/` and `node_modules/` stay uncommitted. |
| Debugging leftovers | Added lines | Remove `dd(`, `dump(`, `ray(`, `var_dump(` and `console.log(`. |
| Docker files | `git diff HEAD -- compose.yaml docker/` | Commit only for a Docker task, as its own commit. The image tag matches `.github/workflows/ci.yml`. Add "run `composer db:up`" to the pull request's "After merging" line. |
| Edited migration | `git log origin/staging -- database/migrations/<file>` | Move the change to a new migration. |
| Docs that change too | The diff | Schema: `docs/06-database.md`. Package or service: `docs/08-third-party.md`. Finished feature: `docs/03-features.md` and `09-known-limitations.md`. |
| UI text and visuals | Changed `.tsx` | Writing and token rules from `.claude/rules/frontend.md`; run `/design-check` when unsure. |
| Business data | Controllers, Data objects, Queries, pages, exports | Run `/privacy-check` first. |

## 4. Run the Checks

- Only `*.md` files changed: skip to step 5.
- Otherwise run the tests that cover the change (`docs/reference/testing.md`, "Choose Checks From the Change"), and stop on a failure and show it. A red test is fixed before committing. The full suite runs on push.

The pre-commit hook runs Pint, PHPStan, the frontend lint and TypeScript. When it fails, fix the cause (`composer lint`, `npm run check:fix` or the reported error), stage again and commit again. `--no-verify` is never used.

## 5. Stage Named Files

`git add <path> <path>`, so only reviewed files go in (never `git add .` or `-A`).

## 6. Write the Message

- Subject: `type(scope): subject`. Imperative, lower case after the colon, 72 characters or fewer, no period. Example: `feat(capitol): add barangay profile page`.
- Types: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`, `data`. Scopes: `capitol`, `public`, `metrics`, `privacy`, `data`, `map`, `guide`, `infra`.
- A body only when the reason is not obvious from the subject: a few lines saying why, with the feature or metric id (C3, M10).
- The message ends with the subject or body: no co-author, generated-by or session trailers.

Commit with `git commit -m "<subject>"` (add `-m "<body>"` for a body); the hooks check the format. Show `git log --oneline -1`.

## 7. Print the Pull Request Description

Print it for the **whole branch** after every commit, so the person can paste it into GitHub or hand it to `/open-pr`.

1. Gather `git log --oneline origin/staging..HEAD` and `git diff --stat origin/staging...HEAD`. The pull request goes into `staging`.
2. Fill every section of `.github/pull_request_template.md` from the real commits and diff:
   - **Title:** one Conventional Commit line for the whole branch.
   - **What:** one or two plain sentences, with the feature or metric id and type.
   - **Why:** the need, linking the doc section or issue.
   - **How:** 2 to 5 bullets naming the main files and the decision behind each.
   - **How to check it:** exact URL, account, clicks and what the person should see.
   - **Impact:** database, dependencies, config and env, `.gitignore` and public files, privacy, breaking changes, from step 3. "None" where nothing changed.
   - **When:** what it depends on and what teammates run after merging (`composer install`, `npm install`, `composer db:reset`, or nothing).
   - **Who:** author from `git config user.name`, reviewers from `.github/CODEOWNERS` and the two-reviewer rule.
   - **Checklist:** tick only what is true. Answer the privacy questions or write "no business data touched".
3. Print it in one fenced `markdown` block, title first.

Pushing and opening the pull request belong to `/open-pr`.

## Done When

One commit sits on a work branch inside `staging`, every step 3 finding is resolved, the targeted tests passed (or only docs changed), the hooks passed, `git log -1` shows a correct subject with no trailers, and the filled pull request description is printed.
