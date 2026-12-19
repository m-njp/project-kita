# COA Parser

`tools/coa/` reads Commission on Audit (COA) Executive Summary PDFs into figures and findings. It reads nothing else. Python reads official files; Laravel decides what may be stored. Parsing never verifies or publishes a figure.

The current parser version is set in `tools/coa/parsing/settings.py` and recorded on every figure (`extractor_version`).

## Commands

Run from the repository root in PowerShell.

| You want to | Run |
| :- | :- |
| Run the tests | `composer data:finances:test` (all cores; add `-- -n 0` for one process) |
| Upload-parse every committed report and compare with batch extraction | `composer data:finances:test -- -m corpus` |
| Format and lint | `composer data:finances:lint` |
| Read every committed report into the CSVs | `composer data:finances:extract` (add `-- --workers 1` for one process) |
| Read one PDF as an upload | `composer data:finances:parse -- <pdf> <year> --town "Tuguegarao City" --events --pace 0` |
| Load the CSVs into the database | `composer data:finances` |
| Score figures against the answer key | `composer data:finances:accuracy` |
| Draw a sample for people to read into the answer key | `composer data:finances:sample` |
| Draw the printed row behind one figure | `python tools/coa/cli.py crop` (the workspace crop route runs it) |
| Verify a downloaded report archive | `composer data:finances:check-archive -- path/to/cagayan-coa-reports.zip` |

`cli.py` is the only entry point. On first use it creates `tools/coa/.venv` from `requirements-dev.txt` and runs itself inside it. `requirements.txt` is what the parser needs at run time and what the hosting build installs. Python names use camelCase; constants are UPPER_CASE; CSV column names stay snake_case because PHP reads them.

## Layout

| Path | Holds |
| :- | :- |
| `parsing/report.py` | `readExecutiveSummary` (the reading ladder, second-reader confirmation, identity check) and `admitUpload` |
| `parsing/reader.py` | The two PDF readers, character clean-up and the peso grammar |
| `parsing/geometry.py` | Placement of a held row's amounts under year columns learned from the same page |
| `parsing/table.py` | Finds the Financial Highlights table and matches row labels to `data/towns/finances/lines.csv` |
| `parsing/checks.py` | Checks inside one report and between reports, repairs a neighbouring report proves, `confidenceScore` |
| `parsing/models.py` | Data types, and `KINDS`: every finding kind with its family and severity |
| `parsing/settings.py` | Version, paths, thresholds |
| `commands/` | `extract.py` (batch), `upload.py` (one upload, JSON for the queue job), `sample.py`, `accuracy.py`, `crop.py` |
| `collecting/` | Source collection and the archive check |
| `tests/` | One file per module. `test_evidence.py` and `test_tuguegarao.py` are protected: never change them to make a change pass |

## Flow

```mermaid
flowchart TD
    U[Upload in Capitol] --> G{Same file on record elsewhere?}
    G -- yes --> X[File Not Accepted]
    G -- no --> A{Admission}
    A -- wrong file --> X
    A -- expected file --> R
    B[Batch: every committed report] --> R
    subgraph Read one report
        R[Read pages with both readers] --> T[Find the table, match rows to lines]
        T --> L{Core line missing?}
        L -- yes --> F[Read again with the second reader]
        L -- no --> C
        F --> C[Identity check, then the other reader confirms digits]
        C --> Q[Position: settle held rows by where their amounts print]
    end
    Q --> P[Repairs the previous report proves]
    P --> N[Neighbour checks: blank cells, positions, year order, arithmetic, hints]
    N --> S[Between reports: restatements, same amount elsewhere, large changes]
    S --> O[Figures and findings]
    O --> I[Laravel import: figures arrive Pending]
    I --> V{Corroborated by two reports?}
    V -- yes --> VF[Verified]
    V -- no --> H[A person signs off, not the uploader]
    H --> VF
```

