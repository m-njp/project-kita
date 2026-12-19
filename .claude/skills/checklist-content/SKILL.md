---
name: checklist-content
description: Add or update one start-a-business guide item from an official source and verification date a team member supplies.
argument-hint: "[what the item is, e.g. barangay business clearance for a storefront]"
disable-model-invocation: true
---

# Checklist Content

Item to add or change: $ARGUMENTS

The guide tells a real person what to bring to a government office. A wrong requirement costs them a wasted trip, and an invented one damages the project in front of the judges. Every item rests on an official source a team member checked.

## Read First

1. `.claude/rules/content.md`.
2. `docs/06-database.md`, "Content outside the database": the fields every item has.
3. The files in `resources/content/checklists/`, for their format and the ids already taken.

## Steps

1. **Be on a `data/` work branch** (AGENTS.md, "Start Every Session", step 2).
2. **Collect from the person** before writing anything:
   - the official source link (a government page or document)
   - the date they checked it
   - their name, for `verified_by`
   For a document without a link, ask how it should be cited. The link always comes from the person.
3. **Read the source** if it can be fetched, and write only what it says: the requirement, the office (`where`), any condition. Fees, processing times, offices and documents come from this source alone, never from memory or another town.
4. **Fill all eight fields:** `id` (stable slug, never reused), `title` (sentence case, one name), `where`, `applies_when` (in terms of the four questions: ownership, activity, premises, employees), `order`, `source_url`, `verified_on` (`YYYY-MM-DD`, the date the person gave), `verified_by`.
5. **Place it** so its `order` reads sensibly beside the other items.
6. **List stale items:** every item whose `verified_on` is more than 60 days old, so the person can recheck them.
7. **Run the checklist content test,** which rejects items without `source_url` and `verified_on`. Until the start-a-business guide feature creates `resources/content/checklists/` and that test, say that it is missing.

## Done When

The item has all eight fields, its text matches the source, the source, date and name came from the person, stale items are listed, and the content test passed or is reported missing. Then suggest `/commit`.
