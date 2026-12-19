# Technology Stack

Versions are the installed versions in `composer.lock`, `package-lock.json`, `tools/coa/requirements.txt` and the Docker image. When a package is added, removed or upgraded, update this page and [Third-Party Services](08-third-party.md) in the same pull request.

## Languages

| Language | Version | Used for |
| :- | :- | :- |
| PHP | 8.3 (8.3.36 or a newer 8.3 patch) | Application server |
| TypeScript | 5.9.3 | Front end |
| SQL (PostgreSQL) | 17 | Schema, metrics, spatial queries |
| Python | 3.13 | COA report parser (`tools/coa/`) |

## Back End

| Component | Version | Role |
| :- | :- | :- |
| Laravel | 13.34.0 | Web framework: routing, validation, queues, ORM |
| Inertia.js (Laravel adapter) | 3.5.1 | Renders React pages from Laravel controllers without a separate API |
| Laravel Fortify | 1.40.0 | Login and logout (registration and password reset are off) |
| Laravel Wayfinder | 0.1.21 | Generates typed TypeScript functions for routes and controller actions |

## Front End

| Component | Version | Role |
| :- | :- | :- |
| React | 19.3.1 | User interface, with the React Compiler on |
| Inertia.js (React adapter) | 3.9.1 | Page props, navigation, forms |
| Tailwind CSS | 4.3.3 | Styling, driven by design tokens in `resources/css/app.css` |
| shadcn/ui on Radix UI | Radix Dialog 1.3.1 and siblings | Accessible primitives in `resources/js/components/ui/` |
| Vite+ (`vp`) | 1.4.0 | Build tool, dev server, formatter and linter (Vite core through `@voidzero-dev/vite-plus-core`) |
| MapLibre GL JS | 6.15.0 | Interactive maps in the Capitol workspace and business pages |
| react-map-gl | 8.1.3 | React bindings for MapLibre |
| Recharts | 3.10.1 | Charts |
| @visx/wordcloud | 4.0.0 | Business wish word cloud |
| @xyflow/react | 12.12.1 | Data Entry workflow diagram |
| Lucide | 0.475.0 | Icons |
| Geist and Geist Mono | bundled in `resources/fonts/` | Typefaces (SIL Open Font License) |

## Database

| Component | Version | Role |
| :- | :- | :- |
| PostgreSQL | 17 | Primary database |
| PostGIS | 3.5 | Boundaries, business locations, spatial checks |
| pgvector | from the PostgreSQL 17 package | Installed for parity with the planned hosting database. No table uses it |

Local and CI databases run from the `postgis/postgis:17-3.5` image, extended with pgvector in `docker/db/Dockerfile`.

## COA Parser

| Package | Version | Role |
| :- | :- | :- |
| pdfplumber | 0.11.10 | First PDF reader |
| pypdfium2 (PDFium) | 5.14.0 | Second, independent PDF reader |
| pdfminer.six | 20260107 | Text layer used by pdfplumber |
| openpyxl | 3.1.5 | Workbook checks during source collection (development only) |
| pytest, pytest-xdist | 9.1.1, 3.8.0 | Parser tests (development only) |
| ruff | 0.17.6 | Python format and lint (development only) |

## Quality and Tooling

| Tool | Version | Role |
| :- | :- | :- |
| Pest | 4.7.8 | PHP tests, run on PostGIS |
| Paratest | 7.20.0 | Parallel test workers |
| Larastan (PHPStan) | 3.12.2 | PHP static analysis |
| Laravel Pint | 1.32.1 | PHP formatting |
| Node test runner | Node 22 | Front end helper tests in `tests/Frontend/` |
| Git hooks | `.githooks/` | Checks on commit and push |
| GitHub Actions | `.github/workflows/ci.yml` | CI on every pull request |

## Runtime and Hosting

| Environment | Runs |
| :- | :- |
| Developer laptop | PHP and Node on the machine, PostgreSQL in Docker (`compose.yaml`) |
| CI | GitHub Actions with a PostGIS service container on the same image |
| Hosting | Not deployed. Laravel Cloud was planned and postponed due to the time constraints of the competition ([Deployment Plan](reference/deployment.md)) |

Node 22 is the CI version. Local machines use Node 22 or newer.
