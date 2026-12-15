# ADR-002: CR-driven development with Claude Code, Docker Desktop and GitHub Actions

**Status:** Accepted  **Date:** 2026-12-15  **Feature:** tfl-network (OPS-01..03)  **Author:** 10x-Team

## Context
The owner will keep evolving TFL Connect from VS Code with Claude Code. Changes must be traceable (what/why), safe (tests), and reproducible on a desktop and in CI. Production stays cPanel (ADR-001).

## Decision
- Every change is a **CR** (`docs/cr/`) referencing stable **feature IDs** (`docs/FEATURES.md`); tests mapped in `docs/TEST-PLAN.md`.
- `CLAUDE.md` = context + rules; `.claude/agents` = roles; `.claude/commands` = workflows (`/new-cr`, `/implement-cr`, `/test`, `/review`, `/release`, `/status`); PostToolUse hook lints PHP on every edit.
- **Docker Compose** (php:8.3-apache `dev` target with Xdebug, mariadb:11, optional phpMyAdmin) with live-mounted source; entrypoint runs the idempotent **CLI installer** (`Services/Installer`, shared with web installer) incl. `database/migrations/*.sql`.
- **GitHub Actions**: native job (setup-php + MariaDB service) and Docker job, both running `tests/run-all.sh`.

## Alternatives Considered
| Alternative | Pros | Cons | Why Not |
|---|---|---|---|
| Laravel Sail / framework migrations | Mature tooling | Requires framework | Contradicts ADR-001 |
| XAMPP/MAMP locally | Familiar | Not reproducible, no CI parity | Docker matches CI and cPanel Apache |
| Issues-only tracking (GitHub) | Native | Claude can't read context offline; no feature map | CR files live with the code |

## Consequences
+ Same test suite locally, in Docker and in CI; Claude has explicit rules and roles.
− Discipline needed to keep FEATURES/TEST-PLAN/CHANGELOG current (enforced by `/implement-cr` checklist).
