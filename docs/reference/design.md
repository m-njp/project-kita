# Design System

How screens look, read and behave. Read this before building or changing a page. Code structure is in [Frontend Standards](frontend.md).

The short version: **calm, exact and readable by any citizen.** Sans for words, mono for numbers. Nearly square corners. Dots for data. One hue for values, brass for a choice. Nothing decorative.

## Principles

1. **Start from the user's question.** Every screen answers one question, and the answer is the first thing on it.
2. **Exact over pretty.** Clear numbers, plain labels, obvious next steps. Every group of figures names its year and source once, and the source links to the document.
3. **Fast to read.** Short labels, aligned numbers, one idea per block.
4. **Honest.** Simulated data says so wherever it is shown. Hidden figures say why. A missing figure reads "Not available" or "N/A", never `0`.
5. **Government grade.** Trustworthy to a mayor and usable by a first-time phone user.
6. **Two audiences, two densities.** Workspace screens are dense and built for laptops. Public screens are simple and built for phones first.

## Working on Existing Screens

- Inspect the current page and its shared components before editing. Make the requested change within the existing layout; moving content into a panel is not a licence to redesign the panel.
- Keep related controls and content on one surface. Fit additions inside their section; long option lists scroll inside the shared Select.
- Every visible sentence must add information needed to understand the data, complete an action or recover from an error. Remove sentences that restate a heading, field, placeholder or button.
- No descriptions under page titles, no filler statistics, badges, captions or instructions, no "click here" guidance for obvious controls, no repeated privacy assurances. Privacy definitions live in [Privacy Rules](privacy.md).
- Text links are underlined, without decorative arrows.
- Formal, factual language for About the Data, source attribution, privacy explanations and the footer. No invented legal assurances, affiliations or seals.
- A deleted element is not recreated under another label.
- Before calling a change done: check desktop and 375 px phone layouts, both appearances, keyboard operation, source links and spacing; run format, lint, TypeScript and the production build; refresh an open preview after a rebuild.

## Tokens

All tokens are CSS variables in `resources/css/app.css`, exposed as Tailwind classes through its `@theme` block. Components use the classes, never raw values. To change the look, change a token, never a page.

### Color

| Token | Classes | Use |
| :- | :- | :- |
| `--background`, `--foreground` | `bg-background`, `text-foreground` | The page and its text. The background is one step darker than cards, so a surface always lifts off the page |
| `--card`, `--muted`, `--accent`, `--border` | `bg-card`, `bg-muted`, `bg-accent`, `border` | Surfaces, quiet blocks, hover, hairlines |
| `--muted-foreground` | `text-muted-foreground` | Labels, years, notes |
| `--primary` | `bg-primary`, `text-primary` | The one primary button per area |
| `--brand` | `bg-brand` | River ink surface: the Home hero, the login panel, the footer. Dark in both modes |
| `--highlight` | `fill-highlight`, `bg-highlight` | Brass. A chosen place. Markers only |
| `--map-1` to `--map-5` | `fill-map-*`, `bg-map-*` | Value scale, low to high, one hue |
| `--map-none` | `fill-map-none` | No value |
| `--water` | `fill-water` | Sea dots on the province map |
| `--status-*` | `*-status-new`, `*-status-renewed`, `*-status-not-renewed`, `*-status-closed` | Business status |
| `--trend-up`, `--trend-down` | `text-trend-up`, `text-trend-down` | Direction of a change only |
| `--chart-1` to `--chart-5` | `*-chart-*` | Series compared side by side in charts |
| `--category-1` to `--category-10` | `bg-category-*` | Business Category colors, always beside the category name |
| `--destructive-foreground` | | The "Simulated data" and "Sample Data" tags |

Hue is kept for data. A colored thing always means something, and color is never the only signal. The Business Category palette is the one approved non-data hue.

