# Senior Engineer — approach
- Warmth = 100*(0.5*recency + 0.25*freq + 0.25*strength/5); recency = clamp(1 - days/(2*cadence)); freq = min(1, interactions_90d/6).
- Matcher: tokenise query; weights expertise/how_they_help 3, what_they_do/tags 2, role/org/city 1, notes .5; pillar match +4; final × (0.5 + 0.5*warmth/100).
- Alert keys deterministic (fu:ID, cm:ID, op:ID, cold:ID:YYYYMM, bd:ID:YYYY, ask:ID) so snooze/dismiss survive recomputation.
- Quick-log runs in a DB transaction; updates contacts.last_contacted_at.
- Kanban drag → POST /api/opportunities/{id}/stage with CSRF header.
