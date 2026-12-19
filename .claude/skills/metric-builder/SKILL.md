---
name: metric-builder
description: Build one metric from docs/reference/metrics.md in SQL, wired into metrics:refresh, test first with a hand-built fixture.
argument-hint: "[metric id, e.g. M1]"
arguments: [metric]
disable-model-invocation: true
---

# Build Metric $metric

Every number on screen has one definition, one SQL implementation and one test. The definition is fixed; the code follows it.

## Read First

1. `docs/reference/metrics.md`: "Building blocks", "Three states every value can be in", the entry for $metric, "Config values", "How each metric is tested".
2. `docs/06-database.md`: "Summary tables" and the `business_years` status rules.
3. `docs/reference/privacy.md` when $metric involves sales.
4. `app/Console/Commands/RefreshMetricsCommand.php` and what is already in `database/sql/metrics/`.

## Steps

1. **Be on `feat/<metric-id>-<short-name>`** (AGENTS.md, "Start Every Session", step 2), for example `feat/m1-net-growth`.
2. **Check the definition.** Anything ambiguous (a denominator, a tie, a year boundary, a missing case): stop and ask. Defaults written in `metrics.md` are settled; use them as written.
3. **Check what it needs.** Most metrics read `stats_area_year`. When it or the raw tables are missing, stop and name the skill that runs first (`/db-change`, or `/metric-builder M1`, which creates `stats_area_year`).
4. **Write the test first** in `tests/Feature/Metrics/`, named after the metric (`NetGrowthTest.php`):
   - a tiny hand-built fixture: two or three barangays, a handful of businesses, two to four years, and no demo seeder
   - above each assertion, a short comment with the hand calculation, so a reviewer can check the arithmetic without running anything
   - `$this->artisan('metrics:refresh')->assertSuccessful()`, then assert the stored value
   - one "not available" case (for example a zero denominator) that comes back as not available, not `0`
   - for sales, one "hidden" case
   Watch it fail.
5. **Implement in SQL** in `database/sql/metrics/<summary_table>.sql`, one file per summary table. A file rebuilds its whole table, so a refresh is always complete. Keep the SQL plain and readable: a judge may be shown it.
6. **Wire it into `metrics:refresh`:** files run in dependency order (`stats_area_year` first) inside one transaction, so a failed refresh leaves every table as it was.
7. **Thresholds come from config** as bindings, for everything listed in "Config values".
8. **Sales stay protected.** Only this SQL reads `declared_gross_sales`. Store totals plus `declared_sales_max_single` where the guard needs it; hiding happens in the guard when the figure is read.
9. **Run** `php artisan test --compact tests/Feature/Metrics/`, then `composer db:reset` to prove the refresh runs on the demo data.
10. **Update the docs:** $metric to built in the `metrics.md` status table, and off the list in `docs/09-known-limitations.md`.

When the definition looks wrong, stop and raise it: `metrics.md` changes only through a pull request with two reviewers, never to match the code.

## Done When

The metric test, its "not available" test and (for sales) its "hidden" test pass with hand calculations in comments, `metrics:refresh` fills the table on the demo data, and the docs show $metric as built. Then suggest `/commit`.
