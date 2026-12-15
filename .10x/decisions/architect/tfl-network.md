# Architect — tfl-network
Layers: public/index.php → Core\Router → Controllers (thin) → Services (Alerts, Warmth, Matcher, ImportExport) → Core\DB (PDO) ; Views = PHP templates with layout.
Components: Core(DB, Router, Auth, Csrf, View, helpers), Services, Controllers per module, JSON API under /api (alerts, search, stage moves, graph data, calendar).
Data: see database/schema.sql (contacts hub; interactions, commitments, followups, share_items, referrals, opportunities, projects, asks link to contacts/pillars).
Failure modes: DB down → friendly error page; missing config → redirect to installer; uploads restricted to images ≤3MB, random names, no PHP execution.
