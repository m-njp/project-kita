---
name: privacy-check
description: Privacy review before a commit or pull request whose diff touches controllers, Data objects, Queries, exports, pages or queries over business data. Runs the privacy-reviewer agent on the diff and the privacy tests.
argument-hint: "[optional base branch or file list]"
---

# Privacy Check

Scope given by the person, if any: $ARGUMENTS. Otherwise the working tree and branch against `staging`.

The review itself belongs to the `privacy-reviewer` agent (`.claude/agents/privacy-reviewer.md`), which holds the rule-by-rule method and runs in a fresh context, away from the author's assumptions. This skill supplies what the agent cannot do with read-only tools.

## Steps

1. **Collect the diff:** `git diff origin/staging...HEAD` plus `git diff` for uncommitted work, and list the changed files.
2. **Dispatch the `privacy-reviewer` agent** with the diff and the file list.
3. **Run the privacy tests:** `php artisan test --compact tests/Feature/Privacy`, plus the tests covering the changed files.
4. **Report** the agent's findings by rule id, each with file, line, who could see what and the smallest fix, followed by the test results. Fix only when asked.

## Done When

The agent has returned a verdict for every numbered rule, the privacy tests and the changed files' tests have run, and both are reported.
