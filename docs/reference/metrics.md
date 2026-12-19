# Metric Definitions

Every number on screen has one definition here, one SQL implementation and one test. A definition changes only through a pull request reviewed by two people. Thresholds live in `config/cagayan.php`.

## Status

| Metrics | Status |
| :- | :- |
| M1 (counts), M15, M17, M18, M19, M26 to M28, M31 to M35 | Built |
| M29, M30 | Defined, not displayed (business sales by group) |
| M2 to M14, M16 | Defined and configured, not built ([Known Limitations](../09-known-limitations.md)) |
| M20 to M25 | Retired |

## Building blocks

For an area `a` (a barangay, a town or the province), a business type `t` and a year `y`:

- `Active(a, y)`: businesses whose status in year `y` is `new` or `renewed`.
- `New(a, y)`, `Renewed(a, y)`, `NotRenewed(a, y)`, `Closed(a, y)`: businesses with that status in year `y`.
- `Sales(a, y)`: the sum of declared gross sales of businesses active in `a` in year `y`.
- `Pop(a)`: census population.
- `Y`: the latest data year. `T = Y + 1`: the outlook year.

All of these read from `stats_area_year` (approved records only). A type filter, a size filter or both narrow the same sums.

## Three states every value can be in

They are never shown as zero.

1. **A value.** Shown.
2. **Not available.** The inputs do not exist: a rate with a zero denominator, a change from a year with no data. Shown as "Not available".
3. **Hidden.** A privacy rule suppressed it. Shown as "Hidden to protect individual businesses" ([Privacy Rules](privacy.md)).

## Display rounding

- Counts: whole numbers.
- Rates and shares: percent with one decimal.
- Density: one decimal.
- Specialization: two decimals.
- Money for the workspace: whole pesos with separators, or millions with one decimal on charts. Finance figures keep exact cents.
- Money for the public: business sales as a band only. Government finance figures are public and exact.

## M1. Net growth

- Number: `New(a, Y) - NotRenewed(a, Y) - Closed(a, Y)`
- Percent: that number divided by `Active(a, Y - 1)`
- Not available when `Active(a, Y - 1)` is zero.

## M2. Business density

- `Active(a, Y) / Pop(a) * 1000`
- Read as registered active businesses per 1,000 residents.

## M3. Total declared sales

- `Sales(a, Y)`
- On-screen note: it measures declared business activity, not the income of residents or of the barangay government.
- Always passes through the privacy guard.

## M4. Sales per business and share of total

- Sales per business: `Sales(a, Y) / Active(a, Y)`
- Share of total: `Sales(a, Y) / Sales(parent of a, Y)`
- Both are hidden whenever `Sales(a, Y)` is hidden.

## M5. Rank and rank change

- Rank areas of the same level by the chosen measure, highest first. Ties share a rank and the next rank is skipped (1, 2, 2, 4).
- Rank change: `rank in Y - 1` minus `rank in Y`. Positive means the area moved up.
- When ranking by sales, areas with a hidden figure are listed unranked at the end.

## M6. Dominant type

- By count: the type with the largest `Active(a, t, Y)`.
- By sales: the type with the largest `Sales(a, t, Y)`, among types whose figure is not hidden.
- Ties: show all tied types.

## M7. Concentration

- By count: the dominant type's `Active` divided by the area's `Active`.
- By sales: the dominant type's `Sales` divided by the area's `Sales`. Hidden when either figure is hidden.
- On-screen note: a high value means the area depends on one kind of business.

## M8. Specialization

- `(Active(b, t, Y) / Active(b, Y)) / (Active(city, t, Y) / Active(city, Y))`
- Above 1 means the barangay has more of that type than is typical for the city.
- Shown only for types with at least 3 active businesses in the barangay, because smaller counts swing wildly. The minimum is in config.

## M9. Renewal rate

- `Renewed(a, y) / Active(a, y - 1)`
- Not available when `Active(a, y - 1)` is zero.

## M10. Survival rate

By business type, city wide. For the cohort of businesses with status `new` in year `c`:

- One-year survival: those with status `renewed` in `c + 1`, divided by the cohort size.
- Two-year survival: those with status `renewed` in both `c + 1` and `c + 2`, divided by the cohort size.
- The most recent one-year figure uses cohort `Y - 1`. The most recent two-year figure uses cohort `Y - 2`.
- Show the cohort size beside every rate. Not available when the cohort is empty.

## M11. Outlook, businesses

For barangay `b`, projecting year `T` from data up to year `Y`.

Step 1, renewal rates by type, city wide:

