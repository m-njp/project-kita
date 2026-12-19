---
name: db-change
description: Change the schema with a new migration, and update the model, enums, factory, seeder and docs/06-database.md in the same change.
argument-hint: "[description of the schema change]"
disable-model-invocation: true
---

# Database Change

The change to make: $ARGUMENTS

`docs/06-database.md` is the schema of record. The migration and that document change together, or the next session builds on a wrong picture.

## Read First

1. `docs/06-database.md`: "Schema rules", "Visibility classes", the tables involved, "Seeder requirements".
2. `docs/reference/privacy.md`, "Field classes", when the change touches `businesses`, `business_years`, `wishes` or `record_view_logs`.
3. `database/migrations/`, for what already exists.

## Steps

1. **Be on a work branch** (AGENTS.md, "Start Every Session", step 2): `feat/<id>-<short-name>` or `chore/<short-name>`.
2. **Restate the change** as tables and columns with types, keys and indexes. Where it differs from `database.md`, say exactly how and ask before going ahead: a schema that drifts from the doc is how privacy fields leak.
3. **Write a new migration:** `php artisan make:migration <name> --no-interaction`. A migration merged to `staging` stays as it is (check with `git log origin/staging -- database/migrations/<file>`). One migration may create several related tables.
4. **Apply the schema rules** in `.claude/rules/database.md`: not null unless "unknown" is a real state, `constrained()` foreign keys, unique constraints for business rules, the column types, geometry with `spatialIndex()`, and an index for every foreign key and frequent `where`, `join` or `order by`.
5. **Update everything that depends on it, together:**
   - the model: `#[Fillable]`, `#[Hidden]` (the sales column and every never-displayed field), `casts()` with enums and `'decimal:2'`, relationships with return types
   - one backed enum per enum column in `app/Enums/`
   - the factory, with the states the tests need
   - the seeder, when the table is seeded
6. **Update `docs/06-database.md`** to match the migration exactly.
7. **Prove it:** `composer db:reset`, then the tests that touch the changed tables (`docs/reference/testing.md`, "Choose Checks From the Change").
8. **Name the affected summary tables** (the `stats_` tables built in `database/sql/metrics/`) and the metrics that may need a `/metric-builder` follow-up.

## Done When

A new migration exists; the model, enums, factory and seeder match it; `database.md` matches it; `composer db:reset` and the targeted tests pass; and the person knows which summary tables and metrics are affected. Then suggest `/commit`.
