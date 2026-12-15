# CR-NNNN: <title>

| Field | Value |
|---|---|
| Status | Proposed · Approved · In progress · Done · Rejected |
| Raised | YYYY-MM-DD by <name> |
| Priority | P1 (now) · P2 (next) · P3 (later) |
| Pillar(s) | Academy / Studio / Excellence / AI-SDLC / AI Adoption / Strategy / All |
| Features | e.g. PPL-02 (changed), ALR-06 (new) |

## Summary
One paragraph: what changes for the owner.

## Motivation
Which need / pillar outcome does this serve? What happens today?

## Scope
**In:**
- …

**Out (explicitly not changing):**
- Existing colours, layout, text, behaviour and data outside the items above.

## Acceptance criteria
1. **Given** … **When** … **Then** …
2. …

## Design (architect)
- Files: …
- Routes: …
- Schema / migration: `connect/database/migrations/NNNN-cr-NNNN-….sql` (idempotent) + schema.sql
- Alerts / keys: …
- Risks: …
- ADR needed? yes/no

## Test plan (qa)
| AC | Test | File |
|---|---|---|
| 1 | … | tests/flows.sh |

## Implementation notes (dev)
Filled during build: deviations, tech debt.

## Sign-off
- [ ] Tests green (local/Docker + CI)
- [ ] Security review done
- [ ] FEATURES / TEST-PLAN / CHANGELOG / .10x updated
