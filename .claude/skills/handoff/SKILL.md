---
name: handoff
description: Handoff work. Use when the owner asks for a handoff, when ending a long session, when starting from another agent's handoff, or for the rules of the checkout several agents share.
argument-hint: "[write | validate] [topic]"
---

# Handoff

A handoff is for a reader with no chat history. It states what is true now, what was verified and how, and what is not done, and every claim in it was checked by its writer.

## Working in the Shared Checkout

Several agents edit this one folder at the same time.

1. **Start:** `git branch --show-current`, `git status --short`, then any handoff the owner pointed to. The diff holds other sessions' work: leave it as it is, with no reset, stash, discard or reformat.
2. **Read a file from disk before editing it.** Before finishing, re-read every file you changed and confirm your change is still there; when another agent overwrote it, reapply it and say so.
3. **Share the machine:** one test command at a time and one dev server (AGENTS.md, "Commands").
4. **Commits, pushes, migrations on the development database and bulk imports** happen only when the owner asked for them in this session.

## Validate a Handoff You Received

Check its claims against the repository, not against the document.

1. **Counts:** recount from the files or the database (CSV rows, findings by category, registered files and their checksums).
2. **State:** `php artisan migrate:status`, version constants, manifest checksums.
3. **Removals:** search the code for what the handoff says is gone.
4. **Report three lists:** confirmed, not rechecked (with the reason), and wrong. Correct the document and keep the other agent's structure.

## Write a Handoff

Put it where the owner asks, outside `docs/` (which holds only the current-state documentation). Keep each section short:

1. **Current State:** branch, what is true now, what is applied to the database, what is uncommitted.
2. **Owner Instructions That Carry Forward:** decisions and prohibitions, in the owner's words.
3. **What Changed:** by area, naming files, with inherited work kept apart from this session's.
4. **Verification:** a table of check, result, and whether it ran fresh, was carried forward or was not run. "Passed" means it ran after the last change to its inputs.
5. **Not Done:** every open item, including checks the owner excluded.
6. **Start Here Next:** the next three steps and their exact commands.

Then update `design.md` or the matching path rule for any owner correction. Run `git diff --check` on the documents.

## Done When

Writing: all six sections are filled, every "passed" ran after the last change to its inputs, and the owner knows where the handoff is. Validating: every claim sits in one of the three lists.
