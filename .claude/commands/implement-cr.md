---
description: Implement an approved CR end-to-end (dev → tests → security → docs)
argument-hint: CR-NNNN
---
Implement **$ARGUMENTS**.

1. Read the CR. If Status is not `Approved`, stop and ask me.
2. **php-developer**: implement exactly the CR scope following CLAUDE.md rules. Schema change → `schema.sql` + idempotent migration.
3. **qa-engineer**: add/extend tests for every acceptance criterion (`tests/run.php`, `tests/smoke.sh`, `tests/flows.sh`); run `tests/run-all.sh` (or `make test` in Docker). Fix until green.
4. **security-reviewer**: review the diff (`git diff`). Fix Critical/High findings.
5. Update `docs/FEATURES.md`, `docs/TEST-PLAN.md`, `docs/CHANGELOG.md`, `.10x/status.md`, `.10x/decisions/<role>/`, and an ADR if architecture changed. Set CR Status: Done with the date.
6. Show me a summary (files changed, tests added, results) and propose the commit message `CR-NNNN: …`. Commit only when I say so.