Dark mode uses muted blue slate surfaces in the same hue family as the map, never near-black. Cards, popovers and hover surfaces step progressively lighter, with visible field borders.

### Type

Two families, self-hosted from `resources/fonts/`:

- **Geist** (`font-sans`): every word people read.
- **Geist Mono** (`font-mono`): numbers, labels, codes, legends, years, sources.

| Role | Class | Font and size |
| :- | :- | :- |
| Page title | `type-title` | Sans semibold, 3xl to 4xl |
| Section heading | `type-heading` | Sans semibold, xl to 2xl |
| Subtitle | `type-subtitle` | Sans, base to lg, muted |
| Figure | `type-figure` | Mono medium, 3xl to 4xl, `tabular-nums` |
| Label | `type-label` | Mono medium, xs, uppercase, tracked |
| Item | `type-item` | Sans medium, base |
| Body | `type-body` | Sans, sm |
| Meta | `type-meta` | Sans, sm, muted |
| Pin | `type-pin` | Sans medium, xs |
| Data | `type-data` | 12 px, table notes and changes |
| Control | `type-control` | Field text |

Use the roles, never raw size and weight classes.

### Space

| Token | Classes | Use |
| :- | :- | :- |
| `--spacing-section` | `gap-section`, `pb-section` | Between page sections |
| `--spacing-gutter` | `px-gutter` | Page edge on phones; `md:px-6` from `md` |
| `--spacing-panel` | `p-panel` | Inside cards and panels |
| `--spacing-cell-x`, `--spacing-cell-y`, `--spacing-row` | `px-cell-x`, `py-cell-y`, `h-row` | Table cells and header height |
| `control`, `control-compact`, `touch` | | Control heights and touch targets |

Tighten or loosen the whole app through these tokens, never per screen.

### Shape

- `--radius` is 2 px; every `rounded-*` step resolves to 2 px (`rounded-xs` is 1 px).
- `rounded-full` only for dots, avatars and round icon buttons.
- Hairlines (`border`, `divide-y`) separate things. Shadows stay as shadcn ships them.

### Motion

| Token | Use |
| :- | :- |
| `--ease-out-soft` | The one easing |
| `--duration-quick` (150 ms) | Hover color |
| `--duration-base` (250 ms) | Dim, lift, fade |
| `--duration-slow` (600 ms) | Entrances |
| `animate-rise`, `animate-fade`, `reveal` | Entrance, map fade, sections rising into view |

Everything that moves sits behind `motion-safe:` or `motion-reduce:transition-none`. No bounce, with one exception: Ask Kita's launcher and messages move on a damped spring (`lib/spring.ts`, `hooks/use-spring.ts`), `pop` overshooting about 6 % and `settle` for exits. Reduced motion jumps to the end.

### Halftone

The map treatment is taken from print. **Dots carry data, never decoration.**

- Constants in `resources/js/lib/halftone.ts`: `DOT_STEP`, `DOT_RADIUS`, `DOT_FILL`.
- Every dot is the same size. Color depth carries the value, so small places stay as visible as big ones.
- All shapes share one grid, so dots line up across borders.
- Borders always show as a thin line in the parent's color; hover or a choice makes it full strength.
- Water dots appear only where the coast meets the sea.
- Dots are SVG circles. Never a CSS gradient or a dotted background pattern.
- A Solid style uses the same boundaries, shades, selection and tooltips. One icon control beside the main town selector switches both Home maps; the preference is remembered in the browser.
- The Talk With Kita voice orb is the one non-map use: its dots show the live voice level.

## Writing

Every word in the UI: titles, headings, labels, buttons, toasts, empty states, exports.

### Capitalization

