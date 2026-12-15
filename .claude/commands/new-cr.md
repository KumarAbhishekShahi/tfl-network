---
description: Raise a new Change Request from an idea (product-owner + architect)
argument-hint: <short description of the change>
---
Create a new Change Request for: **$ARGUMENTS**

1. Find the highest `docs/cr/CR-NNNN-*.md` and use the next number.
2. Acting as the **product-owner** agent, copy `docs/cr/TEMPLATE.md` to `docs/cr/CR-NNNN-<slug>.md` and fill: summary, motivation (which pillar/user need), scope in/out, affected feature IDs from `docs/FEATURES.md` (allocate new IDs if needed), what must not change, acceptance criteria (Given/When/Then).
3. Acting as the **architect** agent, fill the Design section (files, routes, schema/migration, alerts, risks) and the Test plan (which test file covers each criterion).
4. Set Status: Proposed. Show me the CR summary and ask for approval. Do NOT write application code.