- `r(t, y) = Renewed(city, t, y) / Active(city, t, y - 1)`
- `r_mid(t)`: the average of `r(t, y)` over the three most recent years. Two years if only two exist.
- `r_low(t)` and `r_high(t)`: the lowest and highest `r(t, y)` over all past years.
- If a type has no usable rate, use the all-types city rate.

Step 2, businesses kept:

- `Kept_mid(b) = sum over t of Active(b, t, Y) * r_mid(t)`, and the same with `r_low` and `r_high`.

Step 3, expected new registrations:

- `n_mid(b)`: the average of `New(b, y)` over the three most recent years.
- `n_low(b)` and `n_high(b)`: the lowest and highest of those three years.

Step 4, the projection:

- `businesses_mid = round(Kept_mid + n_mid)`, and the same for low and high.

One sentence for the pitch: "We take this year's businesses, apply how often each type renewed in past years, and add the usual number of new registrations."

## M12. Outlook, sales

- `s(t, y) = Sales(city, t, y) / Active(city, t, y)`: average declared sales per business of type `t`.
- `g(t)`: the average yearly growth of `s(t, y)` over the three most recent year pairs.
- `P_mid(b, t)`: projected businesses of type `t`, which is `Active(b, t, Y) * r_mid(t)` plus the average of `New(b, t, y)` over the three most recent years.
- `sales_mid(b) = sum over t of P_mid(b, t) * s(t, Y) * (1 + g(t))`
- `sales_low = sales_mid * businesses_low / businesses_mid`, and the same for high. The sales range follows the business range.
- Hidden whenever the barangay's current sales figure is hidden.

## M13. Backtest error

The same method, run as if standing in an earlier year, compared with what actually happened.

- Run M11 and M12 for every target year that already has real figures and at least two earlier years of rates.
- For one barangay: the average over those target years of `abs(projected - actual) / actual`, skipping years where the actual is zero.
- For the city headline: `sum of abs(projected - actual)` divided by `sum of actual`, across all barangays and target years. This keeps tiny barangays from dominating the figure.
- Also report how often the actual value fell inside the low to high range.
- Shown beside every projection, in words: "Tested on 4 past years: off by X percent on average."
- On simulated data this shows that the method runs, not that it is accurate. Say so on screen.

## M14. Early warning

Raised for a barangay, or for a business type city wide, when either holds:

- Non-renewals rose two years in a row: `NotRenewed(Y - 2) < NotRenewed(Y - 1) < NotRenewed(Y)`, and `NotRenewed(Y)` is at least 3. The minimum is in config and stops flags on tiny counts.
- The outlook points down: `businesses_high(T) < Active(Y)`.

Each flag states which condition raised it.

## M15. Public sales band

- Take the area's total declared sales after the privacy guard.
- If hidden, the public sees the hidden message, not a band.
- Otherwise show the band that contains the total. Band edges are `privacy.sales_bands` in config.

## M16. Peer group and below peer average

- Peer group: barangays in the same town with the same urban or rural class.
- Peer median: the median density (M2) of the group.
- A barangay is "below peer average" when its density is lower than the peer median by more than the margin: `density < median * (1 - margin)`. The margin is `peer.margin` in config.
- Wording on screen is always "below peer average". Never "underperforming".

## M17. Wish count

- The number of wishes for a business type in a town.
- Shown beside `Active(town, t, Y)`, the number of such businesses already registered there.
- Meaning: expressed interest by voluntary respondents, not measured demand.

## Town figures (home page map)

Published figures, separate from business records. Home and the Capitol Dashboard maps read `stats_finance_year` for Income, Expenses and Net Income (M19).

- **Latest:** the newest fiscal year with a verified Income and Expenses pair for at least one LGU. Fiscal years are never mixed, and no older figure stands in for a missing one.
- **Year:** verified fiscal years, newest first. A missing figure reads Not available, never zero.
- **Population:** the latest verified `town_facts` census figure, shown only in Latest.
- **All towns:** totals are Sum of Reporting Towns (M27), with coverage per measure. They are not the provincial government's accounts.
- **Publication:** imports and review batches rebuild finance statistics in their transaction; a failed refresh rolls back the publication. Pending or rejected figures stay withheld.

### M18. Map shade

- The finance map shades LGUs by Income for the selected fiscal year, in `towns.shades` equal-count groups (`ntile`) computed in SQL over LGUs with a value. Ties break by PSGC code. LGUs without a value have no shade. Zero and negative values are valid.
- The census explorer shades places with a population into `towns.shades` equal-count groups, lowest first. Shades are prepared when the dataset is built, not in the browser.
- Every dot is the same size; the shade sets the color from `--map-1` to `--map-5`.
- A shade is a numeric scale, not a rating.

## Government Finances