| # | Stage | Module | Example findings |
| :- | :- | :- | :- |
| 0 | Laravel guard (upload only) | `ExtractFinanceUpload` refuses a checksum already on record for another LGU or year | `duplicate_document_elsewhere` |
| 1 | Admission (upload only) | `report.admitUpload` | `encrypted_pdf`, `wrong_document_kind`, `no_text_layer`, `not_coa_report`, `municipality_mismatch`, `document_year_mismatch` |
| 2 | Read pages | `PageCache` over `reader.readPages`; each reader reads the file once | `page_without_text` |
| 3 | Find the table and rows | `table.readHighlights` | `no_highlights_section`, `header_years_missing`, `incomplete_row`, `blank_cell`, `line_not_found` |
| 4 | Reading ladder | `report.readExecutiveSummary` | `read_with_fallback_engine`, `engine_disagreement`, `read_by_position` |
| 5 | Repairs from the previous report | `checks.repairWithPreviousReport` | `header_years_swapped`, `header_years_stale` |
| 6 | Neighbour checks | `checks.checkReport` (the one order upload and batch share) | `blank_cell_placed`, `year_order_unproven`, `balance_mismatch`, `net_income_mismatch`, `change_mismatch` |
| 7 | Between reports | `checkRestatements`, `crossGovernmentFindings`, `implausibleChangeFindings` | `restated`, `repeats_previous_year`, `duplicate_across_governments`, `implausible_change` |
| 8 | Score and write | `confidenceScore` (upload), `storableFigures` | |
| 9 | Laravel | `FinanceParserStream`, `ImportFinancesCommand`, `FinanceReportIssues`, `finances:corroborate`, person sign-off | |

## Upload and Batch

Both paths share stages 2 to 7. They differ in where neighbouring reports come from.

| | Upload (`commands/upload.py`) | Batch (`commands/extract.py`) |
| :- | :- | :- |
| Input | One PDF, its year and LGU | Every report in `data/towns/executive-summaries/sources.csv` |
| Admission | Yes | No: sources are pinned by checksum |
| Neighbour reports | Sent by Laravel on standard input | Read in the same run, in (year, LGU) order |
| Output | One JSON result after progress events | `extracted/<year>.csv`, `issues/<year>.csv`, `documents.csv`, and a printed diff |

Batch extraction reads reports in up to six processes, then runs the cross-report checks in a fixed order, so the files do not depend on the worker count. The opt-in corpus test uploads every committed report with its neighbours and must reproduce the committed figures exactly.

### One upload, start to end

1. `UploadFinanceReport` stores the file privately and queues `ExtractFinanceUpload`.
2. The job refuses a file whose SHA-256 is already on record for another LGU or year.
3. The job runs `python -u cli.py upload <pdf> <year> --events --town <name> --province Cagayan --neighbors -` and writes the neighbouring reports' figures to standard input (`FinanceUploadQuery::neighbours`).
4. `admitUpload` decides whether this is the expected file. A refused file returns no figures.
5. `readExecutiveSummary` reads the table, then the same checks as batch extraction run.
6. `FinanceParserStream` reads the JSON lines; `FinanceParsingProgress` keeps a bounded snapshot for the progress view.
7. No figures and a refusal kind (`FinanceReportIssues::REJECTED_KINDS`) end as File Not Accepted: no document, no figures. Otherwise the file becomes the year's document and its figures wait as Pending.
8. Until any figure is reviewed, the upload can be removed (`RemoveFinanceUpload`).

## Contracts

**Result.** The last line is one JSON object with exactly `parser_version`, `source_sha256`, `figures`, `issues` and `confidence`.

**Events** (`--events`). One JSON object per line. The first is `stage` with `stage: "scanning"`. `scan` describes page work, `figure` is provisional, `issue` is one finding, `replace` replaces the provisional figures after checks, `result` carries the result. A fatal error emits `failure` and exits nonzero. `--pace` spaces events for the progress view and never changes a figure.

**Neighbours** (`--neighbors PATH`, `-` for standard input):

```json
{
  "previous": {"reportYear": 2023, "figures": [{"line_code": "performance.revenue", "fiscal_year": 2023, "value": "382786319.24", "definition_variant": null, "location": "page 2"}]},
  "following": null,
  "otherGovernments": [{"town": "Aparri", "line_code": "performance.revenue", "fiscal_year": 2024, "value": "123.45"}]
}
```

Laravel sends the same LGU's previous and next reports and other LGUs' figures for the report year and the year before. Rejected figures are never sent; per line and year a Verified figure wins, then Pending, then the newest.

**Readers.** `reader.readPages(path, engine, progress=None)` keeps this signature; the protected tests replace it.

**Line catalog.** `data/towns/finances/lines.csv` is the one place a printed label is matched to a line (`aliases` are regular expressions over the normalized label).

## Admission

Uploads only. Refuses a clearly wrong file, in this order:

| Kind | When |
| :- | :- |
| `encrypted_pdf` | The PDF opens only with a password |
| `wrong_document_kind` | More than 35 pages, or COA wording without "Executive Summary" on pages 1 to 3 |
| `no_text_layer` | No page has text (a scan) |
| `not_coa_report` | No COA wording on any page |
| `municipality_mismatch`, `province_mismatch` | The opening pages name another LGU or province |
| `document_year_mismatch` | The table header and its "year ended" statement both name another year |

