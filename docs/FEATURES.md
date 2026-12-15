# Feature register

Stable IDs. Reference them in CRs, commits and tests. Status: ✅ live · 🧪 beta · 📝 planned.

| ID | Feature | Where | Tests | Status |
|---|---|---|---|---|
| **AUTH-01** | Owner login, bcrypt, session regenerate, 12h idle timeout | `Core/Auth`, `/login` | flows: anon redirect, API 401 | ✅ |
| AUTH-02 | Login throttling (6 / 15 min / IP) | `Core/Auth::throttled` | flows: throttle | ✅ |
| AUTH-03 | CSRF on every POST + fetch header | `Core/Csrf`, Router | flows: 403 | ✅ |
| AUTH-04 | Account settings (name, email, password) | `/settings/profile` | smoke | ✅ |
| **PPL-01** | People CRUD with photo upload | `/people*`, `Services/Contacts`, `Upload` | flows: create/upload/delete | ✅ |
| PPL-02 | "What they do", expertise, how they can help, how I can help | people form/profile | smoke | ✅ |
| PPL-03 | Pillar mapping (who helps which pillar) | `contact_pillars` | smoke | ✅ |
| PPL-04 | Tags, closeness 1–5, keep-in-touch cadence, birthday | people form | smoke | ✅ |
| PPL-05 | Grid/table views, filters (search, tag, pillar, warmth), sorts, archive | `/people` | smoke | ✅ |
| PPL-06 | Profile: hero, contact actions (call/WhatsApp/email/LinkedIn), tabs | `/people/{id}` | smoke, flows XSS | ✅ |
| PPL-07 | Warmth score + gauge + "going cold" | `Services/Warmth` | unit ×5 | ✅ |
| ORG-01 | Organisations (auto-created from people), people + pipeline per org | `/orgs*` | smoke | ✅ |
| **INT-01** | Conversation log (7 channels, outcome, sentiment, pillar, deal) | `/interactions` | smoke | ✅ |
| INT-02 | 30-second quick log → on-me/on-them commitments, shares, received, next follow-up | `InteractionController::store` | flows ×4 | ✅ |
| **CMT-01** | Commitments on me / on them, due dates, toggle | `/commitments`, `/api/commitments/*` | flows | ✅ |
| SHR-01 | Share queue (to them / from them) | `/shares`, `/api/shares/*` | flows | ✅ |
| **FUP-01** | Follow-ups/meetings with agenda, prep, location, status | `/followups*` | smoke | ✅ |
| FUP-02 | .ics export with 15-min alarm | `/followups/{id}/ics` | smoke | ✅ |
| FUP-03 | "Done — log it" closes follow-up via quick log | modal prefill `complete_followup_id` | — | ✅ |
| **ALR-01** | Reminder engine (follow-ups, commitments, deal next steps, cold, birthdays, asks) | `Services/Alerts` | flows: alerts present | ✅ |
| ALR-02 | Bell badge, drawer with filters, pop-up toasts, 60s polling | `app.js` | visual | ✅ |
| ALR-03 | Context on alerts: on me / on them / to share | `Alerts::contextLoader` | visual | ✅ |
| ALR-04 | Done / snooze 1d / 1w / dismiss, persisted by deterministic key | `/api/alerts/action` | flows: snooze | ✅ |
| ALR-05 | Optional desktop (browser) notifications | `app.js` | manual | ✅ |
| **REF-01** | Referrals: requested → made → met → converted / stalled | `/referrals`, `/api/referrals/*` | smoke | ✅ |
| REF-02 | Referral chain + who-introduced-whom Mermaid diagrams, top connectors | referrals, profile | smoke | ✅ |
| **OPP-01** | Opportunities CRUD (type, pillar, source, org, value, probability, next step) | `/opportunities*` | smoke | ✅ |
| OPP-02 | Drag-and-drop kanban + stage API (won=100%, lost=0%) | `/api/opportunities/{id}/stage` | flows ×2 | ✅ |
| OPP-03 | Pipeline KPIs (open, weighted, won, win rate) | opportunities index | smoke | ✅ |
| PRJ-01 | Projects with team members + roles | `/projects*` | smoke | ✅ |
| **PIL-01** | Hubs (pillars): site link, goal, helpers, asks, deals, projects; stats roll up sub-hubs (CR-0004) | `/pillars/{slug}`, `Services/Hubs` | smoke, unit, flows | ✅ |
| PIL-02 | Add / edit / archive / delete hubs; icon, colour, parent, optional site address (CR-0004) | `POST /pillars*` | unit ×9, flows ×9 | ✅ |
| PIL-03 | Consulting hub with Strategy Consulting + AI Adoption as sub-hubs on `thefinalleap.top` (CR-0004) | migration `0001-cr-0004-hubs.sql` | flows | ✅ |
| PIL-02 | Pillar health score | `PillarController::stats` | smoke | ✅ |
| ASK-01 | Asks with keywords, deadline, outreach tracker (shortlisted/asked/yes/no) | `/asks*` | smoke | ✅ |
| **MAT-01** | "Who can help?" matching (fit × warmth × closeness, why-matched) | `Services/Matcher`, `/match` | unit ×4 | ✅ |
| **DSH-01** | Dashboard: hero, KPIs, agenda, needs attention, pillars, 4 charts, cold, on-me/them, recent | `/` | smoke + visual | ✅ |
| NET-01 | Interactive network map (vis-network, no physics), hub filter, find anyone, side panel, expand connections (CR-0003) | `/network`, `/api/network*` | smoke, flows | ✅ |
| NET-02 | Materialised graph store: `graph_edges` + cached server-side layout, auto-rebuilt on data change, ETag (CR-0003, ADR-004) | `Services/Graph` | unit ×5, flows ×7 | ✅ |
| NET-03 | Reusable renderer (`graph.js`) — hub page "Who powers…" mini-map (CR-0003) | `assets/js/graph.js` | smoke | ✅ |
| DSH-02 | "Today" panel: overdue → due today → reconnect nudges, tick/snooze/email inline, progress bar, next-best-action hints (CR-0005) | `Services/Today`, `/` | unit ×7, flows ×4 | ✅ |
| UX-04 | Keyboard shortcuts (`/` search, `n` quick add, `g d/p/f/c/o/m/n/k`), People "overdue / never contacted" filters and pagination (60/page) (CR-0005) | `app.js`, `/people?due=` | smoke, flows | ✅ |
| NTF-01 | Daily "Today" email digest to the owner, sent by cron (CR-0006) | `Services/Notifier`, `tools/send-due.php` | unit, mail.php | ✅ |
| EML-01 | Mailer: SMTP (SSL/STARTTLS/AUTH), PHP mail(), log transport; header-injection safe, UTF-8, multipart (CR-0006) | `Services/Mailer` | unit ×9, mail.php (fake SMTP) | ✅ |
| EML-02 | Outbox: every email recorded; queued/sent/failed/skipped/cancelled; retry with back-off, cancel (CR-0006) | `/outbox`, `outbox` table | flows, mail.php | ✅ |
| EML-03 | Reminder emails to contacts N hours before a follow-up (opt-in per follow-up, once only) (CR-0006) | `Notifier::queueReminders` | mail.php, flows | ✅ |
| EML-04 | Compose to a person with templates + send now / later; logged as a conversation (CR-0006) | `POST /people/{id}/email`, `MailTemplates` | flows, unit | ✅ |
| EML-05 | Safety: per-contact opt-out, daily cap, encrypted SMTP password, CSRF (CR-0006) | settings → Email | flows, mail.php, unit | ✅ |
| CAL-01 | Month calendar (meetings, commitments, deal steps, birthdays) | `/calendar` | smoke | ✅ |
| SRC-01 | Global search page + Ctrl/⌘-K command palette | `/search`, `/api/search` | smoke | ✅ |
| **DAT-01** | CSV import (LinkedIn/Google/generic) with dedupe + tag | `Services/ImportExport` | unit ×6, flows | ✅ |
| DAT-02 | Export CSV (injection-safe), vCard, full JSON backup | `/settings/export/*` | flows, smoke | ✅ |
| DAT-03 | Demo data load / clear | `Services/Demo` | smoke | ✅ |
| UX-01 | Design system (brand colours, dark mode, responsive, animations) | `app.css` | visual | ✅ |
| UX-02 | PWA (manifest, icons, static-asset service worker) | `connect/manifest.json`, `sw.js` | manual | ✅ |
| UX-03 | Guide page with flowcharts | `/guide` | smoke | ✅ |
| OPS-01 | Web installer + CLI installer + idempotent migrations | `Services/Installer` | CI | ✅ |
| OPS-02 | Docker stack (app+Xdebug, MariaDB, phpMyAdmin) | `docker-compose.yml` | CI docker job | ✅ |
| OPS-03 | GitHub Actions CI (native + docker) | `.github/workflows/ci.yml` | — | ✅ |
| OPS-04 | Single `connect/` folder = subdomain docroot; internal folders blocked (CR-0002) | `connect/.htaccess`, `*/.htaccess`, dev-router | flows: 10 blocked paths | ✅ |

## Planned (phase 2)
| ID | Feature | Status |
|---|---|---|
| AI-01 | AI summary of a conversation + drafted follow-up message | 📝 |
| CAL-02 | Google Calendar two-way sync | 📝 |
| AUTH-05 | TOTP two-factor login | 📝 |
| INT-03 | WhatsApp / email ingestion into conversations | 📝 |