Government finance figures describe the reporting local government, not private business sales and not GDP. Income, expenses, cash outflows and obligations are not interchangeable; each line names its source and basis. Audit opinions, audit findings and project lists are not stored.

### Sources and Years

- **Source:** the Financial Highlights table of the COA Executive Summary, for all 29 LGUs.
- **Fiscal years:** 2014 to 2025 are published where verified. A report also prints the year before, so the review screens reach 2013.
- **A year without its report** waits for it. No budget or partial-year figure stands in.
- **Basis:** accrual actual, unless marked as a final budget.
- **Precision:** exact cents in storage.

### Observation States

Every finance and business observation has one state. When it is not shown, it has a reason. "Not available" and "Hidden" are never shown as `0`.

| State | Meaning | Shown as |
| :- | :- | :- |
| `shown` | Verified | The value |
| `not_published` | COA published no report for that LGU and year | N/A, reason in the tooltip |
| `not_reported` | The report exists but does not print the line | N/A, reason in the tooltip |
| `not_collected` | No document for that LGU and year is loaded | N/A, reason in the tooltip |
| `pending_review` | Extracted or entered, not yet verified | Withheld everywhere except the Capitol review screens; N/A with "Awaiting sign-off" elsewhere |
| `hidden` | Business privacy guard, P2 to P6 | Hidden, with the reason |

### M19. Income, Expenses, Net Income

Always under the Government Finances heading, or labeled "Government Income" where no heading surrounds them (map legends), so they are never read as business income.

| Measure | Code | Definition |
| :- | :- | :- |
| Income | `performance.revenue` | Total government income for the year, including the share of national taxes. Printed as "Income", "Total Income" or "Total Revenues" |
| Expenses | `performance.expenses` | Total expenses, including non-cash expenses and transfers to other entities. Not cash disbursements or obligations |
| Net Income | `performance.surplus` (derived) | Income minus Expenses, computed in SQL. The printed Net Income is read only to check the report's arithmetic |

- **Display:** a negative amount reads in accounting parentheses, (₱6,542,951.65), with no arrow and no color.
- **Variants:** when a source label states another definition, the figure carries a `definition_variant`, such as "Includes Subsidy from Other Funds".

### M35. Financial Condition and Budget Execution Lines

Each is the amount the Financial Highlights table prints; nothing is computed.

| Line | Code | Group | Printed as |
| :- | :- | :- | :- |
| Assets | `position.assets` | Financial Condition | "Assets", "Total Assets" |
| Liabilities | `position.liabilities` | Financial Condition | "Liabilities", "Total Liabilities" |
| Government Equity | `position.equity` | Financial Condition | "Government Equity", "Net Assets/ Equity" |
| Current Appropriations | `budget.appropriations_current` | Budget Execution | "Appropriations – Current" |
| Current Allotments | `budget.allotments_current` | Budget Execution | "Allotments – Current" |
| Continuing Allotments | `budget.allotments_continuing` | Budget Execution | "Allotments – Continuing" |
| Current Obligations | `budget.obligations_current` | Budget Execution | "Obligations – Current" |
| Continuing Obligations | `budget.obligations_continuing` | Budget Execution | "Obligations – Continuing" |

- **Coverage:** every LGU. A line absent from its report reads N/A with the reason `not_reported`.
- **Check:** Assets equals Liabilities plus Government Equity to the centavo; any difference is a finding.
- **Not stored:** Continuing Appropriations.
- **Meaning:** Appropriations are the budget passed by ordinance; Allotments release it to offices; Obligations are commitments charged against allotments, not cash paid. Current lines belong to the year's budget; Continuing lines to unused earlier budget still available.

### M26. Year-over-Year Change

- **When computed:** only for consecutive fiscal years where both values are shown and share the same `definition_variant`.
- **Absolute change:** current value minus prior value.
- **Percent change:** absolute change ÷ the absolute value of the prior value × 100, to one decimal; none when the prior value is zero. Dividing by the size keeps the sign of the percent equal to the sign of the change: a loss deepening from (₱10 million) to (₱20 million) is -100.0 percent.
- **Missing years:** never bridged, imputed or carried forward.
- **Restated years:** use the restated figure; the tooltip says it was restated, and the earlier figure stays in the Capitol history.
- **No rating:** an increase is not automatically an improvement.
- **Change over a named span (Ask Kita):** when a question names two fiscal years, the change is the later value minus the earlier, and the percent is that change ÷ the size of the earlier value × 100. Computed in SQL for a single LGU only when both years are shown and share the same variant; never for the Sum of Reporting Towns.
- **Arithmetic in Ask Kita answers:** the model may state a difference, sum, percent change, share, ratio or average worked from the verified figures it was given. `AskNumberCheck` accepts such a number only when it derives from those figures at the precision written; otherwise the answer is replaced by the SQL figures. Worked figures are never stored or shown in tables.
- **Dashboard rank:** Government Income by Municipality ranks verified Income for the selected year. Equal figures share a place and the next place skips. Rank change is last year's place minus this year's.

