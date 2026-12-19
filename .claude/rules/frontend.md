---
paths:
  - "resources/js/**/*.{ts,tsx}"
  - "resources/css/**/*.css"
---

# Front End Rules

Full guides: `docs/reference/frontend.md` (structure and data) and `docs/reference/design.md` (look and words). Start UI work with `/ui-builder` and finish with `/design-check`.

Before editing an existing screen, read design.md, "Working on Existing Screens": it records the owner's corrections. Keep the requested structure and add information inside the existing layout. A removed statistic, helper paragraph, legend, modal, map call to action or duplicated control stays removed, under any label.

## Structure

- **Pages** live in `resources/js/pages/`, in folders that follow the route name (`capitol/barangays/show/index` is `pages/capitol/barangays/show/index.tsx`). Each entry declares props matching its PHP Data object, with page-private sections and hooks beside it.
- **Reuse first:** `components/ui/` (shadcn), then `components/`, `hooks/`, `lib/`. Shared Capitol pieces go in `components/capitol`, maps in `components/map`, semantic icons in `lib/icons.ts`, hooks and formatters outside pages.
- **Split at real sections or workflows.** Short private markup stays inline; pass-through wrappers and barrels are skipped.
- **The browser formats, the server computes.** Metric math lives in SQL; `lib/` holds the formatters.
- **Links and forms use Wayfinder** (`@/routes`, `@/actions`) and `<Link>` for navigation, so every URL is generated.
- **Heavy libraries load lazily** (`React.lazy` for the map and charts) behind a skeleton.
- **Map:** import from `react-map-gl/maplibre`. Basemap is OpenFreeMap `positron` with the offline fallback in frontend.md, "The map". Map colors come from tokens through `mapColor()`.
- **Charts:** shadcn's `ChartContainer` (Recharts) with `--chart-*` tokens, and a table version of every chart.
- **Planned PDF export:** `@react-pdf/renderer`, templates in `resources/js/pdf/`, built from the page's props and loaded with `import()` on click. Tailwind and shadcn stop at the PDF boundary. Show the "Simulated data" label.
- **The server decides access.** Public pages receive public fields only; hiding something in React protects nothing.
- **A mutable module cache is read into state.** The React Compiler memoizes a bare read during render, and the screen then never updates (the About the Data bug).
- File names kebab-case, components PascalCase, hooks `use-*`.

## Data and the URL

- **Page data arrives as props.** Redux, Zustand, React Query and Axios stay out.
- **Filters and tabs live in the URL, changed through local Inertia history** (frontend.md, "Local Selection Contract"). Sorting, views, loaded-data filters, map selections, geographic breadcrumbs and Back/Forward make zero application requests. Fetch only missing or stale authorized datasets, deduplicated and cached by data identity, never by presentation state.
- **Maps stay mounted.** Each town dataset is cached; revisiting a town reuses cached census data and geometry; a style change keeps the data and the selection.
- **Pagination and breadcrumbs** follow the shared contracts in frontend.md across the workspace.
- **After a write,** the server redirects and the page shows its toast.

## Look

- **Tokens for every value:** color, space, radius and motion (`bg-primary`, `fill-map-3`, `gap-section`, `ease-out-soft`). Flat fills only: hex values, palette classes like `bg-blue-500`, gradients, glows and decorative patterns are off the table.
- **Type:** `type-*` roles; Geist for words, `font-mono tabular-nums` (Geist Mono) for numbers, `type-label` for small uppercase labels. Two fonts in total.
- **Corners:** 2px through the `rounded-*` scale. `rounded-full` is for dots, avatars and round icon buttons.
- **Dark mode** uses muted blue slate surfaces that complement the map's river ink blue, lighter than the original near-black, with readable text and control borders.
- **Halftone dots** (`lib/halftone.ts`) for map values: every dot the same size, color depth carries the value. A key appears only where the approved screen has one; Home has none.
- **Business Categories** render through `CategoryChip` with the `--category-1` to `--category-10` palette (`lib/category-colors.ts`), always beside the category name. It is the one approved non-data hue; colors come only from that palette.
- **Color plus words.** A status reads in words, and a place can be picked without the map.
- **Phone first,** then desktop, in light and dark mode.

## Words

