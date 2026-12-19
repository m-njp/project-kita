# Known Limitations

What is not built, what is incomplete, and the constraints a reader of the data must know.

## Unfinished Features

| Feature | State |
| :- | :- |
| Business metrics beyond counts | Defined in [Metrics](reference/metrics.md) and configured in `config/cagayan.php`, not built: business density (M2), sales and sales per business on screen (M3, M4), rankings by business measures (M5), dominant type and concentration (M6, M7), specialization (M8), renewal and survival rates (M9, M10), outlook and backtest (M11 to M13), early warning (M14) and peer comparison (M16). Their summary tables (`stats_type_cohort`, `stats_outlook`) do not exist |
| Barangay profile and comparison | Not built. Business data is shown per LGU, Business Category and industry |
| CSV and PDF exports | Not built. Exports must use the same guarded Data objects as the screens |
| Start-a-business guide | Not built. Checklist items need an official source and a verification date from a team member before they can be shown |
| Account administration | Kept outside the application interface by design. For this prototype, user accounts are maintained centrally on the server by the system's maintainers: roles and the LGU assignments of Staff (`municipality_user`) are set with `php artisan workspace:role` rather than a management screen |
| Account recovery | Accounts sign in with a password. Password reset, email verification and two-factor sign-in are reserved for a later stage |
| Progressive Web App | Not built: no manifest, service worker or offline page |
| Other municipalities' business records | The schema supports every LGU; only Tuguegarao City is connected |

## Data Constraints

- **Business data is simulated.** Access to business data was a limitation for the developers. Real business records, and the documents filed with them, can only be obtained through an official request to, or a survey of, the concerned office and businesses. The business records in the demonstration, including every business name, location, placement on the map and industry, are therefore simulated data (`CAGAYAN_SIMULATED=true`), and the document upload on a business record is a placeholder that demonstrates the workflow.
- **Government finances are fully sourced.** All finance figures, without exception, come from the audited [COA Annual Audit Reports](https://www.coa.gov.ph/reports/annual-audit-reports/aar-local-government-units/) of the LGUs, extracted and read by the parser before being reviewed and published.
- **Registered businesses only.** Business counts cover registered businesses; the informal sector is not covered.
- **Declared sales are not income.** When business sales are used, they measure declared business activity, not the income of residents or a barangay government, and businesses often under-declare.
- **Government finances are transcriptions.** A verified figure equals what the COA report prints. Many reports carry qualified audit opinions; verification does not certify the accounts.
- **Gaps in the finance trends are expected.** The parser does not approve every figure automatically: it identifies figures that need human verification and holds them before they are published, so that no unverified figure reaches the public and misinformation is avoided. A year or line still awaiting review appears as a gap in a chart or as N/A in a table until a person signs it off. Some LGU and year combinations also have no published report, or a report without a given line; those read N/A with the reason.
- **Restatements.** When a later report restates a year, the later amount is published and the earlier one stays in the Capitol history.
- **Population.** Barangay population is from the 2024 census. Barangay urban or rural class is not entered yet, so peer groups are empty.
- **Boundaries.** Shapes are simplified (5 to 20 points per barangay) and follow the PSGC as of late 2023. They are for shaded maps, not surveying. The terms for the underlying NAMRIA boundaries are not confirmed.
- **Business Types.** The PSIC section of each seeded Business Type is not yet verified against the PSA classification.
- **Wishes.** Counts show voluntary interest, not measured demand. The Tuguegarao City wishes on Economy are sample data.

## COA Parser Constraints

- **Human review is always required.** The parser was first built to enter COA figures automatically. It has since become a cross-checking tool: it compares each report with the neighbouring reports that print the same figures, classifies every disagreement, and holds anything it cannot prove for a person. It is built for precision, but it does not replace people. A person in the loop is still required: figures the parser cannot prove stay Pending, and a figure published on the automatic checks alone is marked as such and still waits for a person to confirm it.
- Reads only Executive Summaries, and only their text layer. A scanned PDF with no text is refused; there is no OCR.
- Statement workbooks are kept as downloadable originals and are not read.
- The confidence score summarizes the parser's checks; it is not a probability that the figures are right. A person still verifies every figure.
- Figures placed by position on the page always wait for a person.

## Ask Kita Constraints

- Answers questions in English, Filipino and Taglish. Ilocano is not tested. Closing offer questions are in English.
- Covers government finances, business counts (only while simulated records are on) and how to use Kita. It does not answer about population, boundaries or single businesses.
- Depends on Groq and Upstash. Without them it falls back to verified figures, word matching and the browser voice. A daily cap limits Groq calls.
- Voice needs a browser that can record and an HTTPS page.

## Hosting Status

The system was planned for deployment on Laravel Cloud. Deployment was postponed due to the time constraints of the competition, and the system currently runs on developer machines with its database in Docker.

## Test Suite

- Some starter-kit tests still use the class style instead of Pest functions.
- The full suite includes committed-data imports and full-seeder tests and takes several minutes.
