# TFL Connect — The Final Leap network hub

Private relationship CRM for **The Final Leap**. It maps who can help each pillar — **Academy, Studio, Excellence, AI-SDLC, AI Adoption and Strategy Consulting** — and tracks every conversation, what's **on me** and **on them**, what to share, intros and opportunities. In-app reminders tell you when something is due.

Live at **connect.thefinalleap.top** · PHP 8.1+ · MySQL/MariaDB · no framework, no build step, no CDNs.

![logo](public/assets/img/icon-192.png)

## Features
| Area | What you get |
|---|---|
| People | Rich profiles: what they do, expertise, **how they can help**, **how I can help them**, pillars, tags, closeness, keep-in-touch cadence, birthday, photo, referred-by |
| Warmth score | 0–100 from recency vs cadence, 90-day frequency and closeness; "going cold" list |
| 30-second log | One form logs the conversation **plus** on-me / on-them commitments, share items, things received and the next follow-up |
| Reminders | Bell + pop-ups (polled every 60s) for overdue/upcoming follow-ups, due commitments, deal next steps, cold contacts, birthdays and ask deadlines. Each shows on me / on them / to share; Done, Snooze 1d/1w, Dismiss; optional desktop notifications |
| Follow-ups | Meetings/calls with agenda, prep notes and location; `.ics` export; "Done — log it" |
| Referrals | Requested → Made → Met → Converted / Stalled, with Mermaid flow diagrams and top connectors |
| Opportunities | Drag-and-drop kanban, weighted pipeline, win rate, per-pillar filter |
| Pillar hubs | Subdomain link, goal, asks with best matches, helpers, deals, projects, health score |
| Who can help? | Matching engine ranks people by fit × warmth × closeness |
| Visuals | Interactive network graph (vis-network), Chart.js dashboards, Mermaid flowcharts, SVG illustrations, gradient avatars, dark mode |
| Productivity | Ctrl/⌘-K command palette, quick add from anywhere, calendar, global search |
| Data | Import LinkedIn/Google CSV (with dedupe), export CSV / vCard / full JSON backup, demo data loader |
| Mobile | Responsive layout, installable PWA, floating log button |

## Deploy on cPanel (about 10 minutes)
1. **Subdomain:** in cPanel → Domains, create `connect.thefinalleap.top` with its **document root set to `tfl-network/public`**. Enable SSL (AutoSSL / Let's Encrypt).
2. **Upload:** clone this repo (cPanel → Git Version Control) or upload the zip to `~/tfl-network`. Keep `app/`, `config/` and `database/` **outside** the web root; only `public/` is served.
3. **Database:** cPanel → MySQL Databases: create a database and a user, and grant that user ALL PRIVILEGES on the database.
4. **PHP:** cPanel → Select PHP Version: PHP 8.1 or later, with `pdo_mysql`, `gd`, `mbstring` and `fileinfo` enabled.
5. **Install:** open `https://connect.thefinalleap.top/install.php`, enter the DB details and create your owner login. It writes `config/config.php`, creates the tables and seeds the six pillars. **Then delete `public/install.php`.**
6. Optional: Settings → *Load demo data* to explore, then *Remove demo data* before real use.
7. Check the pillar subdomains (Pillars → Edit) — they default to `academy.`, `studio.`, `excellence.`, `aisdlc.`, `aiadoption.` and `strategy.thefinalleap.top`.

Permissions: `config/` must be writable during install (755); `public/uploads/` must be writable (755).

## Develop in VS Code with Claude Code + Docker Desktop
1. Open the folder in VS Code and accept the recommended extensions (Claude Code, Intelephense, PHP Debug, Docker, SQLTools, Mermaid preview).
2. `make up` (or **Run Task → Docker: up**). The app is at http://localhost:8080 with demo data. Sign in as `owner@example.com` / `ChangeMe123!` (change these with `ADMIN_EMAIL` / `ADMIN_PASSWORD` in a `.env` file).
3. Edit files and refresh the browser: the source is mounted live into the container.
4. `make test` (or **Run Task → Test: all**) runs lint, unit, smoke and flow tests inside the container.
5. Debug: **Run and Debug → Listen for Xdebug (Docker)**, then add `?XDEBUG_TRIGGER=1` to any URL.
6. Database: `make pma` opens phpMyAdmin at :8081, or use SQLTools (preconfigured on port 3307).

**Working with Claude:** `CLAUDE.md` holds the context and rules. `.claude/` holds the role agents (product-owner, architect, php-developer, qa-engineer, security-reviewer, devops), slash commands (`/new-cr`, `/implement-cr`, `/test`, `/review`, `/release`, `/status`), the `tfl-connect-dev` skill, and a hook that lint-checks every PHP edit. Every change goes through a CR in `docs/cr/`, tracked against `docs/FEATURES.md` and `docs/TEST-PLAN.md`.

Without Docker: create a MySQL database, run `php tools/install-cli.php` with `DB_*` and `ADMIN_*` env vars, then `php -S 127.0.0.1:8080 -t public tools/dev-router.php`.

## Tests
```bash
php tests/run.php                                             # unit: warmth, matcher, CSV import, helpers
EMAIL=you@x.com PASS=... tests/smoke.sh                       # every page + API returns 200, no PHP errors
EMAIL=you@x.com PASS=... tests/flows.sh                       # quick-log, kanban API, alerts, uploads, CSRF, XSS, throttling
```

## Structure
```
public/            web root: index.php (routes), install.php, assets/, uploads/, manifest.json, sw.js
app/Core/          DB (PDO), Router, Auth, Csrf, View, helpers
app/Services/      Alerts, Warmth, Matcher, Contacts, Upload, ImportExport, Demo
app/Controllers/   one per module
app/Views/         PHP templates (layout, partials/modals, per module)
database/          schema.sql, seed.sql
config/            config.example.php (real config.php is git-ignored)
.10x/              spec, ADR, plan and role decision logs, QA/security reviews
```

## Security
Owner-only login (bcrypt, session hardening, 12h idle timeout, throttled after 6 failed attempts in 15 min); CSRF tokens on every POST; PDO prepared statements; output escaping; strict CSP and security headers; uploads re-encoded through GD into random-named JPEGs, with PHP execution disabled in `uploads/`; config kept outside the web root; CSV export guarded against formula injection; `robots.txt` blocks indexing.

## Backups
Settings → Export (JSON / CSV / vCard), plus cPanel → Backup for the MySQL database and `public/uploads`.
