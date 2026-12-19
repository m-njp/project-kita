# System Features

The implemented modules, grouped by audience. Route names are in parentheses; `php artisan route:list --except-vendor` prints the full list.

## Public Side

No login. Every page works on phones first.

| Module | Route | What it does |
| :- | :- | :- |
| Home | `home` | Province map of the 29 LGUs, shaded by government Income for the chosen fiscal year, with Income, Expenses and Net Income per LGU and their COA sources. A barangay explorer shows 2024 census population for any LGU's barangays. A word cloud shows the most wished businesses |
| Economy | `public.economic-performance` | Government finances per LGU in COA's own terms: an Executive Summary table (Financial Condition, Results of Operation, Budget Execution) across fiscal years, a Yearly Summary, charts, and a Government Finances Guide. Every figure links to its COA report page |
| Businesses | `public.businesses.index`, `public.businesses.show` | Directory of approved business records by LGU, barangay and Business Category, with a map of storefronts and a profile page per business (public fields only) |
| Suggestions | `public.wishes.index` | Wish form: a resident picks a town and a Business Type, a specific business, or both, with an optional reason. The browser that sent a wish can edit it |
| About the Data | `public.sources` | Library of every registered COA Executive Summary and workbook by LGU and year, single downloads, and one ZIP of the whole archive |
| Finance sources | `public.finance-sources.show` | Opens the stored copy of the COA report behind one verified figure at its page |
| Ask Kita | `public.answers.store` and related | Question box on every public page. Answers questions in English, Filipino or Taglish about Kita's pages and verified government finances, typed or spoken, with sources and an optional spoken reply |
| Public API | `public.api.businesses.index`, `public.api.businesses.show` | Read-only JSON at `/api/v1/businesses`: approved records, public fields only, no key |

## Capitol Workspace

Login required. The sidebar shows only the pages the signed-in role may open ([User Roles](04-user-roles.md)).

| Module | Route | What it does |
| :- | :- | :- |
| Dashboard | `capitol.dashboard` | Province and barangay map, the selected area's finance figures and history, Government Income by Municipality ranking, and the review queue |
| Analytics | `capitol.analytics` | The same finance tables and charts as Economy, plus business activity by Business Category and industry while business records exist |
| Data Entry | `capitol.data-entry` | Hub for every dataset that people enter or review, with a workflow guide and the items waiting for review |
| Government Finances | `capitol.finances.*` | Report list by year and status; upload a COA Executive Summary PDF, which the parser reads on the queue with live progress; enter a figure by hand; sign off or reject figures; view the printed row behind a figure |
| Report Differences | `capitol.report-differences.*` | Per report year, every finding the parser raised (Within the Report, Between Reports, Extraction Limits), with a guide and a printable report |
| Population | `capitol.population.*` | Enter census counts per LGU and barangay from an official PSA source; a second person verifies or returns them |
| Businesses | `capitol.businesses.*` | Business registry: directory with review states, full record (owner, registration, permits, documents), add and edit forms with a map pin, and review (approve or return with a reason) |
| Business Categories | `capitol.categories.*` | Manage Business Categories (name, color) and Business Types (category, PSIC industry) |
| Community Wishes | `capitol.wishes.index` | Wish counts by town and Business Type, with reasons, and a word cloud |
| Answer Feedback | `capitol.answer-feedback.index` | Helpful and Not Helpful votes left on Ask Kita answers |
| Activity Logs | `capitol.logs.index` | Append-only log of security and account events |
| Profile | `capitol.profile.show` | The signed-in user's display name and birthday |

## Back-Office Processes

| Process | Entry point | What it does |
| :- | :- | :- |
| COA parser | `tools/coa/cli.py` | Reads Executive Summary PDFs into figures and findings, for one upload or every committed report. See [COA Parser](reference/coa-parser.md) |
| Finance import and export | `php artisan finances:import`, `finances:export` | Loads parsed figures and replays sign-offs from `data/towns/finances/`; writes sign-offs and manual figures back |
| Corroboration | `php artisan finances:corroborate` | Signs off figures that two COA reports print identically, with no blocking finding |
| Town and barangay import | `php artisan towns:import`, `barangays:import` | Loads population and town figures from CSV |
| Metrics refresh | `php artisan metrics:refresh` | Rebuilds every `stats_` summary table from SQL |
| Ask Kita index | `php artisan ask:index` | Sends knowledge entries to Upstash Vector |
| Role assignment | `php artisan workspace:role <email> <role>` | Gives an existing account a workspace role |
| Health check | `composer doctor` | Checks PHP, extensions, Docker and the database and prints a fix for each failure |

## Cross-Cutting Behavior

- **Privacy guard.** Sales figures pass through one service that hides small or dominated groups and gives the public bands only.
- **Record view log.** Opening a full business record, its edit form or one of its documents writes a log row.
- **Simulated data label.** Shown on every screen and export with simulated business records.
- **Light and dark appearance**, keyboard access, and loading, empty, not available, hidden and error states on every data view.
- **Rate limits** on every endpoint a stranger can call repeatedly ([Backend Standards](reference/backend.md#rate-limiting)).
