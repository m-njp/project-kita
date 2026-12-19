---
paths:
  - "resources/js/**/*finance*"
  - "resources/js/**/*executive*"
  - "resources/js/components/analytics/**"
  - "resources/js/components/map/**"
  - "resources/js/pages/capitol/{analytics,finances,report-differences}/**"
  - "resources/js/pages/public/{home,economic-performance}/**"
  - "app/**/*{Finance,Analytics,ExecutiveSumm}*.php"
  - "data/towns/finances/**"
  - "tools/coa/**"
---

# Government Finances

COA's Executive Summary describes the local government, never private business. Read `docs/reference/metrics.md` (M19 to M31) for every finance number and `docs/reference/design.md` for the screens named below.

## What the Figures Mean

- **Government revenue is context, labeled as such.** Show verified city and municipal Income and Expenses under Government Finances, or as "Government Income". They sit beside economic activity, household conditions, business records and community interests, and never stand in for private sales, GDP, prosperity or investment potential. National transfers shape them too. GDP and survey figures keep their own geography and period, so a province figure never becomes a town or barangay figure. The product stays a business information tool, not an audit tool (`docs/01-system-overview.md`, "What the Figures Mean").
- **Only checked figures are shown,** labeled with COA's words, Income and Expenses. Every series carries its definition, source verification and restatements.
- **Net Income is Income minus Expenses.** A loss reads in accounting parentheses with no arrow or color. Arrows from `TrendMark` and `lib/trend.ts` mark changes only.
- **The Executive Summary is the only source of figures**: Financial Condition, Results of Operation, and Appropriations, Allotments and Obligations, for all 29 governments. A missing figure reads N/A with its reason in the tooltip. Original workbooks stay downloadable on About the Data. Retired workbook figures stay frozen in `data/towns/finances/history/`. Improve the Executive Summary parser when a figure is wrong; a workbook reader, workbook intake or Revenue Sources return only by owner decision.
- **One ledger, signed off by a second person**. Parsed and hand-entered figures share it, published COA figures need sign-off by someone other than the person who entered them, and later observations stay Pending (`docs/reference/data-sources.md#government-finances`). Full-year 2026 actuals wait for a released report. Audit opinions, audit findings and infrastructure project lists stay out.

## Screens

- **Economic maps** (public Home and Capitol) share Income, Expenses and Net Income for one absolute fiscal year from shared finance statistics, with Year in local history. They shade by Income (legend "Government Income") and have no Measure selector. Latest alone keeps population context; an explicit fiscal year omits it. The public census explorer stays population only. Other measures or sources come only on request.
- **Government Finances on Economy and Analytics** opens on the Executive Summary view: COA's lines as rows, fiscal years as columns, then a Results of Operation chart and a Financial Condition chart (design.md, "Report Table", "Finance Charts").
  - Header controls sit in one row: 3Y and 5Y chips (default 5Y, All only in Charts), a Year select that opens the Yearly Summary, an icon Table or Charts toggle and an icon Help (design.md, "Government Finances").
  - The table has column lines, alternating rows, Title Case section rows and an arrow in each year cell against the year before. It fits without scrolling and has no Change column or year-range caption.
  - Each view has one collapsed COA Sources disclosure grouped by report year, linking the stored PDF at the cited page. Province totals keep a compact plain attribution. The Government Finances Guide opens in the blur overlay from the header, a row label or an N/A cell (design.md, "Report Table").
  - The Yearly Summary reads the year before, then the selected year with its arrow. Abbreviated amounts show the exact amount, change and percent on hover through `ExactAmount`.
  - Results of Operation is one area chart with a Net Income line; Financial Condition uses stacked areas; tooltips are not synchronized.
  - Capitol Analytics alone adds a compact figure strip. Budget and Actual Amounts stays withdrawn.
- **Finance review** is one aligned table with the fiscal filter on the right, compact linked sources, selection on demand and quiet pagination (design.md, "Review Pages").
- **Report Differences** is one table per report year, with a worded Review column and the year in `WorkspaceFilters` (design.md, "Report Differences"). The owner rejected a municipality by year grid and colored dots without words.
- **Each finance table keeps its current shape:** source-card strips, repeated year subtitles, "0 selected", permanent bulk controls, a Source Details drawer, a Compare control, source text in tooltips, repeated citations, and an inner width cap that leaves an empty side strip all stay out.

## COA Parser (`tools/coa/`)

Read `docs/reference/coa-parser.md` and `docs/reference/coa-parser.md#glossary` first.

- **Names are camelCase** for variables, parameters, fields and functions. Constants are UPPER_CASE, classes PascalCase, and snake_case appears only in CSV and JSON keys, written at the boundary (`findingRow()`, `figureJson()`).
- **`tools/coa/cli.py` is the only entry point.** Module names are one lowercase word naming the job. A function returns a dataclass across a boundary. A finding comes from `finding(kind, ...)`, so its severity and family come from the catalogue in `tools/coa/parsing/models.py`.
- Run `composer data:finances:lint` after editing and `composer data:finances:test` for parser changes.
