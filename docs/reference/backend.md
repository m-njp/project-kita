# Backend Standards

How the Laravel side is built, where each piece of code goes, and how to keep it fast. Read this before adding a route, controller, model, Query, Action or Service. The overall picture is in [System Architecture](../05-architecture.md).

The goal is code a teammate can read in one pass. Simple beats clever. Add a layer only when the code in front of you needs it.

## The request flow

```
route -> middleware -> Form Request -> controller -> Query | Action | Service -> Data object -> Inertia page
```

| Piece | Lives in | Job | Never |
| :- | :- | :- | :- |
| Route | `routes/` | URL, name, middleware group | Logic |
| Form Request | `app/Http/Requests/` | Validate input, authorize, turn input into typed values | Query the database for display |
| Controller | `app/Http/Controllers/` | Call one Query or Action, render one page or redirect | Business rules, metric math, raw SQL |
| Query | `app/Queries/` | Read data for one screen and return Data objects | Write anything |
| Action | `app/Actions/` | One write use case (submit a wish, sign off figures) | Render or redirect |
| Service | `app/Services/` | A domain rule reused by several Queries or Actions (privacy guard, sign-off, metrics refresh) | Know about HTTP |
| Model | `app/Models/` | Table mapping: relationships, casts, scopes, hidden fields | HTTP, screen formatting |
| Data object | `app/Data/` | The exact fields a page or export receives | Hold an Eloquent model |
| Enum | `app/Enums/` | One backed enum per enum column, with small helpers | Database calls |

A page with no input and one simple read needs a route, a controller, a Query and a Data object. Nothing more.

## Routes

- `routes/web.php` holds Home, the login routes and requires the others. `routes/public.php` holds public pages, `routes/capitol.php` the workspace, `routes/api.php` the public read-only API.
- Every route has a name: `public.*` or `capitol.*` (login routes are `admin.login*`).
- Capitol routes sit in one group so a new route cannot be left open:

```php
Route::middleware([PreventIndexing::class, 'auth', 'can:capitol'])
    ->prefix('capitol')
    ->name('capitol.')
    ->group(function () {
        Route::get('finances/{town:psgc_code}/{year}', [FinanceReviewController::class, 'show'])
            ->whereNumber('year')->name('finances.show');
    });
```

