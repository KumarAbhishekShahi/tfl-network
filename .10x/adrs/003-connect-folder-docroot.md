# ADR-003: `connect/` is both app root and subdomain document root

**Status:** Accepted (supersedes the docroot part of ADR-001)  **Date:** 2026-12-15  **Feature:** OPS-04 / CR-0002

## Context
Owner wants cPanel-style deployment: subdomain folder `connect/` containing `index.php` and all app folders.

## Decision
Ship one folder, `connect/`, as the document root. Protect internal folders inside it with (1) rewrite deny rules in `connect/.htaccess`, (2) `Require all denied` `.htaccess` in each internal folder, (3) identical rules in the `php -S` dev router, (4) automated checks in `tests/flows.sh` run under Apache (Docker CI) and `php -S` (native CI).

## Alternatives Considered
| Alternative | Pros | Cons | Why Not |
|---|---|---|---|
| `public/` docroot with code one level up (ADR-001) | Code physically unreachable | Needs custom docroot path; owner prefers single folder | Owner requirement |
| Move only config above docroot | Secret fully unreachable | Two places to deploy; installer must know path | Added complexity; double-deny + tests mitigate |

## Consequences
+ One-folder deploy, matches cPanel subdomain defaults.
− Security relies on `.htaccess` being honoured (Apache/LiteSpeed on cPanel do). README step 6 verifies `/config/config.php` returns 403 after install.
− Any new internal folder must get a deny `.htaccess` and a test.
