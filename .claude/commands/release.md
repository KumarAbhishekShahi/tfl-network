---
description: Prepare a release — tests, changelog, version tag, deploy checklist
argument-hint: vX.Y.Z
---
Prepare release **$ARGUMENTS**:
1. Run `/test`; stop if anything fails.
2. Move `docs/CHANGELOG.md` "Unreleased" items under `## $ARGUMENTS — <today>`; list CRs included.
3. Update `.10x/status.md`.
4. Print the cPanel deploy checklist: git pull in cPanel → run migrations (`php connect/tools/install-cli.php` in cPanel Terminal or import new `connect/database/migrations/*.sql` in phpMyAdmin) → smoke-check `/`, `/people`, `/api/alerts` → JSON backup before & after.
5. Propose commit `release: $ARGUMENTS` and tag `$ARGUMENTS`; do them only when I confirm.
