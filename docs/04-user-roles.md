# User Roles

Four kinds of user. The public needs no account. The three workspace roles are stored in `users.role` (`App\Enums\UserRole`) and checked by gates in `app/Providers/AppServiceProvider.php`.

| Role | Who | How the account is made |
| :- | :- | :- |
| Public | Anyone with the address | No account |
| Staff | Capitol or LGU personnel who prepare records | Existing account, then `php artisan workspace:role <email> staff` |
| Admin | Capitol personnel who review and publish | `php artisan workspace:role <email> admin` |
| Super Admin | System owner | `php artisan workspace:role <email> super_admin` |

There is no public registration. `workspace:role` only assigns a role to an existing account; it never creates one. A user with no role, or with `is_active = false`, cannot enter the workspace.

## Access Matrix

| Capability | Public | Staff | Admin | Super Admin |
| :- | :-: | :-: | :-: | :-: |
| Public pages, Ask Kita, public API | Yes | Yes | Yes | Yes |
| Submit and edit own wishes | Yes | Yes | Yes | Yes |
| Enter the workspace (Dashboard, Analytics, Data Entry, Businesses directory, Report Differences, Profile) | | Yes | Yes | Yes |
| Enter population and finance figures, upload COA reports | | Assigned towns | All towns | All towns |
| Add and edit business records | | Assigned towns | | |
| Review business records (approve or return) | | | Yes | Yes |
| Verify or return population and finance figures | | | Yes, not their own entries | Yes, not their own entries |
| Manage Business Categories and Business Types | | | Yes | Yes |
| Read Community Wishes and their reasons | | | Yes | Yes |
| Read Ask Kita answer feedback | | | Yes | Yes |
| Read Activity Logs | | | | Yes |

Gates: `capitol`, `edit-town`, `add-business`, `edit-business`, `review-business`, `finance-review`, `manage-categories`, `community-wishes`, `answer-feedback`, `activity-logs`. Assigned towns are rows in `municipality_user`. Economic summaries on the Dashboard and Analytics are province-wide for every role.

## Business Record Fields by Audience

| Field class | Public | Staff, other town | Staff, assigned town | Admin, Super Admin |
| :- | :-: | :-: | :-: | :-: |
| Public (name, type, description, year established, barangay, business phone and email, storefront location, badges) | Yes | Yes | Yes | Yes |
| Admin (owner name and contact, street address, ownership, size, employees, registration and permit numbers, masked TIN, RDO code, documents, review notes) | | | Yes | Yes |
| Never displayed (one business's declared sales) | | | | |

The full rules are in [Privacy Rules](reference/privacy.md).

## Sign-In

- The login page lives only at the path in `CAGAYAN_ADMIN_LOGIN_PATH` (default `staff-sign-in` locally). No public page links to it, `/login` does not exist, and production refuses to serve web requests while the example path is set.
- A guest who opens any workspace URL gets a plain 404, so the login path is never revealed.
- Login is rate limited per email and address per minute, per address per hour, and per account per hour (a lockout).
- Only active accounts with a role can sign in. Failure shows the same message as a wrong password.
- Passwords are hashed with bcrypt. Remember-me is off.
- On a local machine (`APP_ENV=local`), the login page shows a quick sign-in button for each demo role, using the `DEMO_*` accounts in `.env`. The buttons answer 404 everywhere else.

## Sessions

- A workspace session ends after 30 minutes without user activity (`cagayan.admin.idle_seconds`) and after 8 hours in total (`absolute_seconds`), whichever comes first.
- Only direct user input (pointer, keyboard, wheel, touch) renews the idle timer. Background reloads never do.
- Each session is bound to the account's `auth_version`. Changing the role, deactivating the account or changing the password ends existing sessions on their next request.
- Private Inertia history is encrypted and cleared on sign-in, sign-out and expiry.
- Production uses secure, encrypted, http-only, SameSite=Lax session cookies.

## Audit

- `activity_logs` records event codes only: sign-in, failed sign-in, sign-out, session expiry, console role assignment, profile updates, finance report upload, read and removal, figure entry and corroboration, population entry, and Business Category and Business Type changes. A database trigger rejects every update and delete. Only Super Admin can read it.
- `record_view_logs` records every opening of a full business record, its edit form or a document, with the user and the time.
