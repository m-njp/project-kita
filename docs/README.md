# Kita Documentation

Technical documentation for Kita (Cagayan Business). Installation and run commands are in the [Installation Guide](../INSTALLATION.md).

## System Technical Overview

Read in order for a complete picture of the system.

| # | Section | Contents |
| :- | :- | :- |
| 1 | [System Overview](01-system-overview.md) | Purpose, audiences, coverage, real and simulated data |
| 2 | [Technology Stack](02-technology-stack.md) | Languages, frameworks, database and tools, with versions |
| 3 | [System Features](03-features.md) | Implemented modules for the public and the Capitol workspace |
| 4 | [User Roles](04-user-roles.md) | Roles, access matrix, sign-in, sessions, audit |
| 5 | [System Architecture](05-architecture.md) | Component diagram, request flow, metrics pipeline, repository layout |
| 6 | [Database Structure](06-database.md) | ERD, table reference, summary tables, seeders |
| 7 | [System Workflow](07-workflows.md) | COA upload and publication, data entry, business records, wishes, Ask Kita, API, release |
| 8 | [Third-Party Services](08-third-party.md) | External services, packages and licenses, data sources |
| 9 | [Known Limitations](09-known-limitations.md) | Unfinished features, data constraints, hosting status |

## Challenge Deliverables

| Deliverable | Where |
| :- | :- |
| Complete source code | This repository |
| Database files | `database/migrations/` (schema), `database/seeders/` and `data/` (sample and reference data), `database/sql/metrics/` (metric SQL). See [Database Structure](06-database.md#database-files) |
| README and installation guide | [README](../README.md), [Installation Guide](../INSTALLATION.md) |
| System technical overview | [System_Technical_Overview.pdf](System_Technical_Overview.pdf), and sections 1 to 9 above |

## Engineering Reference

Standards developers follow when changing the code.

| Document | Covers |
| :- | :- |
| [Backend Standards](reference/backend.md) | Routes, controllers, Queries, Actions, Services, Data objects, performance, rate limits, Ask Kita |
| [Frontend Standards](reference/frontend.md) | Pages, components, data flow, local selections, maps, charts |
| [Design System](reference/design.md) | Tokens, type, writing rules, layouts and screen patterns |
| [Metrics](reference/metrics.md) | Definition of every number on screen |
| [Privacy Rules](reference/privacy.md) | How business data is protected, rule by rule |
| [Testing](reference/testing.md) | How to choose, write and run tests |
| [Data Sources](reference/data-sources.md) | Every file in `data/`: origin, format, loading |
| [COA Parser](reference/coa-parser.md) | How COA reports become figures; commands, contracts, glossary |
| [Deployment Plan](reference/deployment.md) | The prepared Laravel Cloud setup, postponed |
| [Contributing](reference/contributing.md) | Roles, branches, commits, pull requests, hooks, shared database |
| [Analytics Guide](reference/analytics-guide.md) | Plain-language meaning of every finance line, as shown in the app |

## Continuing Development

For a developer taking the system further:

1. Install and run it with the [Installation Guide](../INSTALLATION.md).
2. Read [Contributing](reference/contributing.md) for branches, commits, pull requests and the Git hooks.
3. Read the standard for the area you change: [Backend](reference/backend.md), [Frontend](reference/frontend.md), [Design](reference/design.md), [Testing](reference/testing.md), and [Privacy Rules](reference/privacy.md) for anything that touches business data.
4. Pick the next work from [Known Limitations](09-known-limitations.md): its Unfinished Features table lists what is defined but not built. Metric definitions and their build status are in [Metrics](reference/metrics.md).
5. Before connecting real business records, obtain them through an official request to the concerned office, then turn simulated data off (`CAGAYAN_SIMULATED=false`).
6. Before going public, follow the steps in [Quick sign-in is for local development only](../INSTALLATION.md#quick-sign-in-is-for-local-development-only) and the [Deployment Plan](reference/deployment.md).

## Assets

| Asset | Location |
| :- | :- |
| Kita logos and identity sheet | [brand/](brand/) and [identity sheet](brand/identity.html) |
| Presentation images | [brand/exports/](brand/exports/) |
| Artwork served by the app | `public/brand/` |
| Fonts and license | `resources/fonts/` |