Identity and year refusals found by PDFium must be confirmed by pdfplumber. A right file the parser cannot read is still accepted and stays the year's source. All committed reports pass admission, and `test_admission.py` keeps it that way.

## Reading Ladder

Each amount goes down the ladder only as far as it must:

1. pdfplumber reads the table, and PDFium confirms every amount on its page.
2. When pdfplumber misses a core line or fails, PDFium reads the table and pdfplumber confirms.
3. A held row (a lone amount, a split row, unreadable year headings) may be settled by where its amounts print, when the second reader reads exactly the same digits in that cell and the arithmetic raises no new finding (`read_by_position`, never signed off automatically).
4. What one report cannot settle, a neighbouring report may prove: swapped column years, a stale budget heading, the year of a lone amount beside a blank cell. A neighbour that contradicts a position withdraws the figure.
5. Everything else stays a finding for a reviewer. A held core row gets the amount the report's own arithmetic implies as a hint, never as a figure. A cell is never guessed and never recorded as zero.

**Position rules.** Columns are learned from at least two clean rows per year on the same page, never configured. A year heading must name its column's year and sit alone over its column. Position places only amounts the text reader already tied to the row. Any failed proof leaves the row as text reading held it.

## Automated Confidence

The share of figures proven, as a whole percentage rounded down. A figure is proven when:

- **Digits:** no error or warning names its line and year.
- **Totals:** no error or warning on a total it belongs to (Assets = Liabilities + Government Equity; Income - Expenses = Net Income; the change column).
- **Year:** a neighbouring report agrees with the column order, or the printed change equals current less prior.

Unread core cells count as unproven. A document-wide error, or no figures, gives 0. The score summarizes checks; it is not a probability, and a person still verifies every figure.

## Findings

`KINDS` in `parsing/models.py` is the one list; every finding comes from `finding(kind, message, ...)`.

| Family | Meaning |
| :- | :- |
| `report` (Within the Report) | The printed report contradicts itself |
| `between_reports` (Between Reports) | Two COA reports print different amounts for the same year |
| `reading` (Extraction Limits) | A limit of the parser; never a statement about the report |

| Severity | Meaning |
| :- | :- |
| `error` | The figures disagree or may be in the wrong year. Check the page before signing off |
| `warning` | Unusual but does not change stored values |
| `info` | Expected source behavior, such as a restatement |

**Proven vs blocking.** Proven is Python's question (`confidenceScore`); blocking is Laravel's (`FinanceReportIssues`): errors block, plus the listed warnings (`line_not_found`, `read_by_position`). A person may confirm `read_by_position` after checking the page; corroboration never may. Balance, Net Income and change-column findings do not block: the amounts are recorded as printed.

To add a finding kind: add it to `KINDS`, raise it with `finding()`, decide blocking in `FinanceReportIssues` and `tests/Unit/FinanceKindsTest.php`, and explain it in `resources/js/lib/finding-guide.ts` (checked by `tests/Frontend/finding-guide.test.mjs`).

## Rules That Are Never Broken

- A cell is never guessed and never recorded as zero. A dash is "not reported".
- A finding is Within the Report only when the printed page proves it.
- A repair to text or years needs independent proof: the other reader plus the arithmetic, or a neighbouring report.
- Every value change in the extract diff is checked on its PDF page before import.
- Only the Executive Summary is read. No workbook, no OCR.

## Where to Change Things

| To | Change |
| :- | :- |
| Match a new printed label | An alias in `lines.csv`, with a `test_table.py` case using the printed label |
| Read a new layout | A test from the printed page first, then `table.py` or `report.py` |
| Add a check across reports | `checks.py`, called from `checkReport` so upload and batch both run it |
| Recover a held row by position | `geometry.py` with a `test_geometry.py` case and a `test_faults.py` case |
| Measure accuracy | Rows a person read off the page in `answer-key.csv`, then `composer data:finances:accuracy` |

## When a Report Does Not Read

1. Upload-parse it with `composer data:finances:parse -- <pdf> <year> --town <name>` and read the findings.
2. A label that names no line: add an alias to `lines.csv` with a test.
3. A new layout: write the test from the printed page, then change the parser.
4. Run `composer data:finances:extract`, check every changed value on its page, then `composer data:finances`.

## Troubleshooting