- **Title Case** for page titles, headings, card titles, buttons, tabs, badges, nav items, field labels, legend titles and table headers. **Sentence case** for descriptions, body, toasts, errors and empty states. Proper nouns and acronyms right (Tuguegarao City, Peñablanca, PSA, PSGC).
- **Titles and headings are one name.** No commas, dashes, middots or pipes inside them, and no em dashes, en dashes or middots anywhere in the interface.
- **Concise copy.** Explanatory text appears only for an action, requirement or consequence the control cannot show itself. Definitions stay in docs, and secondary provenance or dates go in an accessible contextual tooltip.
- **Formal, accurate wording** for data and privacy, with the exact phrases from `docs/reference/privacy.md`, "Words on screen".
- **Links are underlined,** without decorative arrows.
- **The year and source appear once per group of figures,** with numbers right-aligned.

## Tables and Figures

- **Every table, tab row, filter row and form sits in `components/ui/surface.tsx`** (design.md, "Components"), so `rounded-sm border bg-card` is never hand-rolled.
- **Figures go in table rows** with years as columns, oldest to newest (design.md, "Dense Data Rule"). Every table uses `components/ui/table.tsx`, which draws the border and column lines. Finance tables add `data-striped` for alternating rows, and section rows are marked `data-plain`. Rows that open something use `RowLink` and `RowChevron`. Density comes from `p-panel`, `px-cell-x`, `py-cell-y` and `h-row`.
- **Changes show only through `TrendMark`, `ObservationChange` and `lib/trend.ts`** (green up arrow, red down arrow, tokens only). An amount and its change share one tooltip through `Figure withChange`. Any rounded or abbreviated peso figure goes through `ExactAmount`, so hover, focus and tap reveal the exact amount.
- **Every cell is filled:** `0` for a real zero, N/A for a missing figure. "Not available" and "hidden" never print as `0`.
- **Every data view handles loading, empty, not available, hidden and error.**
- **Stacked chart parts** use the one-hue `--map-*` ramp. Charts follow design.md, "Charts", with no synchronized tooltips.
- **Repeated citations or rows condense into one line** (design.md, "Economic Maps").
- **Row edit is a pen icon button and toolbar search is a magnifier.** A verified figure in an entry grid is locked behind its pen.

## Shared Pieces and Screens

- **Filter tab rows** use `components/capitol/tab-row.tsx`. **Full-page blur views** use `components/ui/focus-dialog.tsx` (design.md, "Focus Overlay").
- **Guides** use `components/guide-dialog.tsx`: tabs at the left, one section at a time, and an outlined entry when a link opened it (design.md, "Guides").
- **Entry placeholders** say what to enter and never look like a stored value. Contextual `FieldHelp` replaces permanent explanations.
- **Workspace controls** look actionable (Review and Cancel use outlines). Enter Report sits in the right panel, source selection is called Source Report, entry has no Note, and a Reason for Correction appears only when a verified amount changes (design.md, "Capitol Dashboard"). Simplifying presentation keeps session renewal and expiry, profile limits, permission-based destinations and independent review restrictions intact.
- **Home** has working wish and Economy actions. One icon-only style control sits beside the main town selector; About the Data does without it. The main map panel keeps population, revenue, expenditure and their sources. Form and map share one canvas, dropdown heights are bounded globally, and there is no blank hero padding or vertical overlap.
- **The wish form updates locally.** Only the optional tally is fetched in the background. Business Type shows by default, and Specific Business appears through its control or when editing an existing company wish. Drafts survive selection changes.
- **Achievements** keep the original compact hexagonal medals with factual eligibility and labels. Refinements stay within outline, number spacing and alignment.
- **These stay removed:** dangling dashboard statistics, metric or privacy disclaimers, automatic snapshot captions, chart-size explanations, fallback instructions for removed views, placeholder cards, the protection section, suggestion-count badges, counts beside filter options unless the owner asks, key lines under filters, numbered form instructions, repeated company examples or privacy assurances, unrequested legends or zoom hints, More Details modals, Suggest a Business Here on maps, double-click requirements, duplicate style controls, the extra barangay dropdown, and a top nav bar on public pages. The "Simulated data" label comes from the shared layout.

## Before Reporting Done

- Check every state of a data panel: province or aggregate, a single town, an empty year and barangay level. Verify the aggregate in the running app, because it carries the most rows.
- Run `npm run check`, `npm run types:check` and `npm run build`. Confirm Vite serves the changed file before telling the owner to look (`/ui-builder`, "Verify").
