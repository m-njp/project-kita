# System Overview

Kita (repository name: Cagayan Business) is a map-based web platform for the Provincial Government of Cagayan (PGC). It brings together three kinds of public information that live in separate offices today:

| Information | Owner | Where it comes from |
| :- | :- | :- |
| Local government finances | Commission on Audit (COA) | Executive Summaries of the COA Annual Audit Reports |
| Population and boundaries | Philippine Statistics Authority (PSA), NAMRIA | Census tables and PSGC boundary files |
| Registered businesses | Each city or municipality | Business permit records |

## Purpose

- **Capitol personnel** need one view of business activity and local government finances across the province's 29 local government units (LGUs): 28 municipalities and Tuguegarao City.
- **Residents and aspiring business owners** need to see what exists in their town, follow how their local government earns and spends, and tell the Capitol which businesses their area lacks.

## Audiences

| Audience | Access | What they do |
| :- | :- | :- |
| Public | No login | Explore the province map, read audited local government finances with a link to each source page, browse registered businesses, submit business wishes, ask questions through Ask Kita, read the public API |
| Capitol workspace | Login with one of three roles | Enter and review population, finance figures and business records; see rankings and trends; read community wishes and audit logs |

Roles and their access are in [User Roles](04-user-roles.md).

## Coverage

| Data | Coverage |
| :- | :- |
| Province map | 29 LGUs, 820 barangays |
| Government finances | COA Executive Summaries for all 29 LGUs, fiscal years 2014 to 2025 (348 reports) |
| Population | 2024 census for all 29 LGUs and 820 barangays (public map); Tuguegarao City barangays in the database |
| Business records | Tuguegarao City's 49 barangays. The schema supports every LGU |

## Real and Simulated Data

- Boundaries and population are real, each with its source.
- All government finance figures, without exception, come from the audited [COA Annual Audit Reports](https://www.coa.gov.ph/reports/annual-audit-reports/aar-local-government-units/) of the LGUs, extracted and read from their Executive Summaries by the parser.
- Business records are simulated for the demonstration: every business name, location, placement on the map and industry. The developers had no access to an official business registry ([Known Limitations](09-known-limitations.md#data-constraints)). The simulated set loads when `CAGAYAN_SIMULATED=true`, and every screen and export that shows it carries a "Simulated data" label.
- The system is built to hold real business records entered through the Capitol workspace once official data is obtained.
- The community wishes shown on the public Economy page for Tuguegarao City are sample data and are labeled "Sample Data".

## What the Figures Mean

- Government finance figures describe the reporting local government (its income, expenses, assets and budget), not private business sales and not the economy of a place.
- Every figure stays at its source's geographic level. A provincial figure is never shown as a town's, and town figures added together are labeled "Sum of Reporting Towns", never provincial government finances.
- No figure is turned into a score or a good or bad rating. Rankings order published values only.
- A finance figure is published only after it is verified: signed off by a person who did not enter it, or corroborated by two COA reports that print the same amount.
- A gap in a trend or N/A in a table is deliberate. The parser marks figures that need human verification and holds them until a person signs them off, so no unverified figure is published ([Known Limitations](09-known-limitations.md#data-constraints)).

## Design Principles

1. **Privacy on the server.** No single business's sales leaves the server. Owner details are limited to authorized personnel, and every view of a full business record is logged. See [Privacy Rules](reference/privacy.md).
2. **One definition per number.** Every figure on screen is defined in [Metrics](reference/metrics.md) and computed in SQL.
3. **Sources travel with figures.** Every published finance figure links to the page of the COA report it was read from.
4. **Missing is not zero.** A figure that does not exist reads "Not available" or "N/A", never `0`.
