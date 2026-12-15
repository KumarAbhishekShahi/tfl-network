# CR-0002: Single deployable `connect/` folder as subdomain document root

| Field | Value |
|---|---|
| Status | Done (2026-12-15) |
| Raised | 2026-12-15 by Kumar Abhishek Shahi (approved in chat) |
| Priority | P1 |
| Pillar(s) | All |
| Features | OPS-01 (changed), OPS-04 (new) |

## Summary
Restructure so the subdomain `connect.thefinalleap.top` serves `index.php` directly from a `connect/` folder that also contains `app/`, `config/`, `database/`, `tools/`, `assets/` and `uploads/`. Development material (tests, docs, Docker, CI, .claude, .10x) stays outside `connect/`.

## Motivation
Simpler cPanel deployment: one folder = one subdomain document root, matching how cPanel creates subdomains.

## Scope
**In:** move files; bootstrap paths; `.htaccess` lockdown of internal folders; dev router mirrors the rules; Docker docroot; CI paths; tests; docs.
**Out:** no change to features, UI, data or URLs of the app.

## Acceptance criteria
1. Given the subdomain document root is `connect/`, when `/` is requested, then `connect/index.php` serves the app (all 44 smoke routes 200).
2. Given internal folders are inside the web root, when `/config/config.php`, `/app/*`, `/database/schema.sql`, `/tools/*`, dotfiles or `/uploads/.htaccess` are requested, then the response is 403/404 — under Apache (Docker CI) and `php -S` (native CI).
3. Given existing tests, when run, then all pass unchanged in behaviour.

## Design
- `APP_ROOT = PUBLIC_ROOT = connect/`. Entry points require `__DIR__/app/bootstrap.php`.
- `connect/.htaccess`: `RewriteRule ^(app|config|database|tools)(/|$) - [F]`, dotfiles, `*.sql|md|sh|log|ini|dist`; per-folder `Require all denied` fallback.
- `connect/tools/dev-router.php` replicates the deny rules for `php -S`.
- ADR-003 supersedes ADR-001's "app code and config live above the docroot".

## Test plan
| AC | Test | File |
|---|---|---|
| 1 | all routes 200 | tests/smoke.sh |
| 2 | 10 internal paths → 403/404 | tests/flows.sh (native + Docker/Apache in CI) |
| 3 | full suite | tests/run-all.sh, CI |

## Sign-off
- [x] Tests green (local + CI native + CI Docker/Apache)
- [x] Security review: defence in depth (rewrite rule + per-folder deny + dev router + tests)
- [x] Docs updated
