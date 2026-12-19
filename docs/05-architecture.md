# System Architecture

Kita is one Laravel application. Laravel serves every page, React renders it in the browser, and Inertia passes data between them as page props. There is no separate front-end application and no token login. The only JSON API is the public read-only `/api/v1`.

## Components

```mermaid
flowchart LR
    subgraph Browser
        PUB[Public pages<br/>React + Inertia]
        CAP[Capitol workspace<br/>React + Inertia]
        EXT[External client]
    end

    subgraph App[Laravel application]
        WEB[Routes and controllers<br/>public, capitol, api]
        Q[Queries<br/>read stats_ tables]
        A[Actions<br/>one write each]
        S[Services<br/>privacy guard, sign-off, Ask Kita]
        JOB[Queue worker<br/>ExtractFinanceUpload]
    end

    PY[COA parser<br/>Python, tools/coa]
    DB[(PostgreSQL 17<br/>PostGIS)]
    FILES[(Private storage<br/>uploaded reports, documents)]
    DATA[(Repository data<br/>CSV, GeoJSON, COA PDFs)]

    GROQ[Groq API<br/>chat, speech]
    UPS[Upstash Vector<br/>knowledge search]
    OFM[OpenFreeMap<br/>basemap tiles]

    PUB --> WEB
    CAP --> WEB
    EXT -->|/api/v1| WEB
    WEB --> Q --> DB
    WEB --> A --> DB
    Q --> S
    A --> S
    A -->|queue| JOB
    JOB -->|runs| PY
    PY -->|reads| FILES
    A --> FILES
    DATA -->|import commands| DB
    S --> GROQ
    S --> UPS
    PUB -.->|optional| OFM
    CAP -.->|optional| OFM
```

| Component | Responsibility |
| :- | :- |
| Browser | Renders React pages. Holds no business rules: no metric math, no access decisions |
| Routes and controllers | `routes/public.php`, `routes/capitol.php`, `routes/api.php`, `routes/web.php`. Controllers call one Query or Action and render one page or redirect |
| Queries (`app/Queries/`) | Read summary (`stats_`) tables and return Data objects |
| Actions (`app/Actions/`) | One write use case each, inside a transaction when there is more than one write |
| Services (`app/Services/`) | Rules shared by several Queries or Actions: `PrivacyGuard`, `FinanceSignOff`, `RefreshFinanceMetrics`, the Ask Kita pipeline, the Groq and Upstash clients |
| Data objects (`app/Data/`) | Plain readonly classes with exactly the fields a page receives. Pages never receive models |
| Queue worker | Runs `ExtractFinanceUpload`, which calls the Python parser on an uploaded COA PDF |
| COA parser (`tools/coa/`) | Reads COA Executive Summaries into figures and findings. Never writes to the database |
| PostgreSQL with PostGIS | Records, boundaries, summary tables, sessions, cache and queue |
| Repository data (`data/`) | Committed source files: boundaries, census CSVs, COA PDFs and the parsed finance CSVs |
| External services | Groq (Ask Kita answers, transcription, voice), Upstash Vector (Ask Kita search), OpenFreeMap (optional basemap). See [Third-Party Services](08-third-party.md) |

## Request Flow

```
route -> middleware -> Form Request -> controller -> Query | Action -> Data object -> Inertia page -> React components
```

1. The route names the URL and its middleware. Capitol routes sit in one group behind `auth` and `can:capitol`, so a new route cannot be left open.
2. A Form Request validates input, authorizes, and turns input into typed values.
3. The controller calls one Query (read) or Action (write).
4. The Query reads `stats_` tables, passes every sales figure through `PrivacyGuard`, and returns a Data object.
5. The controller renders an Inertia page with that Data object as a prop, or redirects after a write.
6. Inertia delivers the props to `resources/js/pages/<path>/index.tsx`, which renders them.

Everything passed to a page is readable in the browser, so protection happens on the server before data leaves. Hiding a value in React protects nothing.

## Metrics Pipeline

Numbers on screen are never computed in request code or in React.

1. Raw records live in `businesses`, `business_years`, `finance_figures` and related tables.
2. `php artisan metrics:refresh` runs the SQL in `database/sql/metrics/` and rebuilds `stats_area_year` and `stats_finance_year`.
3. Finance imports and review batches rebuild `stats_finance_year` inside their own transaction (`RefreshFinanceMetrics`), so a failed refresh rolls back the publication.
4. Queries read only the summary tables.

## Front End

- One Blade shell (`resources/views/app.blade.php`). Pages are React components resolved from `resources/js/pages/**/index.tsx`.
- Routes in TypeScript come from Wayfinder (`@/routes`, `@/actions`), generated from Laravel routes. No URL is typed by hand.
- Selections that only filter loaded data update the URL through local Inertia history and make no server request.
- Maps, charts and the word cloud load lazily in the browser.

Details: [Frontend Standards](reference/frontend.md).

## Repository Layout

```
app/                    Laravel code: Http (controllers, requests, middleware), Queries, Actions,
                        Services, Data, Models, Enums, Jobs, Console commands
bootstrap/              Application bootstrap and middleware registration
config/cagayan.php      Every product threshold and limit
database/
  migrations/           Schema history (never edited after merge)
  seeders/              Reference data, demo accounts, sample wishes, optional simulated businesses
  factories/            Test data builders
  sql/metrics/          SQL that builds the stats_ tables
data/
  boundaries/           LGU and Tuguegarao barangay GeoJSON
  barangays/            Barangay census CSV and per-LGU map datasets
  towns/                Town figures, COA PDFs, workbooks, parsed finance CSVs
  economic-performance/ Sample wishes for the Economy page
resources/
  js/                   React pages, layouts, components, hooks, lib, types
  css/app.css           Tailwind and design tokens
  content/              Analytics guide and Ask Kita knowledge
  fonts/                Geist and Geist Mono with their license
routes/                 web.php, public.php, capitol.php, api.php
tests/                  Pest tests (Feature, Unit) and Node tests (Frontend)
tools/coa/              Python COA parser
compose.yaml, docker/   Local database container
.githooks/              Commit and push checks
.github/                CI workflow, pull request and issue templates, code owners
docs/                   This documentation
public/                 Built assets, brand files, icons
```
