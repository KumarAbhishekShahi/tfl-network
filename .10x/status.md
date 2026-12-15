# Status
- v1.0.0 delivered 2026-12-15 (CR-0001) — 19 unit, 45 smoke, 17 flow checks green
- Dev kit added (ADR-002): CLAUDE.md, .claude agents/commands/skill/hook, CR process, FEATURES/TEST-PLAN/CHANGELOG, Docker + Xdebug, GitHub Actions CI, VS Code tasks/launch
- Next: owner deploys to cPanel; phase-2 candidates in docs/FEATURES.md (AI-01, NTF-01, CAL-02, AUTH-05, INT-03) — raise CRs via /new-cr
- CR-0002 done: `connect/` is the deployable docroot (ADR-003); lockdown verified under Apache + php -S
- CR-0003 done: network map instant (materialised graph + server layout, ADR-004); CR-0004 done: add/edit/archive hubs, Consulting hub with Strategy Consulting + AI Adoption on thefinalleap.top
- CR-0005 done: Today panel on dashboard, People filters + pagination, keyboard shortcuts
- CR-0006 done: automatic email (digest, reminders, compose/schedule, outbox); owner action: Settings → Email → SMTP + cPanel cron (see README)
- 2026-12-16: mobile layout for Today panel (CR-0005 addendum); dev image can be reached by LAN IP over HTTP (docker/dev-lan.conf)
