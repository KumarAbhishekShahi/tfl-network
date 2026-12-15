# Test plan

| Layer | File | Runs where | What |
|---|---|---|---|
| Lint | `tests/run-all.sh` | everywhere + Claude hook on every edit | `php -l` on all PHP |
| Unit | `tests/run.php` | no server/DB needed | Warmth (PPL-07), Matcher (MAT-01), CSV import (DAT-01), Hubs (PIL-02), Graph layout (NET-02), helpers |
| Email | `tests/mail.php` | DB + fake SMTP server (`tests/fake-smtp.php`) | digest once/day, reminders once, opt-out, retry/back-off, daily cap, SMTP wire protocol, dot-stuffing (EML-01..05) |
| Smoke | `tests/smoke.sh` | running app + DB | 44 routes/APIs/exports return 200 with no PHP notices; 404 page |
| Flows | `tests/flows.sh` | running app + DB | Web-root lockdown of app/config/database/tools (OPS-04), Auth/CSRF (AUTH-01..03), quick log side-effects (INT-02), kanban API (OPP-02), alert snooze (ALR-04), photo upload + XSS + bad upload (PPL-01, PPL-06), import dedupe + export (DAT-01/02), delete cascade, login throttle |
| Visual | manual / Playwright | desktop 1440, mobile 390, dark | UX-01, ALR-02, DSH-01 |
| CI | `.github/workflows/ci.yml` | GitHub, every push/PR | native PHP 8.3 + MariaDB job and Docker job, both run `tests/run-all.sh` |

## Feature → test map
| Feature | Unit | Smoke | Flows |
|---|---|---|---|
| AUTH-01..03 | | ✓ | ✓ |
| PPL-01, PPL-06 | | ✓ | ✓ |
| PPL-07 | ✓ | ✓ | |
| INT-02 | | ✓ | ✓ |
| CMT-01, SHR-01 | | ✓ | ✓ |
| ALR-01, ALR-04 | | ✓ (`/api/alerts`) | ✓ |
| OPP-02 | | ✓ | ✓ |
| PIL-01..03 | ✓ | ✓ | ✓ |
| NET-01..03 | ✓ | ✓ | ✓ |
| NTF-01, EML-01..05 | ✓ | ✓ (`/outbox`) | ✓ + `tests/mail.php` |
| MAT-01 | ✓ | ✓ | |
| DAT-01, DAT-02 | ✓ | ✓ | ✓ |
| everything else | | ✓ | |

**Safe run:** `tests/docker-test.sh` (Docker stack up) creates a throwaway `tfl_test` database + config, runs everything, drops it. Use it instead of pointing smoke/flows at real data (smoke loads demo data).

## Adding tests for a CR
- Pure logic → put it in a Service and add `t('…', cond)` in `tests/run.php`.
- New page or API → add its path to the list in `tests/smoke.sh`.
- Behaviour, side effects or security → add a block in `tests/flows.sh` (use `$U` for unique data; query the DB with `q "SQL"`).
