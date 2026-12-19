# Data Sources

Every file in `data/`, where it came from, how it loads, and how to update it. Licenses are summarized in [Third-Party Services](../08-third-party.md#data-sources).

| Folder | Holds | Loaded by |
| :- | :- | :- |
| `data/boundaries/` | LGU and Tuguegarao City barangay boundaries (GeoJSON) | `MunicipalitySeeder`, `BarangaySeeder` |
| `data/barangays/` | Tuguegarao City barangay population (CSV); per-LGU barangay map datasets (JSON) | `php artisan barangays:import`; the browser, on demand |
| `data/towns/town-facts.csv` | Population and barangay count per LGU (the file also holds income class and poverty incidence rows, which are loaded but not shown or used) | `php artisan towns:import` |
| `data/towns/executive-summaries/` | COA Executive Summary PDFs, 2014 to 2025 | The COA parser; served by About the Data |
| `data/towns/financial-statements/` | COA statement workbooks, downloads only | Served by About the Data |
| `data/towns/finances/` | Parsed finance figures, findings, sign-offs and manual figures | `php artisan finances:import` |
| `data/economic-performance/demo.php` | Sample wishes for the Economy page | `EconomicPerformanceQuery`, `WishSeeder` |

`composer data:towns` runs `towns:import` and `barangays:import`; `composer data:finances` runs `finances:import`. `composer db:reset` runs all of them.

## Boundaries

Two GeoJSON feature collections in longitude and latitude (SRID 4326), coordinates rounded to 6 decimals.

| File | Features | Properties |
| :- | :- | :- |
| `cagayan-municipalities.geojson` | 28 municipalities and Tuguegarao City | `psgc_code` (10 digits), `name`, `kind` (`city` or `municipality`), `province_psgc_code` |
| `tuguegarao-barangays.geojson` | Tuguegarao City's 49 barangays | `psgc_code`, `name`, `municipality_psgc_code` (`0201529000`) |

Geometry is `Polygon` or `MultiPolygon`; the schema stores `MultiPolygon`, so loaders wrap shapes with `ST_Multi`. Batanes and the other Region II provinces are outside the dataset.

**Source.** [faeldon/philippines-json-maps](https://github.com/faeldon/philippines-json-maps), 2023 edition (MIT License), built from [altcoder/philippines-psgc-shapefiles](https://github.com/altcoder/philippines-psgc-shapefiles), which follows the PSA PSGC as of December 31, 2023:

- Barangays: `2023/geojson/municities/hires/bgysubmuns-municity-201529000.0.1.json` (10 % of the original points).
- LGUs: `2023/geojson/provdists/medres/municities-provdist-201500000.0.01.json` (1 %).

**Cross-check.** Codes and names agree with [bendlikeabamboo/barangay-boundaries-repository](https://github.com/bendlikeabamboo/barangay-boundaries-repository) release `v2026.4.13.0`, which matches NAMRIA boundaries to the PSA PSGC. Its own shapes are not used: its 550 m simplification collapses small barangays.

**Changes from the source.** Properties only: 9-digit codes padded to 10, properties renamed, coordinates rounded, `Sanchez-Mira` renamed `Sanchez Mira` (PSA spelling). Three Tuguegarao barangays use local display names; their codes, population and shapes are unchanged:

| PSGC code | PSA name | Display name | Basis |
| :- | :- | :- | :- |
| 0201529018 | Carig | Carig Sur | City resolution 229-08-2020 |
| 0201529050 | Reyes | Carig Norte | City ordinance 67-08-2019 |
| 0201529031 | Pengue | Pengue-Ruyu | City resolution 229-08-2020 |

**Checks.** 49 barangays and 29 LGUs, unique 10-digit codes, valid geometry, no overlaps or gaps between neighbors; Tuguegarao's barangays total 119.57 km² (NAMRIA: 119.60).

**Limits.** Shapes are simplified (5 to 20 points per barangay) and are not survey boundaries. The LGU outline and the barangay file use different detail levels, so use one or the other, not both at once.

**Credit line:** "Boundaries: NAMRIA and PSA, through philippines-json-maps by James Faeldon (MIT License). Codes cross-checked with barangay-boundaries-repository by Manuel Balmeo."

**Fetching the source files again** (another LGU: replace `201529000` with its code without the leading zero):

```powershell
git clone --depth 1 --filter=blob:none --sparse https://github.com/faeldon/philippines-json-maps
cd philippines-json-maps
git sparse-checkout set --no-cone "/2023/geojson/municities/hires/bgysubmuns-municity-201529000.0.1.json" "/2023/geojson/provdists/medres/municities-provdist-201500000.0.01.json"
```

For more detailed shapes, simplify the full shapefile in mapshaper with `keep-shapes` (shared borders stay joined) and rerun the checks above.

## Barangay Population

`data/barangays/tuguegarao-population.csv`, one row per barangay:

| Column | Example | Notes |
| :- | :- | :- |
| `psgc_code` | `0201529001` | Must match `tuguegarao-barangays.geojson` |
| `barangay` | `Annafunan East` | For readers; the import ignores it |
| `year` | `2024` | Census year |
| `population` | `5000` | Whole number |
| `source_url` | `https://...` | Official release, `https://` only |
| `checked_on` | `2026-10-23` | When a team member checked the figure; blank until then |

**Source.** PSA, 2024 Census of Population, Region II Statistical Tables, Cagayan tab: https://psa.gov.ph/statistics/population-and-housing/node/1684077888. The 49 values add up to Tuguegarao City's total, 167,297.

**Per-LGU map datasets.** `data/barangays/maps/<psgc_code>.json` holds one LGU's barangay geometry (philippines-json-maps, `bgysubmuns-municity-<code>.0.1.json`, license in `maps/LICENSE.txt`) and 2024 population, for all 820 barangays. Population is joined by normalized barangay name within each LGU; every LGU's sum equals its census total, and the 29 totals equal 1,284,676. `shade` is precomputed as five equal-count groups (M18). The browser loads one file per selected LGU.

## Town Figures

`data/towns/town-facts.csv`, one row per LGU, measure and year:

| Column | Notes |
| :- | :- |
| `psgc_code` | Must match `cagayan-municipalities.geojson` |
| `town` | For readers; ignored |
| `measure` | `population`, `barangay_count`, `income_class`, `poverty_incidence` |
| `year`, `value` | Plain numbers, no separators or signs |
| `source_url` | Required, `https://` only |
| `checked_on` | When a team member checked it against the original; only checked rows reach a page |

| Measure | Years | Source |
| :- | :- | :- |
| `population` | 2024 | [PSA 2024 Census, Region II tables](https://psa.gov.ph/statistics/population-and-housing/node/1684077888) |
| `population` | 2020 | [PSA 2020 Census of Population and Housing](https://psa.gov.ph/content/2020-census-population-and-housing-2020-cph-population-counts-declared-official-president) |
| `poverty_incidence` (not used) | 2023 | [PSA city and municipal poverty estimates](https://psa.gov.ph/content/881-cities-and-municipalities-recorded-poverty-incidence-20-percent-or-lower-2023) |
| `income_class` (not used) | 2024 | [DOF Department Order 074-2024](https://blgf.gov.ph/wp-content/uploads/2025/01/DOF-DO-074.2024.pdf) |
| `barangay_count` | 2020 | PSA PSGC page per LGU |

The 2024 population rows are checked. Other measures stay unchecked until compared with their originals; a generic source page is never evidence that a number was inspected.

**Updating.** Add rows for a new year (keep the old ones), then run `composer data:towns`. The import validates every row first and imports nothing if a row is wrong. The CSV is the source of truth: each import replaces the table.

## COA Executive Summaries

`data/towns/executive-summaries/<year>/<Town>/<original file name>.pdf`, registered in `sources.csv`. All 348 reports for the 29 LGUs, fiscal years 2014 to 2025, from the [COA Annual Audit Reports of LGUs](https://www.coa.gov.ph/reports/annual-audit-reports/aar-local-government-units/) (Region II, Cagayan).

| `sources.csv` column | Meaning |
| :- | :- |
| `year` | Fiscal year the report covers |
| `psgc_code`, `town` | The LGU |
| `file` | Path inside the folder |
| `pages`, `bytes`, `sha256` | Size and checksum as downloaded |
| `source_url` | Exact COA download link |
| `retrieved_on` | When the file was downloaded and checked |

Every file was checked as a readable PDF and its checksum recorded. That is a file integrity check only. About the Data serves only registered files and verifies their checksums on download. Two COA listings are mislabeled (Sanchez Mira 2019, Santa Ana 2018); both PDFs begin with the Executive Summary of the right LGU and year.

**Adding a year.** Collect the PDFs with the collector ([COA Parser](coa-parser.md#collecting-source-files)), keep the observed source URLs, verify checksums, then add the files and their `sources.csv` rows. Listing a document does not publish its figures.

## COA Statement Workbooks

`data/towns/financial-statements/<year>/<Town>/`, registered in `index.csv` (520 workbooks, 2014 to 2025: financial statements, annexes, and a few AAPSI and appendices files). They are downloadable originals only; no figure is read from them. `not-published.csv` records which reports COA had not published when the listing was first checked, as provenance.

## Government Finances

`data/towns/finances/` is the source of the finance ledger. The parser writes some files; people write the others through the workspace and `finances:export`.

| File | Holds | Written by |
| :- | :- | :- |
| `lines.csv` | Line catalog: code, parent, label, group, unit, displayed, source, and the printed-label patterns (`aliases`) the parser matches | People, with a metric definition change |
| `documents.csv` | One row per LGU, fiscal year and kind: `available` with file, URL and SHA-256, or `not_published` | Parser |
| `extracted/<year>.csv` | Every figure read from that year's reports, including the prior-year column | Parser |
| `issues/<year>.csv` | Every finding, with severity, family, and printed, expected and difference amounts where they apply | Parser |
| `reviews.csv` | Sign-offs of parsed figures: report, line, year, basis, value, decision, date, note, `verification` (`person`, `corroborated`, `automatic`) | `php artisan finances:export` |
| `manual-figures.csv` | Figures entered by hand, with status and verification | `php artisan finances:export` |
| `answer-key.csv` | Printed cells a named person read off the page, for measuring parser accuracy. Never filled from parser output | People, starting from `composer data:finances:sample` |
| `history/` | Frozen figures, findings and sign-offs from the retired workbook reading, with checksums in `manifest.json`. Never read by the importer | Archive |
| `review-history/` | Frozen records of earlier review holds | Archive |

### extracted/&lt;year&gt;.csv

| Column | Meaning |
| :- | :- |
| `reported_in_year` | The report the figure was read from |
| `document_kind` | `executive_summary` |
| `fiscal_year` | The year the figure describes; a 2020 report also gives 2019 |
| `line_code` | A code from `lines.csv` |
| `basis` | `actual` or `budget_final` |
| `value` | Pesos with cents; negative for a deficit |
| `definition_variant` | Set when the printed label states another definition, such as `includes_subsidy_from_other_funds` or `unspecified_period` |
| `source_label`, `location` | The label as printed and the page |
| `document_sha256`, `extractor_version` | Which file and which parser version produced the row |

### How the ledger loads

1. `finances:import` loads `documents.csv` and `extracted/` as Pending figures, then replays `reviews.csv` and `manual-figures.csv`. It never deletes manual or uploaded figures.
2. A sign-off applies only to the value it names. When a new parser run changes that value, the figure returns to Pending and the import prints a warning.
3. `finances:corroborate` signs off figures that a report and the next report's prior-year column print identically to the centavo, with no blocking finding in either (`--dry-run` counts first).
4. After signing off or entering figures in the workspace, run `php artisan finances:export` and commit `reviews.csv` and `manual-figures.csv`; otherwise the next `composer db:reset` loses them.

The parser rewrites `documents.csv`, `extracted/` and `issues/` on every run and prints what it added, removed or changed. Check every changed value on its PDF page before importing. Never edit these files by hand: corrections go through the workspace, or through `lines.csv` aliases and a new run.

### Verified reference values

Four 2024 Income and Expenses pairs were checked against the COA statement workbooks and match the Executive Summaries to the cent. The parser tests use them.

| LGU | Income | Expenses | Workbook cells |
| :- | -: | -: | :- |
| Abulug | 196,960,688.39 | 179,307,711.01 | `07-Abulug2024_Part1-FS.xlsx`, `Performance` E15; E22 - E27 |
| Alcala | 224,744,176.27 | 201,010,574.32 | `07-Alcala2024_Part1-FS.xlsx`, `Perf` F16; F23 - F26 |
| Allacapan | 232,465,478.52 | 229,812,731.98 | `07-Allacapan2024_Part1-FS.xlsx`, `Financial Performance` D15; D22 - D26 |
| Tuguegarao City | 1,465,722,146.22 | 1,184,642,113.21 | `07-TuguegaraoCity2024_Part1-FS.xlsx`, `6 - Financial Performance 2024` D14; D21 - D25 |

All four reports carry qualified audit opinions. Verification means faithful transcription, not that the accounts are free of misstatement.

## Sample Wishes

`data/economic-performance/demo.php` holds the Tuguegarao City sample wishes shown on Economy and Home, labeled "Sample Data".

- `types` use Business Type codes from `BusinessTypeSeeder`; `WishSeeder` stores the same counts as wish rows, so the pages agree.
- `specific` lists named businesses that exist only in this file.
- Counts are fixed, so every machine shows the same numbers. No resident text, reason or hash is read.

To replace the sample with live wishes, aggregate the `wishes` table by approved label, count each wish once, and keep company names, reasons and submitter hashes private.