- **Upload stays Waiting:** the queue worker is not running. `composer dev` includes it.
- **Disconnected:** reconnect in the dialog. The server job keeps running.
- **Interrupted:** retry the stored file. A new attempt id stops the earlier worker from changing it.
- **File Not Accepted:** the message names the reason. Upload the right file.
- **Wrong file accepted:** remove it from Recent Uploads before any figure is reviewed.
- **Python cannot start:** check `COA_PYTHON` and the pinned environment. Tracebacks stay in Laravel's server log.
- **pytest temporary-directory permissions:** `composer data:finances:test -- --basetemp <new-writable-directory>`.

Bounds, progress limits, polling and process timeouts live in `config/cagayan.php` under `finances.uploads`.

## Verify a Public Report Archive

Download the ZIP from About the Data, then run `composer data:finances:check-archive -- path/to/cagayan-coa-reports.zip`. It compares every entry with its manifest and the checksums in `data/towns/finances/documents.csv`, and fails when a report differs, an entry is missing, or the archive holds an unexpected file. `--events` prints JSON progress.

## Collecting Source Files

The collectors check files a browser has already downloaded from the COA site; they make no network requests. Inventory every observed COA link first (`id`, `title`, `url`, `fileName`, and `size` or `sizeLabel`), keep URLs exactly as observed, and download sequentially with at least 3.5 seconds between starts.

```powershell
$coaInventory = 'storage/app/source-review/coa/<collection>-inventory.json'
$coaState = 'storage/app/source-review/coa/<collection>.jsonl'

# Watch the browser's download folder and checkpoint each finished PDF
composer data:finances:collect -- --inventory $coaInventory --state $coaState watch --downloads '<downloads folder>' --finish-file '<new marker path>'

# Or record downloads one by one
composer data:finances:collect -- --inventory $coaInventory --state $coaState completed <id> '<saved file path>'
composer data:finances:collect -- --inventory $coaInventory --state $coaState failed <id> 'Browser download timed out'
composer data:finances:collect -- --inventory $coaInventory --state $coaState flush

# Resume from files already downloaded
composer data:finances:collect -- --inventory $coaInventory --state $coaState scan --downloads '<downloads folder>'
```

- Every download is checkpointed to the journal before validation. Every 12 PDFs are validated as a batch (URL, title and year, listed size, PDF structure, SHA-256); failures are recorded per file and the rest continue.
- Each batch writes a report and per-year `inventory.json` and `manifest.json`. Only verified files enter the manifests.
- Exit codes: 0 no failures, 1 individual file failures (continue the queue), 2 command, inventory or journal error (stop and investigate).
- `composer data:finances:collect-workbooks` does the same for Annual Audit Report ZIPs, in batches of 15, keeping only `.xlsx` members.
- Validation proves file integrity, not financial accuracy. No collection command parses, imports or publishes figures.

## Glossary

| Term | Meaning |
| :- | :- |
| Executive Summary | The opening part of a COA Annual Audit Report for one LGU and year, with a Financial Highlights table. The only source of figures |
| Financial Highlights table | The table that prints the report year and the year before, with an Increase (Decrease) column |
| Report year | The year an Executive Summary reports on |
| Fiscal year | The year one figure belongs to. A report holds figures for two fiscal years |
| Neighbour report | The same LGU's report for the year before or after |
| Admission | Deciding an upload is the expected Executive Summary before reading it |
| Line | One entry in the catalog, such as Assets |
| Core line | Assets, Liabilities, Government Equity, Income or Expenses |
| Check-only line | A line read only to check others, such as printed Net Income |
| Row | One printed line of the table |
| Figure | One amount for one line and fiscal year, from one page of one report |
| Reader | One of the two independent ways to turn a PDF page into text (pdfplumber, PDFium) |
| Held | Kept back for a person because it cannot be read or placed with certainty |
| Hint | An amount the report's own arithmetic implies for a held core row; never a figure |
| Placed by position | A held amount given its year by where it prints; always waits for a person |
| Finding | Something a reviewer must know about one report, with a kind, severity and family |
| Restatement | A later report printing a different amount for a year an earlier report covered. The later report prevails |
| Confirmed | The second reader reads the same digits on the same line and page |
| Proven | Confirmed, totals agree, and the year is settled |
| Confidence | The share of a report's figures that are proven |
| Blocking | A finding that holds sign-off until a person acts |
| Corroborated | Two COA reports print the same amount for the same line and year, to the centavo |
| Verified | Signed off. Records how: by a `person`, `corroborated`, or `automatic` (the parser's checks only, for figures approved in an initial batch) |
| Accuracy | How often the parser's figures equal what a person reads on the page, measured against the answer key |
