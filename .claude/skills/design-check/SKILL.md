---
name: design-check
description: Design review before committing a UI change (pages, components, layouts, CSS or interface text), against docs/reference/design.md, with findings by file and line.
argument-hint: "[optional file list]"
---

# Design Check

Review the changed screens in their real page and shared component context, and find the smallest correction that makes each interaction clearer or meets a written rule.

## Read First

`docs/reference/design.md` ("Working on Existing Screens" and each changed screen's section), `.claude/rules/frontend.md`, the matching path rule (`capitol.md`, `finance.md`) when it applies, the active plan and the owner's latest correction.

## Walk Every Changed Screen

1. **Copy:** Title Case and sentence case, one-name titles, no em dashes, en dashes or middots, no text that repeats a heading, label, placeholder or button, and privacy wording from `privacy.md`.
2. **Look:** token colors and sizes, type roles, 2px radius, density tokens, halftone for map values, motion from the motion tokens, and the approved layout kept.
3. **States:** every changed control through default, active, disabled, loading, empty and error; every data view through loading, empty, not available, hidden and error, with a filled cell for each (`0` or N/A).
4. **Access:** accessible name, keyboard path, focus return, tap area, overflow, contrast, and portal content checked on its own.
5. **Requests:** page actions trace through Wayfinder and Inertia. Loaded-data interactions, repeated selection and Back/Forward make zero application requests; missing datasets use scoped requests and existing caches. When navigation or wiring changed, check direct access and the audience's data boundary.
6. **Reuse:** the shared pieces listed in `/ui-builder`, with no copied markup, and no unused imports, props or branches (`npm run check` reports none).
7. **Seen in the app:** desktop and phone, light and dark, when the verification phase allows it; the dev server serves the changed files.
8. **Docs:** `design.md` updated where an owner correction replaced a rule.

## Report

Blocking findings first, each with file, line, the affected user and the smallest fix; then optional refinements; then the checks still open. Fix blocking findings when they fall inside the change already authorized; a review asked for on its own stays read-only.

## Done When

Every changed screen has a verdict on all eight items, every finding has a file and line, and the checks not run are named.
