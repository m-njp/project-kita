# Database Structure

PostgreSQL 17 with PostGIS 3.5. The schema is defined by the migrations in `database/migrations/`; this page describes it and the rules for changing it.

## Database Files

| What | Where |
| :- | :- |
| Schema | `database/migrations/` (Laravel migrations, applied in file name order) |
| Metric SQL | `database/sql/metrics/10_stats_area_year.sql`, `20_stats_finance_year.sql` |
| Reference and sample data | `database/seeders/` and the source files in `data/` ([Data Sources](reference/data-sources.md)) |
| Local container | `compose.yaml`, `docker/db/Dockerfile` (PostGIS image plus pgvector), `docker/db/init/` (creates the test database) |

Build a database from scratch:

```powershell
composer db:up
php artisan migrate --force
php artisan db:seed --force
php artisan metrics:refresh
```

`db:seed` also runs `towns:import`, `barangays:import` and `finances:import`. `composer db:reset` runs the same steps on an existing database and deletes its data first. Two databases run in the container: `cagayan_business` for development and `cagayan_business_test` for tests.

## Entity Relationship Diagram

Laravel framework tables (`sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `migrations`) are left out.

```mermaid
erDiagram
    municipalities ||--o{ barangays : contains
    municipalities ||--o{ town_facts : has
    municipalities ||--o{ finance_documents : "reported in"
    municipalities ||--o{ finance_figures : has
    municipalities ||--o{ finance_uploads : receives
    municipalities ||--o{ population_figures : has
    municipalities ||--o{ wishes : "wished for in"
    municipalities ||--o{ municipality_user : "assigned to"
    users ||--o{ municipality_user : "assigned"
    barangays ||--o{ businesses : located
    barangays ||--o{ population_figures : counts
    business_categories ||--o{ business_types : groups
    business_types ||--o{ businesses : classifies
    business_types ||--o{ wishes : "wished type"
    businesses ||--o{ business_years : "status per year"
    businesses ||--o{ business_permits : holds
    businesses ||--o{ business_documents : "files"
    businesses ||--o{ record_view_logs : "viewed in"
    users ||--o{ record_view_logs : views
    users ||--o{ activity_logs : acts
    finance_lines ||--o{ finance_figures : "line of"
    finance_documents ||--o{ finance_figures : "source of"
    wishes ||--o{ wish_edits : edited

    municipalities {
        bigint id PK
        string psgc_code UK
        string name
        enum kind
        bool is_connected
        geometry boundary
    }
    barangays {
        bigint id PK
        bigint municipality_id FK
        string psgc_code UK
        string name
        enum urban_rural
        int population
        geometry boundary
    }
    businesses {
        bigint id PK
        uuid public_id UK
        string business_name
        bigint business_type_id FK
        bigint barangay_id FK
        geometry location
        string owner_name
        enum record_status
        bool is_simulated
    }
    business_years {
        bigint id PK
        bigint business_id FK
        smallint year
        enum status
        decimal declared_gross_sales
    }
    business_types {
        bigint id PK
        string code UK
        string name
        bigint business_category_id FK
        char psic_section
    }
    business_categories {
        bigint id PK
        string code UK
        string name
        smallint color
    }
    finance_figures {
        bigint id PK
        uuid public_id UK
        bigint municipality_id FK
        smallint fiscal_year
        string line_code FK
        enum basis
        decimal value
        bigint finance_document_id FK
        enum status
        enum verification
    }
    finance_documents {
        bigint id PK
        bigint municipality_id FK
        smallint fiscal_year
        enum kind
        enum availability
        char sha256
    }
    finance_lines {
        bigint id PK
        string code UK
        string label
        string group
    }
    users {
        bigint id PK
        uuid public_id UK
        string email UK
        enum role
        bool is_active
        int auth_version
    }
    wishes {
        bigint id PK
        bigint municipality_id FK
        bigint business_type_id FK
        string specific_business
        string submitter_hash
    }
```

Tables with no foreign keys: `finance_lines` (catalog), `answer_feedback`, and the summary tables `stats_area_year` and `stats_finance_year`, which are rebuilt from the tables above.

## Schema rules

### The database enforces the rules

- **Not null by default.** A column is nullable only when "unknown" is a real state, and the table reference below says why.
- **Foreign keys on every reference**, with `constrained()`. Default `restrictOnDelete()`; `cascadeOnDelete()` only for rows that cannot exist without their parent (`business_years` under `businesses`).
- **Unique constraints mirror business rules.** One row per business per year is `unique(['business_id', 'year'])`, not a PHP check.
- **Enum columns** use `$table->enum()`: on PostgreSQL a string column with a CHECK constraint. The model casts it to a backed enum in `app/Enums/`.
- **Insert-only tables** (`record_view_logs`, `wish_edits`, `answer_feedback`, `activity_logs`) have no `updated_at` and are never updated or deleted by application code. `activity_logs` has a trigger that rejects UPDATE and DELETE.

### Types

| Data | Column | PHP |
| :- | :- | :- |
| PSGC code | `string(10)`, never an integer (codes can start with zero) | `string` |
| Money | `decimal(16, 2)`; sums `decimal(18, 2)` or wider | `string` through a `'decimal:2'` cast, never `float` |
| Year | `smallInteger` | `int` |
| Enum | `enum()` (string with CHECK) | backed enum |
| Area shape | `geometry(MultiPolygon, 4326)` | WKB, or GeoJSON from SQL |
| Point | `geometry(Point, 4326)` | same |
| Public identifier | `uuid`, unique | `string` |
| Timestamps | `timestamps()` unless the table is insert-only | `CarbonImmutable` |

- Geometry is SRID 4326 (longitude, latitude). Cast to `geography` for areas or distances in meters. Loaded shapes are wrapped with `ST_Multi`.
- Records that appear in URLs carry a random `public_id`; internal numeric keys never appear in a URL.
- No soft deletes.

### Indexes

Every foreign key, every column in a frequent `where`, `join` or `order by`, and every geometry column (GiST, `spatialIndex()`) has an index, added in the same migration as the query that needs it.

### Changing the schema

1. `php artisan make:migration <name> --no-interaction`. A migration merged into `staging` is never edited; changes go in a new migration.
2. `down()` reverses `up()`. If it cannot without losing data, a one-line comment says so.
3. In the same pull request, update the model (`#[Fillable]`, `#[Hidden]`, `casts()`, relationships), the enum, the factory, the seeder if the table is seeded, and this page.
4. Run `composer db:reset`, then the affected tests.

## Visibility classes

Every business field belongs to one class. The class decides which Data object may carry it ([Privacy Rules](reference/privacy.md#field-classes)).

- **Public:** anyone may see it.
- **Admin:** Admin and Super Admin, and Staff assigned to the business's LGU.
- **Never displayed:** stored and used in calculations, never shown for a single business to anyone. Always in the model's `#[Hidden]`.

## Tables

### municipalities

The 29 LGUs of Cagayan.

| Column | Type | Notes |
| :- | :- | :- |
| `psgc_code` | string(10) | unique |
| `name` | string | |
| `kind` | enum `city`, `municipality` | |
| `is_connected` | boolean, default false | True where business records are connected (Tuguegarao City) |
| `boundary` | geometry(MultiPolygon, 4326), nullable | Spatial index |

`MunicipalitySeeder` reads codes, names and kinds from `data/boundaries/cagayan-municipalities.geojson`.

### barangays

| Column | Type | Notes |
| :- | :- | :- |
| `municipality_id` | foreign key | indexed |
| `psgc_code` | string(10) | unique |
| `name` | string | |
| `urban_rural` | enum `urban`, `rural`, nullable | The peer group. Null until entered |
| `population`, `population_year`, `population_source` | unsigned integer, smallint, string(500); nullable | 2024 census from `data/barangays/tuguegarao-population.csv` |
| `boundary` | geometry(MultiPolygon, 4326), nullable | Spatial index |

Index `(municipality_id, urban_rural)`. `BarangaySeeder` reads Tuguegarao City's 49 barangays from `data/boundaries/tuguegarao-barangays.geojson`; `php artisan barangays:import` loads population.

### town_facts

Public figures per LGU and year. Population and barangay count are used; income class and poverty incidence rows are loaded but not shown or used. Loaded from `data/towns/town-facts.csv` by `php artisan towns:import`, which replaces the table with the file.

| Column | Type | Notes |
| :- | :- | :- |
| `municipality_id` | foreign key | cascade on delete |
| `measure` | enum `population`, `land_area_km2`, `barangay_count`, `income_class`, `poverty_incidence` | `App\Enums\TownMeasure` |
| `year` | smallint | The year the figure is for |
| `value` | decimal(16, 2) | Residents, km², percent or class number |
| `source_url` | string(500) | Required |
| `checked_on` | date, nullable | When a team member checked it against the official release. Only checked rows reach a page |

Unique `(municipality_id, measure, year)`.

### finance_lines

The catalog of finance lines, one row per row of `data/towns/finances/lines.csv`.

| Column | Type | Notes |
| :- | :- | :- |
| `code` | string(80) | unique, such as `performance.revenue` |
| `parent_code` | string(80), nullable | The total a breakdown belongs to |
| `label` | string(120) | Display label |
| `group` | string(40) | Catalog section; `checks` lines are read for arithmetic only and never stored as figures |
| `unit` | string(10) | `php` or `percent` |
| `displayed` | boolean | False for lines kept only for checks |
| `source` | string(40) | `executive_summary`, or `derived` (computed in `stats_finance_year`) |
| `sort` | smallint | File order |

### finance_documents

A COA report for one LGU and fiscal year, or the record that COA had not published it when checked.

| Column | Type | Notes |
| :- | :- | :- |
| `municipality_id` | foreign key | restrict on delete |
| `fiscal_year` | smallint | The report year |
| `kind` | enum `executive_summary`, `fs_workbook`, `annex_workbook` | Only `executive_summary` rows are created |
| `availability` | enum `available`, `not_published` | Not published reads Not available, never zero |
| `file` | string(300), nullable | Path inside `data/towns/`, or `finance-uploads/` on the private disk for an upload |
| `source_url` | string(500), nullable | The exact COA download |
| `sha256` | char(64), nullable | Checksum of the file |
| `checked_on` | date | When the file or its absence was checked |

Unique `(municipality_id, fiscal_year, kind)`.

### finance_uploads

A COA report uploaded in the Capitol workspace.

| Column | Type | Notes |
| :- | :- | :- |
| `public_id` | uuid | unique |
| `municipality_id` | foreign key | restrict on delete |
| `fiscal_year` | smallint | |
| `kind` | string(20) | `executive_summary` |
| `path`, `original_name` | string(255) | Private `local` disk under `finance-uploads/` |
| `sha256`, `size` | char(64), bigint | |
| `status` | string(10) | `App\Enums\FinanceUploadStatus`: queued, running, done, failed |
| `figures` | int | Figures waiting for sign-off |
| `issues` | jsonb, nullable | Parser findings |
| `progress` | jsonb, nullable | Bounded parser snapshot for the progress view: attempt id, stage, counts, provisional figures, recent activity |
| `message` | string(500), nullable | Short outcome for the page, never an exception |
| `uploaded_by` | foreign key to `users`, nullable | null on delete |

Unique `(municipality_id, fiscal_year, kind, sha256)`, so the same file is read once. A retry changes the attempt id under a row lock; every progress write checks it.

### finance_figures

One finance figure, parsed from a report or entered by hand.

| Column | Type | Notes |
| :- | :- | :- |
| `public_id` | uuid | unique; used in URLs and exports |
| `municipality_id` | foreign key | restrict on delete |
| `fiscal_year` | smallint | The year the figure describes. A 2024 report also gives 2023 |
| `line_code` | string(80) | foreign key to `finance_lines.code` |
| `basis` | enum `actual`, `budget_final` | |
| `value` | decimal(18, 2) | Pesos with cents; negative for a deficit |
| `definition_variant` | string(60), nullable | Set when the source label states another definition. No change is computed across variants |
| `finance_document_id` | foreign key, nullable | Required for parsed figures |
| `source_url` | string(500), nullable | For a manual figure without a document |
| `source_label` | string(300), nullable | The label as printed |
| `location` | string(255), nullable | The page, such as `page 2` |
| `inputs` | jsonb, nullable | Contributing cells and amounts for a summed figure |
| `entry_method` | enum `parsed`, `manual` | |
| `extractor_version` | string(10), nullable | Parser version that produced it |
| `status` | enum `pending`, `verified`, `rejected`, `superseded` | default `pending` |
| `verification` | enum `person`, `corroborated`, `automatic`, nullable | How a verified figure was checked. Required when verified |
| `entered_by`, `reviewed_by` | foreign keys to `users`, nullable | null on delete; never exported |
| `reviewed_on` | date, nullable | Required once not pending |
| `note` | string(500), nullable | |

Enforced by the database:

- At most one `verified` figure per `(municipality_id, fiscal_year, line_code, basis)` (partial unique index).
- One parsed figure per `(finance_document_id, line_code, fiscal_year, basis)`.
- Every figure has a document or a source URL; parsed figures have a document; reviewed figures have a date.

Enforced by `App\Services\FinanceSignOff`: a later report that restates a year supersedes the earlier figure; a manual correction outranks every report; nobody signs off a figure they entered.

Manual entry limits (years, amount range, note length, allowed source hosts) live in `config/cagayan.php` under `finances`. A manual source must be an existing report for that LGU and year, or an HTTPS URL on `coa.gov.ph` (`OfficialCoaUrl`).

### population_figures

Proposed census counts waiting for review. Maps read the published `town_facts` and `barangays` values.

| Column | Type | Notes |
| :- | :- | :- |
| `public_id` | uuid | unique |
| `municipality_id` | foreign key | restrict on delete |
| `barangay_id` | foreign key, nullable | Null for the LGU's own count |
| `year` | smallint | Census year |
| `value` | unsigned bigint | Persons, at most `cagayan.population.value_max` |
| `source_url` | string(500) | Official HTTPS `psa.gov.ph` link |
| `status` | string(12) | `pending`, `verified`, `rejected` (shown as Returned), `superseded` |
| `entered_by`, `reviewed_by` | foreign keys to `users`, nullable | Nobody reviews their own entry |
| `reviewed_on`, `note` | date, string(500); nullable | |

Index `(municipality_id, year, status)`.

### business_categories

Admin-managed sectors such as Tourism, Agriculture and Retail. `BusinessCategorySeeder` adds 13 starter categories.

| Column | Type | Notes |
| :- | :- | :- |
| `code` | string(40) | unique slug of the first name; never changes |
| `name` | string(60) | Unique ignoring case (`lower(name)`) |
| `color` | smallint | Palette slot 1 to `cagayan.categories.colors`; a new category takes the least used slot |
| `sort_order` | smallint | |

### business_types

The level a resident picks and every breakdown uses: friendly names on top, PSIC sections underneath.

| Column | Type | Notes |
| :- | :- | :- |
| `code` | string | unique slug such as `pharmacy`; never changes |
| `name` | string | Unique ignoring case; Title Case in the seeder |
| `business_category_id` | foreign key | not null, restrict on delete, indexed. Every type has exactly one category |
| `psic_section`, `psic_section_name` | char(1), string | PSIC industry section |
| `sort_order` | smallint | |

`BusinessTypeSeeder` holds 30 types. A category total is the sum of its types and is never double counted. A category crosses industries, so category sales are bands for every audience.

### businesses

One row per registered business.

| Column | Type | Class | Notes |
| :- | :- | :- | :- |
| `public_id` | uuid | Public | unique; the identifier in URLs |
| `business_name` | string(55) | Public | |
| `business_type_id` | foreign key | Public | indexed |
| `description` | string(280) | Public | |
| `year_established` | smallint | Public | |
| `barangay_id` | foreign key | Public | indexed |
| `location` | geometry(Point, 4326) | Public | Spatial index. Inside the barangay. Shown only for storefronts |
| `is_storefront` | boolean, default true | Public | Home-based businesses show their barangay, never their pin |
| `business_phone`, `business_email` | string(20), string(120); nullable | Public | The business's own contact, published by choice |
| `bir_verified_on` | date, nullable | Public | Drives the BIR Registered badge |
| `owner_name` | string(80) | Admin | |
| `contact_number` | string(20) | Admin | Owner's number |
| `street_address` | string(160), nullable | Admin | Typed by hand |
| `ownership_type` | enum `sole_proprietorship`, `partnership`, `corporation`, `cooperative` | Admin | |
| `size_category` | enum `micro`, `small`, `medium` | Admin | |
| `employee_count` | integer | Admin | |
| `registration_body`, `registration_number`, `registration_valid_until` | enum `dti`, `sec`, `cda`; string(30); date; nullable | Admin | |
| `tin`, `rdo_code` | string(17), string(4); nullable | Admin | TIN is always sent masked to its last three digits |
| `review_note` | string(280), nullable | Admin | Why a record was returned |
| `record_status` | enum `draft`, `submitted`, `returned`, `approved` | System | Only `approved` is public or counted |
| `submitted_by`, `reviewed_by`, `submitted_at`, `reviewed_at` | nullable | System | |
| `is_simulated` | boolean | System | True only for the presentation dataset |
| `source` | string(200), nullable | System | Where the record came from |

### business_years

One row per business per year. Every trend reads this history.

| Column | Type | Notes |
| :- | :- | :- |
| `business_id` | foreign key | cascade on delete |
| `year` | smallint | |
| `status` | enum `new`, `renewed`, `not_renewed`, `closed` | |
| `declared_gross_sales` | decimal(16, 2), nullable | **Never displayed.** Present only when status is `new` or `renewed` (check constraint). In `#[Hidden]`. Read only by `database/sql/metrics/` |

Unique `(business_id, year)`, index `(year, status)`.

Status rules (the seeder follows them and a test checks them):

1. The first row is `new` in `year_established`, or `renewed` in the first data year for older businesses.
2. Later rows are `renewed`, `not_renewed` or `closed`. After `not_renewed` or `closed` there are no more rows.
3. **Active in a year** means `new` or `renewed`.
4. Active this year = active last year + new - not renewed - closed.

### business_permits

One Mayor's permit per business per year. Unique `(business_id, year)`.

| Column | Type | Class |
| :- | :- | :- |
| `business_id` | foreign key, cascade on delete | |
| `permit_number` | string(30) | Admin |
| `year`, `valid_from`, `valid_until` | smallint, date, date | Public (Permit Status reads `valid_until`) |

### business_documents

Uploaded files on the private `local` disk, served only through the authorized document route. Admin class.

| Column | Type | Notes |
| :- | :- | :- |
| `public_id` | uuid | unique; used in the document URL |
| `business_id` | foreign key | cascade on delete |
| `kind` | enum | Tuguegarao permit requirements plus `bir_cor` and `bir_seal_badge` (`App\Enums\DocumentKind`) |
| `path` | string(300) | Never sent to a page |
| `original_name`, `mime`, `size`, `sha256` | | Type and size limits in `cagayan.registry` |
| `issued_on`, `expires_on` | date, nullable | |
| `uploaded_by` | foreign key to `users`, nullable | |

### record_view_logs

Written each time a user opens a full business record, its edit form or a document. Insert only: `user_id`, `business_id` (restrict on delete), `viewed_at`. Index `(business_id, viewed_at)`.

### wishes

What residents wish their town had. No resident name, contact or raw network address.

| Column | Type | Notes |
| :- | :- | :- |
| `municipality_id` | foreign key | |
| `business_type_id` | foreign key, nullable | Optional when a specific business is named |
| `specific_business` | string(120), nullable | Visible only to the browser that sent it; counted in aggregates |
| `reason` | string(255), nullable | Visible to Admins and to the browser that wrote it |
| `submitter_hash` | string(64) | SHA-256 of the anonymous browser token in the `wish_submitter` cookie |
| `network_hash` | string(64), nullable | Keyed hash of network address and date; changes daily. Caps new respondents per network per day |

Indexes for type counts, named business counts, the cooldown `(submitter_hash, created_at)` and the respondent cap `(network_hash, created_at)`. Cooldown and edit checks run under a cache lock per `submitter_hash`.

### wish_edits

One row per wish edit, for the weekly edit limit. Insert only: `wish_id` (cascade on delete), `edited_at`.

### answer_feedback

Helpful and Not Helpful votes on Ask Kita answers. Insert only.

| Column | Type | Notes |
| :- | :- | :- |
| `question` | varchar(300) | As asked |
| `answer` | text | The reply rated |
| `status` | enum `answered`, `not_found` | |
| `helpful` | boolean | |
| `note` | varchar(300), nullable | Plain text, no links |
| `visitor_hash` | varchar(64) | Anonymous browser hash; never sent to a page |

No network address is stored.

### users

Laravel's `users` table plus:

| Column | Type | Notes |
| :- | :- | :- |
| `role` | enum `super_admin`, `admin`, `staff`, nullable | Not fillable. Null denies workspace access |
| `public_id` | uuid | unique |
| `is_active` | boolean, default true | Disabled accounts cannot sign in; open sessions end on the next request |
| `auth_version` | integer, default 1 | Incremented when role, active state or password changes; sessions bind to it |
| `birthday_month`, `birthday_day` | smallint, nullable | Both or neither; no birth year. Shown only on the user's own profile |

Local identity (id, role, activation, assignments, display name) stays independent of the sign-in method. Email is never a permanent identity or an automatic role grant.

### municipality_user

Composite primary key `(user_id, municipality_id)`. The LGUs a Staff account may edit.

### activity_logs

UUID primary key, `actor_id` (nullable foreign key to `users`, restrict on delete), `event` varchar(40), `occurred_at` timestamptz. Event codes only; never credentials, network addresses, birthdays, owner contacts or sales. A trigger rejects UPDATE and DELETE. Super Admin only.

## Summary tables

Rebuilt by `php artisan metrics:refresh` from `database/sql/metrics/`. Never edited by hand or written by request code. Prefixed `stats_`.

### stats_area_year

The base grain for every business count and sales figure. Built by `10_stats_area_year.sql` from approved records only.

- `barangay_id`, `business_type_id`, `size_category`, `year`
- `active_count`, `new_count`, `renewed_count`, `not_renewed_count`, `closed_count`
- `declared_sales_total` decimal(18, 2)
- `declared_sales_max_single` decimal(16, 2): the largest single business in the cell, for the dominance rule. Rolled up with `max`
- unique `(barangay_id, business_type_id, size_category, year)`, index `(year, barangay_id)`

Industry and Business Category totals are summed from this table by the Query, joining `business_types` and `business_categories`.

### stats_finance_year

Verified government finance series and derived lines. Built by `20_stats_finance_year.sql` from `verified` figures only. A missing figure has no row.

- `municipality_id`, nullable. Null rows are the Sum of Reporting Towns, for peso lines only
- `fiscal_year`, `metric` (a `finance_lines.code`), `value` decimal(20, 2), `definition_variant`
- `change`, `percent_change` decimal(10, 1), `comparable` boolean (year-over-year change)
- `restated_in`: the report year of a figure that replaced an earlier different figure
- `reporting_towns`, `total_towns`, `matched_towns`: coverage of Sum of Reporting Towns rows
- `census_year`: always null; kept to avoid a destructive migration

`RefreshFinanceMetrics` runs this SQL inside a transaction under an exclusive lock on `stats_finance_year`. Finance imports and review batches call it before they commit, so a failed refresh rolls back the publication.

## Content outside the database

- `resources/content/analytics-guide.json`: the Government Finances Guide shown on Economy and Analytics, mirrored in [Analytics Guide](reference/analytics-guide.md); a test keeps the two in step.
- `resources/content/ask/`: Ask Kita's knowledge entries (`site.json`), glossary (`glossary.json`) and model instructions. `php artisan ask:index` copies the entries into Upstash Vector; the repository files stay the source.
- Start-a-business checklist content goes in versioned files under `resources/content/checklists/`. Each item needs `source_url`, `verified_on` and `verified_by`; an item without them is never shown.

## Seeder requirements

`php artisan db:seed` (`DatabaseSeeder`) loads LGUs, barangays, Business Categories, Business Types, the Tuguegarao City sample wishes and the demo accounts from `DEMO_*` in `.env`, then runs `towns:import`, `barangays:import` and `finances:import`. It never seeds business records unless `CAGAYAN_SIMULATED=true`.

The simulated dataset (`SimulatedBusinessSeeder`) uses a fixed seed so every machine shows the same numbers. It must contain:

1. All 49 Tuguegarao City barangays with real names, urban or rural class and 2024 population.
2. All Cagayan LGUs as shapes, with only Tuguegarao City connected.
3. History from `cagayan.data.first_year` to `latest_year`.
4. More businesses in dense urban barangays than rural ones.
5. At least one barangay with fewer than `privacy.small_group_min` active businesses.
6. At least one barangay where one business exceeds the dominance threshold.
7. At least one barangay and one Business Type with non-renewals rising two years in a row.
8. At least one barangay clearly below its peer median.
9. Every business point inside its barangay, placed along streets, never random.
10. Wishes for several types, with at least one type wished for often and rarely registered.
11. Demo accounts with passwords from `.env`, never in code.
12. The multi-year sector stories in `cagayan.simulation.trends`, so every Business Category and industry has a clear trend.
13. Records in every review state (draft, submitted, returned) with no history, so they stay out of every statistic; permits for every active year; placeholder documents reading "Simulated data".
14. At most `simulation.max_per_barangay` records per barangay, each with a local-style name unique in its barangay.

Items 5 to 7, 9, 12, 13 and 14 each have a test in `tests/Feature/Seeder/`.

Never run plain `db:seed`, `DemoAccountSeeder` or `WishSeeder` on a hosted environment: they create demo accounts and sample wishes.
