# Third-Party Services

External services, libraries and data sources the system depends on. A new package needs the project owner's approval and a row on this page in the same pull request. The pre-commit hook warns when a dependency file changes.

## External Services

| Service | Used for | Called from | Configuration | Without it |
| :- | :- | :- | :- | :- |
| Groq API | Ask Kita: answers (`openai/gpt-oss-120b`, fallback `openai/gpt-oss-20b`), speech to text (`whisper-large-v3-turbo`), spoken answers (`canopylabs/orpheus-v1-english`, voice `autumn`) | Server: `GroqChat`, `GroqSpeech` | `GROQ_API_KEY`; models in `config/cagayan.php` under `ask` | Ask Kita answers with verified figures and knowledge text only; the browser's own voice reads answers |
| Upstash Vector | Ask Kita knowledge search (hosted embeddings) | Server: `UpstashVector`; filled by `php artisan ask:index` | `UPSTASH_VECTOR_REST_URL`, `UPSTASH_VECTOR_REST_TOKEN`, `ASK_NAMESPACE` | Knowledge is matched by words in PHP |
| OpenFreeMap | Basemap tiles (`positron` style) under MapLibre maps | Browser | None (no key, no account) | Maps draw on a plain background; boundaries and data still show |
| GitHub and GitHub Actions | Repository, pull requests, CI | | `.github/workflows/ci.yml` | |

