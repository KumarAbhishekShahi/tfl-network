# EM — Build plan (one-go delivery)
1. Repo + vendored libs + brand assets (logo SVG, illustrations)
2. Core: bootstrap, config, DB, Router, Auth (login throttle), CSRF, View, helpers, error handling
3. Schema + seed pillars + installer (creates owner) + demo-data loader
4. Design system CSS (light/dark), layout shell (sidebar, top bar, bell, Cmd-K, quick add, toasts), app.js
5. People + Organisations + tags + pillar help + photo upload + profile page (timeline, warmth gauge, referral chain diagram)
6. Interactions quick-log (creates follow-up/commitments/shares), Commitments board, Follow-ups (+ .ics), Shares
7. Referrals pipeline + flow diagram; Opportunities kanban (drag) + detail; Projects
8. Pillars hubs + Asks + Matcher ("who can help")
9. Alerts service + API + bell/toasts with snooze/done
10. Dashboard (KPIs, charts, agenda, cold list), Network graph, Calendar, Search, Guide (flowcharts)
11. Settings: password, import CSV, export CSV/vCard/JSON
12. PWA manifest + service worker; README deploy guide
13. Tests (tests/run.php) + browser walkthrough of every page; QA + security review docs
14. Commit & push
