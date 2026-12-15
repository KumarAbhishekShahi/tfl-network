# Architect — tfl-network
Layers: public/index.php → Core\Router → Controllers (thin) → Services (Alerts, Warmth, Matcher, ImportExport) → Core\DB (PDO) ; Views = PHP templates with layout.
Components: Core(DB, Router, Auth, Csrf, View, helpers), Services, Controllers per module, JSON API under /api (alerts, search, stage moves, graph data, calendar).
Data: see database/schema.sql (contacts hub; interactions, commitments, followups, share_items, referrals, opportunities, projects, asks link to contacts/pillars).
Failure modes: DB down → friendly error page; missing config → redirect to installer; uploads restricted to images ≤3MB, random names, no PHP execution.

## 2026-12-16 — CR-0003 / CR-0004
- Graph: materialised adjacency (`graph_edges`) + cached server-side layout (`graph_cache`), signature-based rebuild; no external graph DB (ADR-004).
- Hubs: `pillars.parent_id` (one level of nesting) + `archived`; Consulting hub contains Strategy Consulting and AI Adoption; site address is a free host/path (optional). Roll-ups use `Hubs::ids()` (self + descendants) with `COUNT(DISTINCT)`.
- Migrations that seed data are guarded by a `settings` flag (`cr0004_applied`) so re-running never undoes owner edits.

## 2026-12-16 — CR-0006 (ADR-005)
- Email = outbox table + cron-driven `Notifier`; no queue server. Dedupe keys make every step idempotent. SMTP implemented with sockets (no Composer). Secret key in `config/mail.key`, never in config.php.
