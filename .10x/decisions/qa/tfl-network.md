# QA
- Unit: tests/run.php: 19/19 pass (warmth, matcher, LinkedIn/Google CSV, helpers)
- Smoke: tests/smoke.sh: 45/45 routes 200 with demo data, no PHP notices
- Flows: tests/flows.sh: 17/17 (quick log side effects, kanban API, alert snooze, upload, XSS escaping, CSRF, import dedupe, export, delete, throttle)
- Visual: Chrome screenshots desktop 1440 + mobile 390, light + dark; no console errors. Fixed: avatar clipping in rows, pillar art over text, mobile toast overload, mobile profile avatar layering.
Bugs found/fixed: nested transaction in demo loader; photo validated before profile save.
