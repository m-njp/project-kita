---
paths:
  - "resources/js/pages/capitol/**"
  - "resources/js/components/capitol/**"
  - "resources/js/layouts/capitol-layout.tsx"
  - "routes/capitol.php"
  - "app/Http/**"
---

# Capitol Workspace

The role-protected workspace for Super Admin, Admin and Staff. Screens follow `docs/reference/design.md`, "Capitol Dashboard", whenever they touch the map, finance tables or the review queue; counts and rank annotations come from the loaded, authorized figures.

## Words and Layout

- **Municipality** is the word for Town or "Town or City" on workspace screens. Public pages keep their wording, and code and routes keep `town`.
- **Every page starts with `components/capitol/page-header.tsx`** and its title stands alone, with the page content directly below.
- **The sidebar is fixed and labeled on desktop** with no collapse control and no selected-tab accent bar. Phones get a compact menu and a breadcrumb strip. The account area is one Account trigger with Profile and Sign Out in its dropdown and the appearance toggle beside it; the sidebar shows no account name or role (design.md, "Capitol Dashboard").
- **The greeting is compact:** stored display name, date and a 24-hour Philippine clock, with no role. It appears once, not as a shared greeting or clock row, and Profile stays out of the primary nav.
- **Explanations live in docs.** Provenance and limitations belong in data documentation, so workspace screens keep the paragraphs that were removed about expressed interest, unavailable workflows and boundary limits out.

## Roles

- **Province-wide economic summaries** are open to all three roles. Staff edit only their assigned towns; business editing is future work.
- **Super Admin alone** sees Activity Logs and changes roles. Admin manages Staff accounts once that screen exists.
- **Admin and Super Admin** manage Business Categories and Business Types: each Type has exactly one Category, names are stored as typed with a Title Case suggestion, colors come from the `--category-N` palette, and Category sales are bands.
- **All three roles** open the read-only Businesses directory (public fields, server paged). Adding businesses and permit records belong to the registry plan.
- **Community Wishes** is its own Admin and Super Admin page (`.claude/rules/privacy.md`).
- **Login stays Fortify** for the prototype. Public registration and new identity providers need a decision first. A future Microsoft or Google sign-in identifies existing local users and grants no role. The approved workspace profile is separate from the removed starter settings.

## Session and Input

- **Session:** 30 minutes idle, 8 hours absolute, a 2-minute warning. Background requests leave idle time alone. Verify expiry on the server before ending a shared session. Encrypt Inertia history and clear it on sign-in, logout and expiry.
- **Input limits live in `config/cagayan.php`** and reach forms as props. Display names are 1 to 100 Unicode characters without markup or control characters. Future business names are VARCHAR(55). Store names exactly as typed: reject what is too long rather than truncating, and keep the person's capitalization.
- **Birthday** is an optional, private month and day; the form asks for no birth year.
- **Contact and other future business field formats** wait for approval when those forms are planned.
