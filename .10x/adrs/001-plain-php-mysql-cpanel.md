# ADR-001: Plain PHP 8 + MySQL, framework-free, vendored front-end libs

**Status:** Accepted  **Date:** 2026-12-15  **Feature:** tfl-network  **Author:** 10x-Team

## Context
Owner runs other Final Leap sites on cPanel shared hosting (PHP + MySQL). Single user, low traffic, must be easy to upload, back up and maintain without Composer/Node on the server.

## Decision
- PHP 8.1+ front controller (`public/index.php`) + tiny regex router, PDO, PHP templates. No Composer dependencies.
- MySQL/MariaDB (utf8mb4). Schema in `database/schema.sql`, applied by a one-time web installer that locks itself.
- Front-end: vanilla JS + one CSS design system; Chart.js, vis-network, Mermaid, Lucide icons **vendored** in `public/assets/vendor` (no CDN dependency, works offline/behind CSP).
- Notifications computed on read from source tables (no queue/cron needed); snooze/dismiss persisted in `alert_state` keyed by deterministic alert keys.
- Document root of `connect.thefinalleap.top` = `public/`; app code and config live above it.

## Alternatives Considered
| Alternative | Pros | Cons | Why Not |
|---|---|---|---|
| Laravel | Structure, ORM, auth scaffolding | Composer + heavier deploy on shared hosting | Overkill for single-user app |
| SQLite | Zero DB setup | Locking/backup quirks on shared hosting, owner already uses MySQL | Consistency with other sites |
| Off-the-shelf CRM (Monica, HubSpot free) | No build | Not tailored to pillars/asks/on-me-on-them; data elsewhere | Owner wants a tailored tool |
| Cron-generated notifications | Precise scheduling | Needs cron + state sync | Computed-on-read is simpler and always correct |

## Consequences
+ Upload-and-run deploy; trivially backed up (DB dump + uploads).
+ Alerts never drift from data.
− Hand-rolled routing/validation must be disciplined (central helpers, CSRF on every POST).
− Matching computed in PHP over all contacts — fine to ~10k contacts.