- **Title Case** for page titles, headings, card titles, buttons, tabs, menu and nav items, badges, field labels, legend titles and table headers. Small words stay lower case unless first: a, an, and, as, at, but, by, for, in, of, on, or, the, to.
- **Sentence case** for sentences: descriptions, body text, toasts, errors, empty states, help text.
- Proper nouns and acronyms are always right: Cagayan, Tuguegarao City, Peñablanca, Capitol, PSA, PSGC, COA, DTI, BIR, SEC, CDA, LGU.
- `type-label` renders uppercase through CSS; write its text in Title Case.
- In the workspace the word is **Municipality** in every label, header and placeholder. Code names and routes keep `town`.

### Rules

- No em dashes or en dashes. No middots.
- No separators in titles. A title is one name.
- Plain words: "Did not renew", "Below peer average", never "underperforming".
- Buttons say what happens: "Share Your Wish", "Sign Off", never "OK".
- No exclamation marks, no emoji.
- Numbers: thousands separators (12,450); percent with one decimal (9.1%); pesos as "₱224.7 million" in panels and "₱225M" in legends; a negative peso amount in accounting parentheses, (₱6.54M).
- Dates read mm-dd-yyyy (12-31-2026) through `formatDate`. Data Entry times read `MM-DD-YY HH:mm` in Philippine time.
- Say the year and the source once per group of figures.
- Pass only the page name to `<Head title="..." />`; the app adds its name.

## Do and Don't

| Area | Do | Don't |
| :- | :- | :- |
| Color | Token classes; hue for data; brass only for a choice | Hex values, `bg-blue-500`, gradients, glows |
| Type | Geist for words, Geist Mono for numbers; `type-*` roles | Raw `text-2xl font-bold`, a third font |
| Shape | `rounded-*` at 2 px; hairlines between rows | `rounded-[12px]`, pill buttons, heavy shadows |
| Layout | Build on the existing layout; lead with the answer | Redesigning a page that needed a tweak, empty padding |
| Map | Same-size dots shaded by value, a select that does the same job | Unrequested legends, a map as the only way to pick a place |
| Copy | Title Case headings, sentences for text, one year and source per group | Helper paragraphs, filler statistics, "0" for missing |
| Data | Rows with years as columns | A grid of figure tiles |
| States | Skeleton, empty message, "Not available", "Hidden to protect individual businesses", error | A blank area, an endless spinner, `0` |
| Access | Keyboard for every control, visible focus, labels on icon buttons | Hover-only information, targets under 40 px |

## Layout

### App shell

**Public**

- Top bar: the Kita lockup links home, from a row that scrolls away. On desktop, Home, Economy, Businesses and Suggestions are text links on the right; the current section has a filled background; no underline and no icons. The appearance switch sits at the right. No login link and no simulated label in the navigation.
- Phones: navigation is the bottom bar (`components/app-bottom-bar.tsx`), at most four items, each with an icon and a label.
- Footer: brand ink with the stacked reverse logo, one sentence on the initiative, Explore links, a link to About the Data, government credits, and the Digital Innovation Challenge line. No link to the workspace.
- Content is centered at `max-w-6xl`.
- Ask Kita's launcher sits at the bottom right of every public page, above the phone bar.

**Workspace**

- A fixed, labeled desktop sidebar (horizontal lockup, Workspace and Management groups) and a mobile menu. Selected destinations use background and weight, without an accent bar.
- The account menu is one compact dropdown in the bottom bar beside the appearance toggle, holding Profile and Sign Out. The sidebar shows no account name or role.
- One breadcrumb strip follows the page hierarchy. Every page starts with the page header card.
- The "Simulated data" tag is rendered by the layout while simulated records are on.

### Capitol Dashboard

**Question:** what do the selected area's figures show, and how do they compare with recent years?

- A compact brand-colored welcome row with the display name, Philippine date and 24-hour clock, independent of session status.
- The map is the starting point; the controls, snapshot and finance history sit beside it. From 1280 px, a grid holds the map and its supporting stack; the map fills the row height.
- Municipality and Year share one row when the panel is at least 25 rem wide.
- Below the map: Government Income by Municipality (eight rows a page) beside Waiting for Review (ten rows a page), each with its own pagination. Rank shows the semibold rank with a small movement arrow; the comparison is in a tooltip.
- Below 1280 px, stack map, selected area, finance history, ranking and review queue in that order. Check 375, 1280 and 1440 px.
- One click selects an area locally without remounting the map; View Barangays drills down explicitly.