Ask Kita sends Groq and Upstash only public text: the question, knowledge entries and verified government figures. It never sends business records, sales, owner or contact fields, a single wish, or account data ([Privacy Rules](reference/privacy.md#p16-ask-kita-sends-public-text-only)). Every Groq call counts against a daily cap (`cagayan.ask.daily_cap`), and `ASK_ENABLED=false` switches the feature off.

No other runtime call leaves the server or the browser. Map shapes, fonts and figures are served by the application itself.

### Service Restrictions

| Service | Restriction | How the system stays within it |
| :- | :- | :- |
| Groq (free tier) | 1,000 requests a day for `openai/gpt-oss-120b`; 8,000 tokens per minute | `cagayan.ask.daily_cap` (900) stops calls below the daily limit; `cagayan.ask.max_input_tokens` (4,500) keeps each request below the token limit |
| Groq and Upstash keys | Personal free-tier keys tied to the account that created them | Not transferable with the repository. Each developer or host creates its own keys ([Installation Guide](../INSTALLATION.md#ask-kita-keys-groq-and-upstash)) |
| OpenFreeMap | Public tile service with no key and no service agreement | The maps still draw boundaries and data when tiles do not load |
| NAMRIA boundaries | Terms for the underlying boundaries not confirmed | Listed under [Known Limitations](09-known-limitations.md#data-constraints) |

## PHP Packages

| Package | Version | License | Purpose |
| :- | :- | :- | :- |
| laravel/framework | 13.34.0 | MIT | Web framework |
| inertiajs/inertia-laravel | 3.5.1 | MIT | Server side of Inertia |
| laravel/fortify | 1.40.0 | MIT | Login and logout |
| laravel/wayfinder | 0.1.21 | MIT | Typed route functions for TypeScript |
| laravel/tinker | 3.0.2 | MIT | Console |
| laravel/chisel | 0.1.1 | MIT | Starter kit tooling |
| pestphp/pest (development) | 4.7.8 | MIT | Tests |
| brianium/paratest (development) | 7.20.0 | MIT | Parallel tests |
| larastan/larastan (development) | 3.12.2 | MIT | Static analysis |
| laravel/pint (development) | 1.32.1 | MIT | PHP formatting |
| laravel/boost (development) | 2.10.1 | MIT | Version-matched framework documentation for development tools |
| laravel/pail, laravel/sail (development) | 1.2.7, 1.68.0 | MIT | Log tailing; optional Docker runtime |
| fakerphp/faker, mockery/mockery (development) | | MIT, BSD-3-Clause | Test data and mocks |

## JavaScript Packages

| Package | Version | License | Purpose |
| :- | :- | :- | :- |
| react, react-dom | 19.3.1 | MIT | UI |
| @inertiajs/react | 3.9.1 | MIT | Client side of Inertia |
| tailwindcss | 4.3.3 | MIT | Styling |
| @radix-ui/react-* | 1.x to 2.x | MIT | Accessible primitives behind shadcn/ui |
| class-variance-authority, clsx, tailwind-merge, tw-animate-css | | MIT | Component styling helpers |
| maplibre-gl | 6.15.0 | BSD-3-Clause | Interactive maps |
| react-map-gl | 8.1.3 | MIT | React bindings for MapLibre |
| recharts | 3.10.1 | MIT | Charts |
| @visx/wordcloud | 4.0.0 | MIT | Word cloud |
| @xyflow/react | 12.12.1 | MIT | Workflow diagram |
| lucide-react | 0.475.0 | ISC | Icons |
| typescript | 5.9.3 | Apache-2.0 | Type checking |
| vite-plus, @voidzero-dev/vite-plus-core | 1.4.0 | MIT | Build, dev server, format and lint |
| laravel-vite-plugin, @laravel/vite-plugin-wayfinder | 3.2.0, 0.1.11 | MIT | Laravel integration for Vite |
| babel-plugin-react-compiler | 1.0.0 | MIT | React Compiler |
| concurrently | 10.0.6 | MIT | Runs server, queue and Vite together in `composer dev` |

## Python Packages (COA Parser)

Pinned in `tools/coa/requirements.txt` (runtime) and `requirements-dev.txt` (development).

| Package | Version | License | Purpose |
| :- | :- | :- | :- |
| pdfplumber | 0.11.10 | MIT | PDF table and word reading |
| pdfminer.six | 20260107 | MIT | Text layer for pdfplumber |
| pypdfium2 | 5.14.0 | Apache-2.0 or BSD-3-Clause (PDFium) | Second PDF reader |
| pillow | 13.0.0 | MIT-CMU | Images for the printed-row crop |
| cryptography, cffi, pycparser, charset-normalizer | pinned | Apache-2.0 or BSD, MIT | pdfminer dependencies |
| openpyxl (development) | 3.1.5 | MIT | Workbook checks during collection |
| pytest, pytest-xdist (development) | 9.1.1, 3.8.0 | MIT | Tests |
| ruff (development) | 0.17.6 | MIT | Format and lint |

## Fonts and Assets

| Asset | License | Location |
| :- | :- | :- |
| Geist, Geist Mono | SIL Open Font License 1.1 | `resources/fonts/` with `OFL.txt` |
| Kita logos and icons | Project artwork | `docs/brand/` (sources), `public/brand/` (served) |

## Data Sources

| Data | Source | License or terms | Files |
| :- | :- | :- | :- |
| LGU and barangay boundaries | [faeldon/philippines-json-maps](https://github.com/faeldon/philippines-json-maps), 2023 edition, from NAMRIA boundaries and PSA PSGC codes | MIT (project); NAMRIA terms not confirmed | `data/boundaries/`, `data/barangays/maps/` (with `LICENSE.txt`) |
| Code cross-check | [bendlikeabamboo/barangay-boundaries-repository](https://github.com/bendlikeabamboo/barangay-boundaries-repository) | MIT | Not redistributed |
| Population (2020, 2024) | Philippine Statistics Authority census releases | PSA terms of use, with attribution | `data/towns/town-facts.csv`, `data/barangays/` |
| Government finances | Commission on Audit, Annual Audit Reports of LGUs (Executive Summaries and workbooks) | Public government documents | `data/towns/executive-summaries/`, `data/towns/financial-statements/`, `data/towns/finances/` |

Credit line used in the application: "Boundaries: NAMRIA and PSA, through philippines-json-maps by James Faeldon (MIT License). Codes cross-checked with barangay-boundaries-repository by Manuel Balmeo." Details per file: [Data Sources](reference/data-sources.md).
