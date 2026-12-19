---
name: feature-builder
description: Build one product feature as a small, tested vertical slice, privacy first.
argument-hint: "[feature, e.g. barangay profile]"
arguments: [feature]
disable-model-invocation: true
---

# Build Feature $feature

One feature, one branch, one pull request, holding only what $feature needs.

## Read First

1. `docs/03-features.md` and `docs/09-known-limitations.md`: what exists and what $feature adds.
2. `docs/reference/privacy.md`, since the feature almost always shows business data.
3. `docs/reference/metrics.md`: every metric the feature shows.
4. `docs/06-database.md`: the tables and the visibility class of every field it touches.
5. `docs/reference/backend.md`, `frontend.md` and `design.md`.

## Steps

1. **Be on `feat/<short-name>`** (AGENTS.md, "Start Every Session", step 2).
2. **Restate the feature** as three to six acceptance checks a person can verify by clicking, from the user's point of view. When the product doc is unclear or two docs disagree, stop and ask.
3. **Check dependencies.** Every table exists in `database/migrations/` and every metric in `database/sql/metrics/`. When one is missing, stop and name the skill that runs first (`/db-change ...` or `/metric-builder M5`), so each metric gets its own review.
4. **Find what exists** in `app/Queries`, `app/Data`, `app/Services`, `resources/js/components` and `components/ui`, and list it in the proposal.
5. **Propose the slice and wait for approval:**
   - route name and URL (`capitol.*` in `routes/capitol.php` or `public.*` in `routes/public.php`)
   - controller and method, with a Form Request for input or filters
   - Query (read) or Action (write), and any Service it uses
   - Data objects with every field listed: separate public and admin objects, sales as guarded figures
   - the page path in `resources/js/pages/` and the few components it needs, reused or new
   - a rate limit when strangers can repeat the action
   - the tests, by name
   - the backend and frontend parts, so the two developers can split them (`docs/reference/contributing.md`, "How frontend and backend split a feature")
   The slice holds only what the feature needs now.
6. **Build in this order,** each step proving the one before:
   1. Server tests in `tests/Feature/Capitol/` or `tests/Feature/Public/`: the happy path, guests rejected on Capitol routes, and the privacy cases (hidden figure with its reason, admin fields absent from public responses, a sentinel sales value absent everywhere, a filter that shrinks a group below the threshold). Watch them fail.
   2. The back end until they pass: thin controller, eager loading, aggregates from `stats_` tables.
   3. The page, with typed props matching the Data objects.
   4. The states: loading, empty, not available, hidden and error, with the exact words from `privacy.md`.
   5. The "Simulated data" label, from the shared layout.
7. **Check the UI** with `/design-check`.
8. **Run** the feature's tests and the checks for what changed (`docs/reference/testing.md`, "Choose Checks From the Change"; the frontend trio when `resources/js` changed), then `composer lint`. The hooks run the full gate on push.
9. **Privacy review:** run the `privacy-reviewer` agent on `git diff origin/staging...HEAD`, and resolve every finding or explain why it does not apply.
10. **Update the docs:** add $feature to `docs/03-features.md` and remove it from `docs/09-known-limitations.md`, or note the parts that remain.
11. **Write the manual check:** the URL, the account (or none for public pages), each click and what the person should see, including where a hidden figure appears in the demo data.

## Done When

Every acceptance check passes, the privacy tests exist and pass, `/design-check` and the privacy reviewer have no open findings, the feature docs are updated, and the person has the click-by-click check. Then suggest `/commit`, which also prints the pull request description.
