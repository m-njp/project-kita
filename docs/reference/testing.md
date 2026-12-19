# Testing

How to choose, write and run tests that are fast and trusted. PHP tests use Pest 4 on PostgreSQL with PostGIS, never SQLite. Front-end helpers use the Node test runner. The COA parser uses pytest.

## Commands

| Command | Runs |
| :- | :- |
| `php artisan test --compact tests/Feature/PostgisTest.php` | One file |
| `php artisan test --compact <file> --filter="hides sales"` | One test |
| `composer test:fast` | All Pest tests, in parallel |
| `composer test` | Config clear, Pint check, PHPStan, then all Pest tests |
| `composer test:frontend` | Every Node suite in `tests/Frontend/` |
| `composer test:analytics`, `test:sources`, `test:maps`, `test:categories`, `test:trend`, `test:geo`, `test:businesses` | One Node suite |
| `composer data:finances:test` | Parser tests on every core (`-- -n 0` for one process, `-- -m corpus` for the full-corpus check) |
| `composer ci:check` | Front-end check, TypeScript, Node tests, then `composer test`. The integration gate the pre-push hook and CI run |

Run one test command at a time. Parallel workers inside one command are fine; separate Pest commands share worker databases (`cagayan_business_test_test_N`) and block each other.

## Choose Checks From the Change

Targeted tests are the default. The full suite runs at integration points, not after every edit.

1. Trace the changed behavior and its callers. Pick the smallest test, file or group that covers it and its failure cases.
2. Run that selection. After a failure, fix it and rerun the failing test or group. Broaden only when the failure exposes another dependency or a shared contract changed.
3. Keep earlier results from the same session while their code, dependencies, config and fixtures are unchanged, and say which results are carried forward. A documentation change does not invalidate application tests.
4. After an isolated fix (an assertion, fixture, formatting or docs), rerun the affected coverage, not the whole suite. Report the last full run and the targeted follow-up separately.
5. Run the full gate once at the integration checkpoint. The pre-push hook and CI enforce it. Never bypass hooks.

### Selection Guide

| Change | Default verification | Broaden when |
| :- | :- | :- |
| Documentation only | Links, scope and `git diff --check` | A documented command or behavior changed |
| One PHP behavior | The named Pest test, then its file or direct consumers; Pint on edited PHP | A shared service, authorization, contract or query changed |
| Finance import | Named cases in `FinanceImportTest` and affected review cases | Import rules, ledger CSVs, sign-off rules or schema changed |
| Source library and downloads | `FinanceSourceTest` and the source-list tests | Archive building, file validation or the citation contract changed |
| Finance review | `FinanceReviewEvidenceTest` and affected review cases | Review authorization or publication rules changed |
| Pure front-end helper | Its `composer test:*` suite | Shared serialization, navigation or page behavior changed |
| React, CSS or Vite | Relevant front-end tests plus `npm run check`, `npm run types:check`, `npm run build` | Shared layout, routing, privacy or prop contracts changed |
| Python parser module | Its pytest file through `composer data:finances:test -- tests/<file>.py -n 0` | Readers, number matching, cross-report checks or output changed |
| Migration, shared test setup, dependencies, broad integration | Affected groups, then the full gate | Later application edits invalidate it |

The full suite includes committed-data imports and full-seeder tests and takes several minutes. Keep that coverage; select it when the change needs it.

## What a good test looks like

- **Tests behavior, not code.** It calls a route or class the way real code does and checks the result: status, redirect, Inertia props, database rows.
- **Fast.** No demo seeder, no sleeping, no network. Factories build the few rows needed.
- **Reliable.** Same result every run, in any order.
- **Says what broke.** The name reads as a sentence; one behavior per test.

```php
it('hides sales for a group below the minimum size', function () {
    $min = config('cagayan.privacy.small_group_min');

    $figure = app(PrivacyGuard::class)->figure(total: '900000.00', count: $min - 1, maxSingle: '300000.00');

    expect($figure->state)->toBe('hidden')
        ->and($figure->reason)->toBe('small_group');
});
```

## Where tests go