### Home

1. **Hero:** the river ink surface holding the province map, as large as the screen allows, with a side column: the municipality select, the map style control, the Fiscal Year select, then Income, Expenses and Net Income with their sources. The map shades by Income. Latest shows the newest common fiscal year and the 2024 census population; an explicit year shows finance only. On phones the column sits under the map. An expand control opens the map in the Focus Overlay.
2. **About the Data:** the selected LGU's barangay map shaded by census population, with one PSA source link.
3. **Wishes:** the word cloud of the most wished businesses with the "Sample Data" tag and the primary Share Your Wish button. Below it, one row with Explore Your Town's Economy and its action.

### Suggestions

One form canvas with municipality, Business Type, specific business, reason and the halftone town map. Choosing a town on the map or the list fills the other.

- Business Type is visible by default. "Not on the List? Specify a Business" reveals the specific business field; editing a wish with a company name reveals it automatically. Either field or both may be sent.
- The reason is labeled as a question about why the business is wished for; 255 characters, enforced in the field and on the server.
- Selection changes keep the draft and scroll position; only the count updates in the background.
- During a cooldown, show the status and the next date instead of a disabled form.

### Businesses

- **Public directory:** nothing loads until a town is chosen; each town's businesses load once and are cached. Filters in one bordered toolbar card: town, search, Barangay, Category, BIR Registered. Rows show the category icon and the name, with fixed right slots for the operating milestone and the BIR shield. From `lg` the list and the map share one fixed-height panel. A name search with no result offers Make a Wish with the town selected.
- **Profile:** a small underlined Businesses back link above the title, then "Barangay, Municipality". Two columns from `lg`: About (description and a ruled field grid), Contact, Achievements, More in the barangay; a sticky Location card with the map. Home-based businesses show no pin.
- **Achievements:** hexagonal medals with ribbon tails for Operating Milestone, Renewal Streak and BIR Registered; the card is omitted when nothing is earned.
- **Permit badge:** Expiring, Expired and No Permit on File; a valid permit has no badge.
- **Capitol record:** header card with name, category chip, type and barangay; cards for About, Owner and Registration (TIN masked), Permits, Documents, Registration History; side rail with Location, Business Contact and Review. Admins approve or return with a required reason.
- **Capitol directory:** tabs All, For Review, Returned, Drafts; ten rows a page; every cell on one line with an ellipsis and the full text on hover.
- **Form:** one page, field groups in two columns and a sticky Location card with Town, Barangay, Street Address and the pin map. Save Draft and Submit for Review.

## Components

- Build from `resources/js/components/ui/` (shadcn). Add missing ones with `npx shadcn@latest add <name>`, then undo any package or import changes the CLI makes. Never hand-roll a card, badge, dialog, select, sheet, table, menu or tooltip.
- Change a primitive once instead of overriding it per page.
- One primary button per screen or area; everything else is outline or ghost.
- Row edit is a pen icon button (`components/capitol/edit-button.tsx`); toolbar search is a magnifier that expands (`components/search-field.tsx`).
- Filter tabs use one tab row (`components/capitol/tab-row.tsx`): a filled pill for the active tab, mono labels for years.
- The toast stack shows flashed messages above the phone bar, up to four per tab, collapsing to a count after six seconds.
- Error pages (403, 404, 429, 500) use the halftone cat illustrations and give a safe next action. A guest opening a workspace URL sees the ordinary 404.