### M27. Sum of Reporting Towns

- **Label:** a total across LGUs for one line and year is always "Sum of Reporting Towns", never provincial government finances.
- **Coverage:** always stated, for example "13 of 29 towns".
- **Year-over-year change:** only over the LGUs reported in both years, with that matched count stated.
- **Comparing LGUs:** use the median of the reporting LGUs. Missing LGUs are listed last and unranked.

### M28. Businesses by Industry or Business Category

- **Counts:** Active, New and Closed businesses per year, by the `business_years` status rules.
- **Grouping:** by the Business Type's PSIC industry, or by its Business Category.
- A business has one type and a type has one category, so category counts add up to the town total. Industry and category counts are separate breakdowns, never added together.

### M29. Declared Sales by Industry or Business Category

Defined, not displayed.

- **Value:** M3 for the group's businesses in a year.
- **Privacy guard:** P2 and P3 on each group, P4 across the breakdown, P6 for derived change and share, P7 bands for the public. Business Category sales are bands for every audience, because a category crosses industries.

### M30. Industry Share of Town

Defined, not displayed.

- **Count share:** the industry's active businesses ÷ the town's × 100.
- **Sales share:** the industry's declared sales ÷ the town's × 100; hidden whenever either figure is hidden.

### M31. Business Year-over-Year Change

M26 applied to M28 (and M29 when displayed). A change derived from a hidden figure is hidden.

### M32. Permit Status

From the business's latest `business_permits.valid_until`: Expired when before today, Expiring when within `cagayan.registry.permit_expiring_days`, otherwise Valid. No permit row is No Permit on File. Computed in SQL. A label on the record, not a notification.

### M33. Renewal Streak

The number of consecutive years with status new or renewed that end in the latest data year (`cagayan.data.latest_year`). A non-renewal or closure ends it; a business not active in the latest year has 0. Counted from `cagayan.data.first_year`. Computed in SQL (`App\Services\RenewalStreak`). Shown as a flame and the number when more than one year.

### M34. Operating Milestone

The highest value in `cagayan.registry.milestones` that is at most the latest data year minus the year established. Null below the first milestone or when the business is not active in the latest year. Counts years since establishment, not renewals. Computed in SQL (`App\Services\OperatingMilestone`). Approved records only.

### Retired Measures

Their codes may still exist in `finance_lines` with `displayed` false. They are not extracted, entered or shown.

| Metric | Was | Why retired |
| :- | :- | :- |
| M20 Budget Utilization | Current Obligations ÷ Current Appropriations | The standard obligation rate divides by allotments; the amounts stay in Budget Execution |
| M21 Revenue Sources | Tax Revenue, Share from National Collections, Service and Business Income from the statement workbooks | Workbooks are no longer read |
| M22 Business Taxes and Fees | General Fund business tax, permit fees, market operations, real property tax from the annex workbooks | Uneven coverage; workbooks are no longer read |
| M23 Budget and Actual Amounts | 20% Development Fund and Economic Services from the budget comparison statement | Its development fund cannot be reconciled with the Executive Summary's |
| M24 Spending by Sector | Sector spending | Headings too inconsistent across LGUs |
| M25 Per Capita | Income and Expenses per resident | Withdrawn |

## Config values

All thresholds live in `config/cagayan.php`, never in code or SQL literals.

| Key | Value |
| :- | :- |
| `privacy.small_group_min` | 5 |
| `privacy.dominance_max_share` | 0.70 |
| `privacy.sales_bands` | Lower edges of the public sales bands, in pesos |
| `peer.margin` | 0.20 |
| `outlook.lookback_years` | 3 |
| `early_warning.min_non_renewals` | 3 |
| `specialization.min_type_count` | 3 |
| `data.first_year`, `data.latest_year` | Business data years |
| `registry.milestones` | 5, 10, 20 |
| `towns.shades` | 5 |

## How each metric is tested

One Pest test per metric, in `tests/Feature/Metrics/`.

1. Build a tiny fixture by hand: two or three barangays, a handful of businesses, two to four years.
2. Work out the expected value by hand and write the working in a comment above the assertion.
3. Run `metrics:refresh`, then assert the stored value.
4. Add a "not available" case and, for anything involving sales, a "hidden" case.

Never test a metric against the seeded demo data.