```
tests/
  Feature/
    Auth/        login, logout, removed starter routes
    Capitol/     workspace pages and actions
    Finances/    import, review, sources, uploads
    Metrics/     one file per metric
    Privacy/     cross-cutting privacy rules
    Public/      public pages, wishes, API, Ask Kita
    Seeder/      seeder requirement checks
    Towns/       town and barangay imports
  Unit/          pure PHP with no database
  Frontend/      Node tests for lib/ helpers
tools/coa/tests/ parser tests
```

Create a folder with its first real test. Name files after the behavior: `WishSubmissionTest.php`, not `WishControllerTest.php`. Create files with `php artisan make:test --pest NameTest`.

## Speed

- **Unit tests for pure logic** in `tests/Unit/`, without the database.
- **Transactions, not migrations.** `RefreshDatabase` migrates once and rolls back each test.
- **Small fixtures.** Never the demo seeder, except in `tests/Feature/Seeder/`.
- **Windows fixture paths.** Give each generated import fixture a fresh directory; move a file aside before replacing it with a directory.
- **Cheap passwords.** `BCRYPT_ROUNDS=4` in `phpunit.xml`.
- **Fakes** for mail, notifications, queues, storage and HTTP.
- **Find slow tests** with `php artisan test --profile`.

## Reliability

| Cause of flaky tests | Do this |
| :- | :- |
| The clock | Freeze it with `$this->travelTo(...)` |
| Random data that matters | Set it explicitly in the factory call |
| Network calls | `Http::preventStrayRequests()` and `Http::fake()` |
| Test order | Each test builds its own data |
| Shared config | Change it inside the test with `config([...])` |
| Thresholds | Build fixtures from `config('cagayan....')`, never a literal `5` |

## Assertions

Assert on structure, not page text.

```php
$this->actingAs($admin)
    ->get(route('capitol.finances.show', [$town, 2024]))
    ->assertOk()
    ->assertInertia(fn (Assert $page) => $page
        ->component('capitol/finances/show/index')
        ->has('report'));
```

- Status: `assertOk()`, `assertNotFound()`, `assertForbidden()`, `assertTooManyRequests()`.
- Props: `assertInertia()` with `where()`, `has()`, `missing()`.
- Database: `assertDatabaseHas()`, `assertDatabaseCount()`.
- Text only when the text is the rule, such as the "Simulated data" label.
- Hidden is never zero: assert the state and reason, and that no value is present.

## Patterns

### Route guards

`CapitolAccessTest` walks every `capitol.*` route and asserts that a guest gets a 404 and each role gets the access in [User Roles](../04-user-roles.md). A new workspace route is covered automatically.

### CSRF in Laravel 13

The CSRF middleware switches itself off in tests. Check instead that every state-changing route is in the `web` middleware group.

### Privacy tests assert absence

Seed a sentinel (a sales amount like `987654321.12`, an owner name like `Sentinel Owner`), call every relevant route, and assert the sentinel appears nowhere in the response.

### Metric tests use hand-built fixtures

A tiny fixture, the hand calculation in a comment, `$this->artisan('metrics:refresh')->assertSuccessful()`, then assert the stored value. Add "not available" and, for sales, "hidden" cases.

### Rate limit tests check behavior

Send the allowed number of requests plus one and expect 429. Do not rebuild Laravel's throttle key.

### Mass assignment

For every store and update route, post a field the user must not control (`role`, `is_simulated`, `record_status`) and assert it did not change.

### Parser tests

`tools/coa/tests/test_evidence.py` and `test_tuguegarao.py` hold values read from the PDFs by hand and are never changed to make a change pass. `test_faults.py` damages real pages and requires the row to stay held.

## Proving a security test works

Before trusting a new security test, break the protection on purpose, run the test, watch it fail, then restore the protection.

## What not to test

- Framework behavior (that `required` rejects empty input).
- The same thing twice at two layers.

## Never

- Delete or weaken a test to make a change pass. If a test looks wrong, raise it.
- Use SQLite.
- Leave `->only()` or `->skip()` in committed tests.
