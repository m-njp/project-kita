---
name: open-pr
description: Push the current work branch and open a pull request into staging, filled in from the real commits, that a teammate can review in ten minutes.
argument-hint: "[feature or metric id, e.g. C3 or M10]"
disable-model-invocation: true
allowed-tools: Bash(git status*) Bash(git diff*) Bash(git log*) Bash(git branch*) Bash(git fetch*) Bash(git merge origin/staging) Bash(git push -u origin *) Bash(gh pr create *) Bash(gh pr view *)
---

# Open a Pull Request

Feature or metric id from the person, if given: $ARGUMENTS

Rules: `docs/reference/contributing.md`, "Branching" and "Pull requests". Template: `.github/pull_request_template.md`. Work pull requests go into `staging`; a release (`staging` into `main`) is opened by a person (`contributing.md`, "Releases").

## Steps

1. **Check the branch.** `git branch --show-current` is a work branch. Uncommitted changes: stop and suggest `/commit`.
2. **Bring in `staging`:** `git fetch origin`, then `git merge origin/staging` when the branch is behind. Resolve conflicts with the person; GitHub requires a current branch before merging.
3. **Check the size:** `git diff --stat origin/staging...HEAD`. Over about 400 changed lines (lock and generated files aside), say so and suggest a split before continuing.
4. **Push:** `git push -u origin <branch>`. The pre-push hook builds the frontend and runs `composer ci:check`, the same as CI, with the database running (`composer db:up`). When it fails, fix the cause and push again. Push without `--no-verify` and without force.
5. **Write the description.** Reuse the one `/commit` printed in this session when nothing changed since; otherwise fill the template from `git log origin/staging..HEAD` and the diff, as `/commit` step 7 describes. "None" where nothing changed, and ticks only for what is true.
6. **Title:** one Conventional Commit line, `type(scope): subject`, 72 characters or fewer. Squash merge makes it the commit on `staging`, and CI checks the format. The body ends without generated-by or AI attribution lines.
7. **Create it:** write the body to a temporary file so line breaks survive PowerShell, then `gh pr create --base staging --title "<title>" --body-file <file>`. Print the link.
8. **Remind the person** to attach screenshots for visual changes.

## Done When

The branch is pushed with the hooks passing, a pull request into `staging` exists with a valid title and a fully filled description, and its link is shown.
