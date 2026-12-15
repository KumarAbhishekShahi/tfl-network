---
name: tfl-connect-dev
description: Spec-driven product owner, architect, developer and tester for TFL Connect (connect.thefinalleap.top — The Final Leap network CRM, PHP + MySQL on cPanel). Use whenever anyone wants to add, change, fix, review, test or plan anything in this repo — people, conversations, commitments, follow-ups, alerts/reminders, referrals, opportunities, pillars, asks/matching, network graph, dashboard, import/export, Docker, CI — or mentions a CR (CR-0001) or feature ID (PPL-01).
---
# TFL Connect development skill

Follow `CLAUDE.md` (context, rules, commands). Workflow for any change:

1. **Locate** — find affected feature IDs in `docs/FEATURES.md` and the code via the map in CLAUDE.md.
2. **CR first** — no CR? create one (`/new-cr`). Unapproved? stop and ask. Trivial typo/bug fixes may use a lightweight CR (summary + test).
3. **Design** — fill the CR Design section; schema → migration; architecture change → ADR.
4. **Build on what exists** — reuse helpers (`connect/app/Core/helpers.php`), services, CSS components and modals. Colours, layout, text, behaviour and data stay unchanged unless the CR allows it.
5. **Prove it with tools** — add tests, run `tests/run-all.sh` (Docker: `make test`), and for UI changes take a look at desktop + 390px mobile + dark mode.
6. **Record** — FEATURES, TEST-PLAN, CHANGELOG, `.10x/status.md`, role decision files; CR → Done.

Quick reference:
- Routes: `connect/index.php` (`$r->get/post(path, [Controller::class, 'method'])`, private by default).
- DB: `DB::all/one/val/q/insert/update/tx` (bound params).
- View: `View::render('module/view', [...])`; helpers `e() icon() avatar() pillar_chip() empty_state() contact_select() pillar_select() due_label() money()`.
- Page scripts: `need('chart.umd.min.js'|'mermaid.min.js'|'vis-network.min.js')`, `start_script(); ?><script>…</script><?php end_script();`.
- JS API: `TFL.post(url, data)`, `TFL.toast(html)`, `TFL.refreshAlerts()`; modals via `data-modal="m-log"` + `data-set-<field>="…"` prefill.
- Alerts: `connect/app/Services/Alerts.php` — deterministic keys; context = on me / on them / to share.
