# SDE — what was built (2026-12-15)
All 20 spec features implemented. Modules: people, orgs, interactions (quick log), follow-ups (+ics), commitments, share queue, referrals, opportunities (kanban API), projects, pillars, asks, matcher, network graph, calendar, search + Cmd-K, alerts API + drawer + toasts + desktop notifications, settings (account, import, export, demo), PWA, installer.
Deviations: none from scope. Added the demo data loader, desktop notifications and a "Done — log it" flow from follow-ups.
Tech debt: matcher and warmth run in PHP over all contacts (fine to ~10k). No email digest (phase 2).

## 2026-12-16 — CR-0003 / CR-0004
- New: `Services/Graph`, `Services/Hubs`, `assets/js/graph.js`, `pillars/_form.php`; `tests/docker-test.sh` (throwaway DB; `TFL_CONFIG` env).
- Gotcha: editing files from Python on Windows rewrites LF as CRLF — always `newline=''` (the bash test scripts break otherwise).