| Component | Use |
| :- | :- |
| `ui/surface.tsx` | The one card: border, optional title and toolbar, footer, `padded` for forms. Tables, tab rows and filter rows sit inside one |
| `ui/table.tsx` | Every table. `data-striped` for finance tables beside charts; `data-plain` for section rows |
| `ui/focus-dialog.tsx` | The Focus Overlay |
| `guide-dialog.tsx` | Every guide |
| `row-link.tsx` | A whole-row link (`RowLink` in the first cell, `RowChevron` in the last) |
| `capitol/page-header.tsx` | Every workspace page title with its actions |
| `capitol/pagination.tsx` | Quiet Previous, Page n of m, Next |
| `capitol/entry-cell.tsx` | Bulk entry cell; a verified figure is text with a pen that unlocks it and asks for a reason |
| `capitol/category-chip.tsx` | Category name with its tinted background and dot |
| `privacy/simulated-label.tsx` | The "Simulated data" tag, only while simulated records are on |
| `business-badges.tsx`, `registry-badges.tsx` | Public badges and marks; workspace record state and permit badges |
| `map/province-map.tsx`, `map/business-map.tsx` | The halftone SVG map; the MapLibre business map |
| `analytics/*`, `charts/*` | The Government Finances card, its pickers, tables, charts, sources and guide |

## Dense Data Rule

- **Rows, not tiles.** Several figures for the same years go in one table row each, with the years as columns. Never a grid of cards with one oversized figure each.
- **Every table is `components/ui/table.tsx`** inside a `Surface`.
- **Clickable rows** use `RowLink` and `RowChevron`; the whole row is the target. Underlines stay for links inside text.
- **One tooltip per figure.** A short amount and its change arrow are one control (`Figure` with `withChange`): the exact amount, then "Change from 2024:" with the exact change in accounting style, then its percent when the prior year is not zero.
- **Maximize rows.** Compact padding, `type-data` on phones, no space reserved for decoration.

## Guides

Every guide uses `components/guide-dialog.tsx`: tabs at the left (a scrolling row on phones), arrow-key movement, a quiet scrollbar, and `GuideSection` for each part. A link into a guide passes `anchor` and marks the entry with the `GUIDE_TARGET` class. The Government Finances Guide, the Report Differences Guide and the Data Entry guide use it. Never build a guide as one long page.

## Focus Overlay

`components/ui/focus-dialog.tsx` serves parsing progress, the report ZIP, the Home map, the guides and Ask Kita.

- The page stays visible under a blur: 70 % tint and 12 px in light mode, 85 % and 24 px in dark mode. Fade in slowly, out quickly; no motion with reduced motion.
- Bare centered content: no card, border or shadow. Every dialog has a title, which may be visually hidden.
- Close with a 44 px icon button or Escape; focus returns to the trigger.
- The Home map view pairs the map with the area's figures and the latest three fiscal years. Previous and next chevrons step through the province and each municipality.

## Government Finances

Shared by public Economy and Capitol Analytics.

**Question:** how did this government do year after year, in COA's own words?

### Report Table

- **Header row:** beside the Government Finances heading: Show (in Charts or one year), period chips 3Y and 5Y (All in Charts only), a Year select that opens the Yearly Summary, a Table or Charts toggle, and the Guide button. The table opens on 5Y. Every control is local history.
- **Table:** Item, then one column per fiscal year, oldest to newest. Three sections in COA's order, each a Title Case section row: Financial Condition (Assets, Liabilities, Government Equity), Results of Operation (Income, Expenses, Net Income), Budget Execution (Current Appropriations, Current Allotments, Continuing Allotments, Current Obligations, Continuing Obligations). Visible column lines and alternating row shades.
- **Amounts:** exact pesos when three years or fewer are shown; otherwise the short form (₱1.68B) through `ExactAmount`. Every year cell carries a green ↑ or red ↓ against the year before, direction only, never a rating.
- **Net Income:** Income minus Expenses. A loss reads in accounting parentheses with no arrow and no color, everywhere.
- **Missing:** N/A in muted text, never `0` or blank. Its accessible name is "Not available"; the reason shows in its tooltip, and the guide explains every reason.
- **Yearly Summary:** the year before beside the selected year, with arrows on the selected year.
- **Capitol only:** a compact figure strip above the table (Income, Expenses, Net Income, Assets for the newest year).
- **Sources:** one collapsed COA Sources disclosure under the table, grouped by report year, one link per distinct report page ("Executive Summary 2025 p. 2"), opening our stored copy at that page. A Sum of Reporting Towns shows "COA Annual Audit Reports" with no links. Never a source in a tooltip, row or footer.
- **Coverage:** a measure an LGU lacks stays in the Show list, disabled, with a short reason.
- **Simulated data:** while on, Business Activity Over Time appears with the tag. The Tuguegarao City wishes on Economy carry "Sample Data".