- Bind models by a readable key: `{town:psgc_code}`, `{business:public_id}`.
- Constrain every id parameter to its format (`whereUuid`, `whereNumber`), so a malformed id answers 404, not a database error. `ErrorRecoveryTest` fails for a `public_id` binding without one.
- Resource method names: `index`, `show`, `create`, `store`, `edit`, `update`, `destroy`. A single-job controller uses `__invoke`.
- Filters live in the query string, so refresh, Back and shared links show the same screen. Filtering already-loaded data does not need a request ([Frontend Standards](frontend.md#local-selection-contract)).
- After any `POST`, `PUT`, `PATCH` or `DELETE`, redirect. Feedback goes through `FlashToast::send(['type' => 'success', 'message' => __('Wish recorded.')])`.

### The public API

`routes/api.php` serves `/api/v1/businesses` and `/api/v1/businesses/{public_id}`: `public.api.*` names, JSON answers and errors, `throttle:public-api`, public caching, no session or cookie, no key. Its controller returns public Data objects with `response()->json()`.

### Clean URLs

| Rule | Good | Bad |
| :- | :- | :- |
| Lower case, words joined by hyphens | `/capitol/business-categories` | `/capitol/businessCategories` |
| Plural nouns for collections, no verbs | `/capitol/businesses` | `/capitol/get-businesses` |
| A readable key instead of a database id | `/capitol/finances/0201529000/2024` | `/capitol/finances/17` |
| Audience first | `/capitol/...`, `/businesses` | `/admin-panel/...` |
| Filters in the query string | `/capitol/finances?year=2024` | `/capitol/finances/year/2024` |
| No file endings or trailing slash | `/wishes` | `/wishes.php`, `/wishes/` |

Public pages use short top-level paths. Only workspace pages carry a prefix (`/capitol`).

### Redirects

Always redirect to a route name, never a typed path.

| Situation | Use |
| :- | :- |
| After a successful write | `return to_route('capitol.businesses.show', $business);` |
| Back to the form on the same page | `return back();` |
| A response outside Inertia (download, another site) | `return Inertia::location($url);` |
| A renamed URL with old links | `Route::permanentRedirect('old', 'new');` |
| A guest opening a Capitol page | A plain 404, so the login path stays hidden |

## Controllers stay thin

A controller method is usually under 10 lines.

```php
final class FinanceReviewController extends Controller
{
    public function show(FinanceReportRequest $request, Municipality $town, FinanceReportQuery $query): Response
    {
        return Inertia::render('capitol/finances/show/index', [
            'report' => fn () => $query->get($request->user(), $town, $request->reportYear()),
        ]);
    }
}
```

Signs of a fat controller: a loop, an `if` about business rules, a `DB::` call, a sum or percentage, more than one `Inertia::render`.

## Form Requests

- Every route that takes input has one. No `$request->validate()` in controllers.
- `authorize()` returns `true` when the route group already checks access; add a real check for record-level rules (`edit-town`, `edit-business`).
- Turn input into typed values once, so the rest of the code never reads raw strings.

## Queries read

One class per screen or panel. It reads summary tables, passes sales through `PrivacyGuard`, and returns Data objects.

- Numbers on screen come from `stats_` tables. Request code never sums `businesses` or `business_years`.
- `business_years.declared_gross_sales` is read only by the SQL in `database/sql/metrics/`.

## Actions write

One class, one public `handle()` method, one use case. More than one write goes in a transaction. Example: `SubmitWish` takes a lock per submitter, checks the cooldown and network allowance, and writes the wish; `EditWish` checks the edit allowance and records the edit.

## Services hold shared domain rules

A Service exists when two or more Queries or Actions need the same rule. `PrivacyGuard` is the only code that decides whether a sales figure may be shown. Services are plain classes resolved by the container and injected through the constructor. No static helpers, no facades of our own.

## Data objects

Pages and exports receive Data objects, never models. Every Inertia prop reaches the browser, so the Data object is the list of fields chosen to send.

```php
final readonly class PublicBusinessRow
{
    public function __construct(
        public string $id,
        public string $name,
        public string $category,
        public string $barangay,
        public bool $bir,
        public ?int $milestone,
        public ?array $point, // storefronts only
    ) {}
}
```

- Plain PHP classes, no package.
- Separate objects per audience: a public object has no admin fields to leak.
- Money is a string. Counts are ints. Rates are floats rounded in the Query, or `null` when not available.
- The TypeScript type in `resources/js/types/` matches the class field for field.

## Models

- Explicit `#[Fillable]` and `#[Hidden]` attributes. The sales column and anything never displayed go in `#[Hidden]`.
- `casts()` for enums, dates and decimals (`'decimal:2'` gives a string).
- Relationships with return types; query scopes for filters used in more than one place.
- Insert-only models set `const UPDATED_AT = null;`.

## Object-oriented without ceremony

- `final` classes by default; `readonly` for Data objects and value objects.
- Constructor injection with promoted properties.
- Small enums with behavior instead of scattered `if` checks.
- Value objects for things with rules, such as `GuardedFigure` (shown with a value, or hidden with a reason).
- An interface only when there are two real implementations. No repositories around Eloquent, no base classes "for later", no events for same-request code.

## Reuse before writing

Search `app/Queries`, `app/Services`, `app/Data`, model scopes and enums first. Extend what exists if it stays simple. Extract shared code on the third copy.

## Login

Fortify handles the login `POST` and logout. Its routes and views are off (`Fortify::ignoreRoutes()`, `'views' => false`); `routes/web.php` registers its controller at the path in `cagayan.admin.login_path`, named `admin.login` and `admin.login.store`, plus `logout`. Registration, password reset, email verification, two-factor sign-in and passkeys are removed. Only active accounts with a role sign in (`Fortify::authenticateUsing`). The login form posts to its own URL, and the route names stay out of the public JavaScript bundle; `LoginPathOutOfBundleTest` checks the build.

`ProtectAdminSession` binds each session to the account's `auth_version`, its start time and its last user activity. Background reloads send `X-Workspace-Background: true` and never renew the session. Roles and session limits are in [User Roles](../04-user-roles.md).

## Performance

### No N+1 queries

Lazy loading throws outside production (`Model::preventLazyLoading()` in `AppServiceProvider`).

```php
// Bad: one query per business for its type
$businesses = Business::all();
foreach ($businesses as $b) { $b->businessType->name; }

// Good: two queries in total
$businesses = Business::with('businessType:id,name')->get();
```

- `with()` for relationships you read; `withCount()` and `withSum()` for numbers about them.
- `select()` only the columns the Data object needs.

### Big reads

Never `->get()` on a table that grows. Lists use `paginate()` or `cursorPaginate()`. Exports use `lazyById(500)` with a streamed response.

### Let the database do the work

- Aggregates in SQL, not PHP loops.
- Metrics precomputed into `stats_` tables by `php artisan metrics:refresh`.
- Spatial work in PostGIS (`ST_Covers`, `ST_AsGeoJSON`), not in PHP or React.
- An index for every foreign key and frequent filter ([Database Structure](../06-database.md#indexes)).

### Send less to the browser

- Props are the payload. Send only what the page renders.
- Heavy panels use deferred props (`Inertia::defer(...)`).
- Large, rarely changing datasets (boundaries, census maps) are static files loaded on demand or cached responses.

## Rate limiting

Anything a stranger can call repeatedly has a named limit, defined in `AppServiceProvider` (login in `FortifyServiceProvider`) and applied with `throttle:<name>`. Values live in `config/cagayan.php`.

| Limiter | Applies to |
| :- | :- |
| `login` | Login, per email and address per minute, per address per hour, per account per hour |
| `wishes` | Wish submissions and edits per address per hour. The 3-day cooldown and weekly edit limit are separate rules in `WishAllowance` |
| `ask`, `transcribe`, `speak`, `answer-feedback` | Ask Kita questions, transcriptions, voice parts and votes per address per minute. Every Groq call also counts in `ask.daily_cap` (`AskDailyCap`) |
| `public-api` | `/api/v1` per address per minute |
| `finance-sources`, `finance-archives` | Source report downloads and the full archive ZIP |
| `registry-documents` | Business document downloads |
| `population-writes`, `finance-writes` | Workspace entry and review writes |
| `workspace-activity` | Workspace activity pings |

The limiter key may use the address. It lives briefly in the cache and is never written to a table.

## Ask Kita

The public question box follows the usual flow with JSON instead of a page:

```
POST /answers                     AskQuestionRequest -> AnswerQuestion -> AskAnswer (JSON)
POST /transcriptions              StoreTranscriptionRequest -> TranscribeQuestion -> AskTranscript (JSON)
GET  /spoken-answers/{id}/{part}  SpeakAnswer -> WAV audio
POST /answer-feedback             StoreAnswerFeedbackRequest -> RecordAnswerFeedback -> 204
```

- **Scope:** government finances, business counts and using Kita. Questions about a single business's sales, owner or contacts, and questions carrying personal details, get a fixed reply with no model call (`cagayan.ask.refuse_patterns`).
- **Conversation:** an encrypted thread token (`AskThread`) carries recent questions and short answer digests. The browser cannot read or change it, and the server stores nothing.
- **Figures:** verified `stats_finance_year` rows only (`AskFigureIntent`, `AskFinanceContextQuery`); business counts from `stats_area_year` only while simulated records are on. Tables are built by the server from SQL (`AskTables`); the model never writes a table.
- **Knowledge:** `resources/content/ask/` plus generated entries (finance lines, covered LGUs, Business Categories) from `AskGeneratedKnowledgeQuery`. `php artisan ask:index` sends changed entries to Upstash Vector; `--fresh` empties the namespace first. Word matching (`AskKnowledge`) takes over when Upstash does not answer.
- **Model call:** one Groq chat call per question, with the base instructions and one shape file for the kind of question. A message with no figures or knowledge in a conversation (thanks, a correction) gets a short reply from the conversation alone.
- **Number check:** `AskNumberCheck` accepts a number only when it appears in what the model was given, or derives from it by a difference, sum, percent change, share, ratio or average at the written precision. Otherwise the answer is replaced by the SQL figures.
- **Offers:** the server may append one closing question that says what "yes" does (`AskOffers`).
- **Voice:** `TranscribeQuestion` sends one recording to Groq and stores nothing. Each answer carries spoken parts (`SpokenAnswers`), registered under a hash id so the audio route voices only text the server wrote; `SpeakAnswer` caches each WAV with the answer.
- **Cache:** checked answers are cached; the cache key includes a fingerprint of the prompt files and config. `RefreshFinanceMetrics` and `ask:index` clear it.
- **Off switch:** `ASK_ENABLED=false`.

## Errors and logs

- Let Laravel render errors. Catch an exception only when you can do something useful with it.
- No sales amounts, owner names or contact numbers in logs, exception messages or validation messages.
- `APP_DEBUG=false` on any machine other people can reach.

## Config

- Every threshold lives in `config/cagayan.php`, read with `config('cagayan....')`. Never a literal in PHP, SQL or React.
- `env()` is read only inside `config/` files.
