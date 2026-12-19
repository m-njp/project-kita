---
name: ui-builder
description: Build or restyle a screen, section or component from the design system in docs/reference/design.md, reusing the shared pieces, then hand off to /design-check.
argument-hint: "<screen or component, e.g. barangay profile page>"
---

# UI Builder

Own the hierarchy, density, responsive layout and interaction details of the requested screen, inside the approved scope.

## 1. Decide Before Building

1. **Write one sentence:** what question the visitor needs answered on this screen, and what they do next. When you cannot, ask.
2. **Read** `docs/reference/design.md` (the screen's own section and "Working on Existing Screens"), `.claude/rules/frontend.md` and the matching path rule, the active plan and the owner's latest correction. A later owner correction replaces an earlier rule; update `design.md` in the same change.
3. **Open the current screen and its consumers,** then choose the smallest change that answers the sentence in step 1.

## 2. Reuse Before Writing

Compose from these pieces, extending one with a small prop when it nearly fits rather than copying its markup.

| Need | Use |
| :- | :- |
| Page title and header actions | `components/capitol/page-header.tsx` |
| Any card, table frame, form frame | `components/ui/surface.tsx` |
| Table | `components/ui/table.tsx`; rows that open something use `components/row-link.tsx` (`RowLink`, `RowChevron`; `onClick` for rows that open in place) |
| Filters beside results | `components/capitol/workspace-filters.tsx` (`WorkspaceFilterLayout`, `WorkspaceFilters`) |
| Tab row above content | `components/capitol/tab-row.tsx` |
| Help or reference guide | `components/guide-dialog.tsx` (`GuideDialog`, `GuideSection`, `GUIDE_TARGET`) |
| Full-page focus view | `components/ui/focus-dialog.tsx` |
| Review status in words | `FigureStatus` in `components/registry-badges.tsx` |
| Number entry cell | `components/capitol/entry-cell.tsx` |
| Contextual help on a field | `components/capitol/field-help.tsx` |
| Scroll area inside an overlay | `scrollbar-quiet` utility |

## 3. Shape the Screen

These are the corrections the owner has made more than once:

- **One idea per view.** Show one slice (a year, a town) and put the other dimension in the filter panel, rather than a grid of many rows by many columns.
- **Every cell is filled:** a real zero prints `0`, a missing figure prints N/A.
- **A status is words,** with color as a second signal; when a dot would need a key, use the worded badge.
- **The layout explains itself.** A screen that needs a helper line, key, legend or subtitle under its controls needs a different layout instead.
- **Filter options carry their labels only;** counts beside them appear when the owner asks.
- **Placeholders say what to enter** ("Enter amount", "https://www.coa.gov.ph/") and never look like a stored value.
- **The change stays small.** Props, imports and branches it makes unused go in the same change.

## 4. Verify

1. Run `npm run check:fix`, `npm run types:check` and `npm run build`.
2. Confirm the dev server serves the change before saying the owner can see it: compare `http://localhost:5173/resources/js/<file>` with the file on disk. Vite on Windows can miss a change; save the file again when they differ.
3. Unless the owner said otherwise, look at the screen in the browser: desktop and phone, the link or row that opens something, and the console.
4. Re-read each changed file on disk at the end, since other agents share this checkout.
5. Run `/design-check`, then record its result and what was not checked in the active plan.

## Done When

The screen answers the step 1 sentence, reuses the shared pieces, passes the three frontend checks and `/design-check`, was seen in the browser (or the reason it was not is recorded), and the plan names what was not checked.
