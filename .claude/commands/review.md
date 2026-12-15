---
description: Code + security review of uncommitted changes or a CR
argument-hint: [CR-NNNN]
---
Review ${ARGUMENTS:-the current uncommitted changes (git diff + untracked files)}.
1. **security-reviewer**: OWASP + repo rules (SQL params, e(), CSRF/POST, public routes, uploads, secrets, CSP).
2. **architect**: fits patterns? logic in Services? migrations idempotent? alert keys deterministic?
3. **qa-engineer**: are acceptance criteria covered by tests? missing edge cases? mobile/dark-mode impact?
Output a single ranked findings list (Critical → Low) with file:line and concrete fixes. Don't edit files.
