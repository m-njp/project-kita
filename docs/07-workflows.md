# System Workflow

The major processes, each from trigger to result. Class names are in `app/` unless noted.

## 1. COA Report Upload and Publication

How one Executive Summary becomes published figures.

```mermaid
sequenceDiagram
    actor U as Uploader (Staff or Admin)
    participant L as Laravel
    participant Q as Queue worker
    participant P as COA parser (Python)
    participant DB as PostgreSQL
    actor R as Reviewer (Admin, not the uploader)

    U->>L: Upload PDF for an LGU and fiscal year
    L->>DB: Store finance_uploads row (queued), file on private disk
    L->>Q: Dispatch ExtractFinanceUpload
    Q->>Q: Refuse a file already on record for another LGU or year
    Q->>P: cli.py upload <pdf> <year> --events, neighbouring reports on stdin
    P-->>Q: Progress events, then figures, findings, confidence
    Q->>DB: Wrong file: File Not Accepted, nothing stored
    Q->>DB: Right file: finance_documents row, figures as Pending
    U->>L: Watch live progress (polling)
    R->>L: Review figures against the report page
    L->>DB: Sign off (verified, verification = person) or reject with a reason
    L->>DB: RefreshFinanceMetrics rebuilds stats_finance_year in the same transaction
    Note over DB: Public pages read only verified figures
```

1. `UploadFinanceReport` stores the file privately and queues `ExtractFinanceUpload`.
2. The job runs the parser, which checks that the file is the expected Executive Summary (admission), reads the Financial Highlights table with two PDF readers, and checks it against the neighbouring reports.
3. `FinanceParserStream` reads the parser's JSON events; `FinanceParsingProgress` keeps a bounded snapshot for the progress view.
4. Figures arrive as Pending. Findings that block sign-off are decided by `FinanceReportIssues`.
5. An Admin who did not upload the report signs off or rejects figures. `FinanceSignOff` enforces the rules.
6. Until any figure is reviewed, the upload can be removed, freeing the year for the right file.

## 2. Committed Finance Data

The repository holds every collected COA Executive Summary and the parsed CSVs, so any machine rebuilds the same verified ledger.

1. `composer data:finances:extract` reads every PDF in `data/towns/executive-summaries/` and rewrites `data/towns/finances/extracted/`, `issues/` and `documents.csv`, printing what changed.
2. Every changed value is checked against its PDF page before commit.
3. `composer data:finances` (`finances:import`) loads the CSVs as Pending, then replays sign-offs from `reviews.csv` and `manual-figures.csv`. A figure whose value changed since its sign-off goes back to Pending.
4. `php artisan finances:corroborate` signs off figures that a year's report and the next report's prior-year column print identically, with no blocking finding (`verification = corroborated`).
5. `php artisan finances:export` writes sign-offs and manual figures back to the CSVs, to be committed.

## 3. Manual Finance and Population Entry

1. Staff (assigned LGUs) or an Admin enters a figure with its source: a stored COA report or an official URL (`coa.gov.ph` for finances, `psa.gov.ph` for population).
2. The figure is Pending.
3. A different Admin verifies it or returns it with a reason. Nobody reviews their own entry.
4. Verified figures replace the published value; the previous verified figure becomes superseded.

## 4. Business Record Lifecycle

```mermaid
stateDiagram-v2
    [*] --> draft: Staff saves
    draft --> submitted: Staff submits
    returned --> submitted: Staff fixes and resubmits
    submitted --> approved: Admin approves
    submitted --> returned: Admin returns with a reason
    approved --> draft: Staff edits and saves
    approved --> submitted: Staff edits and submits
```

- Staff add and edit records only in their assigned LGUs (`SaveBusiness`). A submitted record is locked until reviewed.
- Admin and Super Admin approve or return (`ReviewBusiness`). Approval sets `bir_verified_on` when a BIR certificate is on file.
- Only approved records appear on public pages, in the public API and in `stats_area_year`.
- Opening a full record, its edit form or a document writes a `record_view_logs` row before the response is sent.

## 5. Metrics Refresh

1. `php artisan metrics:refresh` runs `database/sql/metrics/*.sql` in order.
2. `stats_area_year` is rebuilt from approved business records; `stats_finance_year` from verified finance figures.
3. Finance imports and review batches run the finance part (`RefreshFinanceMetrics`) automatically inside their transaction.
4. Every finance rebuild clears the Ask Kita answer cache, so answers never quote replaced figures.

## 6. Wish Submission

1. A resident picks a town and a Business Type, a specific business, or both, with an optional reason.
2. `StoreWishRequest` rejects bots (honeypot field, signed form timestamp), strips markup, rejects links and caps lengths.
3. `SubmitWish` takes a lock per browser, checks the 3-day cooldown and the per-network daily cap of new respondents, and stores the wish with the browser hash and a daily network hash. The first wish sets the anonymous `wish_submitter` cookie.
4. The same browser may edit its wish up to 3 times in any 7 days (`EditWish`). Anyone else gets a 404.
5. Public pages show counts only. Reasons are visible to Admins and to the browser that wrote them.

## 7. Ask Kita Answer

```
POST /answers -> AskQuestionRequest -> AnswerQuestion -> AskAnswer (JSON)
```

1. `AnswerQuestion` opens the signed conversation token (`AskThread`). Questions about a single business's sales, owner or contacts, or carrying personal details, get a fixed reply with no model call.
2. It reads what the question asks for (`AskFigureIntent`) and loads verified figures from `stats_finance_year` (`AskFinanceContextQuery`) and, while simulated records are on, business counts.
3. It finds knowledge entries through Upstash Vector, or word matching when Upstash is not configured.
4. It sends one Groq chat call with the instructions, figures and knowledge.
5. `AskNumberCheck` checks every number in the answer against the figures given. An answer with an unsupported number is replaced by the SQL figures.
6. The answer returns with its sources, an optional table built from SQL, and a follow-up offer. Nothing is stored except Helpful or Not Helpful feedback.
7. Spoken questions go to `POST /transcriptions` (Groq speech to text); spoken answers come from `GET /spoken-answers/{id}/{part}` (Groq text to speech), cached with the answer.

## 8. Public API Read

1. `GET /api/v1/businesses` and `GET /api/v1/businesses/{public_id}`, with no key and no session.
2. Rate limited per address (`cagayan.api.requests_per_minute`), paginated (`cagayan.api.per_page`).
3. Returns approved records and public fields only, no sales, and no point for home-based businesses. While simulated records are on, responses carry `meta.simulated` and an `X-Simulated-Data` header.

## 9. Development Workflow

1. A developer branches from `staging` (`feat/...`, `bug/...`), commits, and pushes. Git hooks run the checks.
2. A pull request into `staging` runs CI and needs an approval. It is squash merged.
3. A release pull request from `staging` into `main` is merged with a merge commit and tagged.

Details: [Contributing](reference/contributing.md).