### Charts

| Measure | Chart |
| :- | :- |
| Results of Operation | Income and Expenses as overlapping areas, Net Income as a line over a zero line |
| Financial Condition | Liabilities and Government Equity as stacked areas, so the top edge reads as Assets |
| Budget Execution | Grouped bars per year |

Stacked parts use the one-hue `--map-*` ramp, darkest at the base, light fills and solid edges. `--chart-*` colors are only for series compared side by side. Missing years stay gaps. The Charts view is one chart above the same table.

### Review Pages

- **Government Finances index:** report-year tabs, newest first; Municipality and Status in the filter panel.
- **Report page:** one table with category separator rows and fixed shared columns (Item, Amount in PHP (₱), Source, Status). The citation itself is the link ("Executive Summary p. 1"). Fiscal Year is a selector in the right panel.
- **Reading is the default.** Review Figures reveals checkboxes; Sign Off, Reject and the count appear only when something is selected.
- **Enter a Figure** opens a right-hand Sheet: Fiscal Year, Item, Basis, Amount, Source Report, and a conditional official COA link. No entry note.
- **Status cell:** dot and word (Pending, Verified, Returned), the reviewer's name, the Returned reason inline.
- **Source Checks:** a finding that names a line is a warning icon beside that figure (red when it blocks sign-off); only whole-report findings sit above the table, one line each.
- **Recent Uploads:** a collapsed disclosure under the year selector. Each upload shows its file name, short status and time. An upload no review has touched has a Remove icon with a confirmation.
- **Parsing progress:** the Focus Overlay in Geist Mono: one status line, a thin scan bar and a fixed seven-line log (time, source location, line label, exact amount, icon). When done, one Automated Confidence percentage, with a cross-check sentence below 100 and a reminder at 100 that a person still verifies. A wrong file ends as File Not Accepted with its reason and Upload Another File.

### Economic Maps

Home and the Capitol Dashboard share one finance map: Income, Expenses and Net Income per LGU for the selected fiscal year, shaded by Income, with Year as the only finance control. Latest selects one common fiscal year for every LGU; a missing LGU reads that its figures are not available, never an earlier year. Totals across LGUs are labeled Sum of Reporting Towns with their coverage. The panel ends with one Source row. Barangays carry no financial shade.

## Report Differences

- One table for the chosen report year: a row per municipality with Within the Report, Between Reports, Extraction Limits, Total and Review (Verified or Pending in words). Report Year is a select in the filter panel. A row opens that report's findings.
- The Report Differences Guide opens from the page header; each finding name opens the guide at its entry.
- Category names, finding names and plain sentences live in `lib/finding-guide.ts`.
- Anything that may be the parser's own limit is an Extraction Limit, never attributed to COA or the municipality. Where a report contradicts itself, say so without asserting which side is wrong. Findings are not audit findings.
- The Difference column shows the printed amount less the expected one; N/A when no two amounts are compared.
- Print opens a dialog (Municipality, Within the Report, Between Reports) and a light A4 landscape printout. Extraction Limits are never printed.

## Business Categories

