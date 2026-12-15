# Changelog

## Unreleased
- Fix: mobile (≤640px) — Today panel rows now stack as two-line cards (tick + avatar + full-width wrapping title on top, badge + larger action buttons underneath) instead of squeezing the text into a narrow column. CSS only; desktop layout unchanged. See CR-0005 addendum.
- Dev: Docker dev image sets `X-Forwarded-Proto` (`docker/dev-lan.conf`) so the app can be opened by LAN IP over plain HTTP from a phone; production `.htaccess` unchanged.
- Fix: Edit person form — the new "do not email" checkbox used the `.check` class meant for the input itself, which collapsed the label and pushed Phone/WhatsApp/LinkedIn out of place (same on Settings → Email). Now `.check-row`; regression test added.
- Fix: mobile — person profile overflowed sideways by 559px (grid columns now `minmax(0,1fr)`), Today header wraps; network map people no longer sit on hub labels; cached graph rebuilds when layout code changes (`Graph::LAYOUT_VERSION`).
- QA: full browser pass (Chrome DevTools protocol) over 31 pages at 1440px and 390px, dark mode, every quick-add dialog, Today tick/snooze, email compose, hub creation, network find/expand — no JS or PHP errors.
- CR-0006: the app emails by itself — daily Today digest to you, reminder emails to people before meetings (opt-in per follow-up), compose-and-send or schedule from any profile, outbox with retry/cancel, SMTP/mail()/log transports, per-person opt-out, daily cap, encrypted SMTP password. cPanel cron: `tools/send-due.php` every 10 min; Docker `scheduler` service + optional Mailpit. ADR-005.
- CR-0005: dashboard opens with a **Today** to-do (tick, snooze, email, progress, next-best-action hints); People list gets "overdue / never contacted" filters and pagination; keyboard shortcuts.
- CR-0004: add / edit / archive hubs; hubs can have sub-hubs; new **Consulting** hub containing Strategy Consulting and AI Adoption, all on `thefinalleap.top` (no separate subdomains); stats, filters and matching roll up sub-hubs.
- CR-0003: network map is instant — graph kept as a materialised adjacency table + cached server-side layout (no browser physics), top-150 by default, search/expand to reach anyone, ETag caching; 1,700 contacts: cold rebuild 175 ms, cached view 5 ms / 29 KB. ADR-004.
- Tests: `tests/docker-test.sh` runs the whole suite against a throwaway database (never your data); `TFL_CONFIG` env points the app at a test config. Dev port is 8070 everywhere.
- CR-0002: restructured into a single deployable `connect/` folder (subdomain document root with index.php); internal folders blocked by .htaccess (two levels) + dev router; 10 new lockdown tests. ADR-003.
- Fix: invalid/missing CSRF token now returns 403 (419 became a 500 under Apache — found by the Docker CI job).
- Developer kit: CLAUDE.md, .claude (agents, commands, skill, lint hook), feature register, CR process, test plan, Docker stack with Xdebug, GitHub Actions CI, VS Code tasks/debug, CLI installer + migrations folder.

## v1.0.0 — 2026-12-15
- CR-0001 initial build: all features in docs/FEATURES.md marked ✅.
