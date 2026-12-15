# Changelog

## Unreleased
- CR-0002: restructured into a single deployable `connect/` folder (subdomain document root with index.php); internal folders blocked by .htaccess (two levels) + dev router; 10 new lockdown tests. ADR-003.
- Fix: invalid/missing CSRF token now returns 403 (419 became a 500 under Apache — found by the Docker CI job).
- Developer kit: CLAUDE.md, .claude (agents, commands, skill, lint hook), feature register, CR process, test plan, Docker stack with Xdebug, GitHub Actions CI, VS Code tasks/debug, CLI installer + migrations folder.

## v1.0.0 — 2026-12-15
- CR-0001 initial build: all features in docs/FEATURES.md marked ✅.