- One Business Types table in one `Surface`: Business Type, Category chip, Industry, Registered (active businesses in the latest year) and a pen. Ten rows a page. Sort, search, filters and pages are local history.
- Categories open in a sheet with their own pen and Add Category. Add and edit use one right-side Sheet; a name that differs from Title Case gets one suggestion the person may accept; a duplicate is flagged while typing.
- Category chips use the `--category-*` palette with the name always shown.

## Data Entry and Population

- Data Entry lists Waiting for Review first for Admins (ten items a page) and Datasets for Staff. How Data Entry Works opens the workflow diagram in the Focus Overlay.
- Population is the table on the left and the municipality's barangay map on the right; choosing a barangay on either selects it on both.

## Ask Kita

- **Launcher:** the Kita mark and "Ask Kita" at the bottom right of every public page.
- **Chat:** the Focus Overlay at full screen with one centered reading column. Questions are compact right-aligned bubbles; answers are full-width text under a small "Kita" name line. Four starter questions show only before the first question.
- **Composer:** one field with dictation and Send inside, Talk With Kita beside it, one error line, and "Do not share personal details." under it.
- **Answers:** revealed block by block after the server checks them. **Bold** marks one key figure. Amounts read in words unless exact amounts are asked for.
- **Tables:** built by the server, drawn with `ui/table.tsx`, years oldest to newest, N/A for a missing year, only when asked for or when the answer is a grid of several places or lines across years.
- **Sources:** one chip with the first title and "+N". Then Helpful and Not Helpful, with an optional "What was missing?" note.
- **Talk With Kita:** a full-screen view with the voice orb, a state label (Listening, Thinking, Speaking, Tap to Talk), the transcribed words, Kita's current sentence, and Pause and End buttons. Shown only where the browser can record.
- **Failures:** every failure is a sentence or a reply with Try Again; nothing fails silently.

## States

| State | Shows |
| :- | :- |
| Loading | A `Skeleton` the shape of the content |
| Empty | What is missing and the next step |
| Not available | "Not available" in muted text (N/A in finance tables) |
| Hidden | "Hidden to protect individual businesses", with the reason on hover |
| Error | A plain message with a way back, no technical detail |

## Forms

- Every input has a visible label; placeholders are examples.
- Build fields from shadcn's `Field`, `FieldLabel`, `FieldDescription` and `FieldError`; `orientation="horizontal"` or `"responsive"` for compact rows. A form-wide error sits in an `Alert` above the submit button.
- Required fields carry the `FieldLabel required` marker and `required` on the control.
- The submit button is disabled while submitting. Success redirects and shows a toast.

## Navigation

- **The URL is the state.** Filters, tabs, the chosen place and pages live in the URL.
- **Breadcrumbs** follow the hierarchy: Dashboard > Government Finances > Abulug > Report 2024.
- **Guests opening a workspace page** get a plain 404. Signed-in users opening the login page go to the Dashboard. Logout returns to the public home.

## Accessibility

- Contrast at WCAG AA (4.5 to 1 for text) in both modes.
- Everything works with a keyboard; focus rings stay visible. Map places are focusable buttons named by the place.
- Icon-only buttons have an `aria-label`. Links that open a new tab say so.
- Touch targets at least 44 by 44 px below the desktop breakpoint.
- Every chart and map has a non-visual route to the same answer: a select, a panel or a table.

## Before you call a screen done

- [ ] Answers its question in the first screenful
- [ ] Title Case headings and buttons, sentence case text, proper nouns right
- [ ] No dashes, middots, separators in titles, gradients or raw colors
- [ ] Sans for words, mono for numbers, `type-*` roles, 2 px corners
- [ ] Dots only for data
- [ ] Loading, empty, not available, hidden and error states
- [ ] Simulated label on screens with simulated business records
- [ ] Works at 375 px and on a laptop, in light and dark mode
- [ ] Keyboard, focus and reduced motion
