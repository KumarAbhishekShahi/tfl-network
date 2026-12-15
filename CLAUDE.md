# CLAUDE.md — TFL Connect

Read this first. It is the standing context for anyone (human or Claude) working in this repo from VS Code.

## What this is
**TFL Connect** (`connect.thefinalleap.top`) is the single-owner relationship CRM for **The Final Leap**. It maps who in the founder's network can help each pillar, tracks every conversation and every commitment (**on me / on them**), shares, referrals, opportunities, and pops reminders when follow-ups are due.
Pillars (seeded, editable): **Academy · Studio · Excellence · AI-SDLC · AI Adoption · Strategy Consulting**, each on `*.thefinalleap.top`.

## Stack and hard constraints
- PHP **8.1+** (Docker/CI run 8.3), MySQL/MariaDB, **no framework and no Composer**. Deploys by upload or git pull to **cPanel shared hosting**.
- Front end: vanilla JS (`public/assets/js/app.js`, `viz.js`) and one CSS design system (`public/assets/css/app.css`). **No build step.**
- Vendored libraries only (`public/assets/vendor/`): Chart.js 4.4.1, vis-network 9.1.9, Mermaid 10.9.1, Lucide 0.460.0. **Never add CDN links.** The CSP is `'self'`.
- Web root = `public/`. `app/`, `config/`, `database/` must stay outside it.

## Map
```
public/index.php         ALL routes (Router) + security headers + error handling
public/install.php       web installer → App\Services\Installer
app/Core/                DB (PDO helpers: q/all/one/val/insert/update/tx), Router, Auth, Csrf, View, helpers.php
app/Services/            Alerts (reminders), Warmth (score), Matcher (who-can-help), Contacts, Upload, ImportExport, Demo, Installer
app/Controllers/         one per module, thin
app/Views/               layout.php, partials/modals.php (quick-add forms), <module>/*.php
database/schema.sql      source of truth; database/migrations/NNNN-*.sql for changes (idempotent)
tests/                   run.php (unit), smoke.sh (every route), flows.sh (functional+security), run-all.sh
docs/                    FEATURES.md (feature IDs), cr/ (change requests), TEST-PLAN.md, CHANGELOG.md
.10x/                    spec, ADRs, per-role decision logs, status, handoff, reviews (team memory)
.claude/                 agents (roles), commands (workflows), skills, hooks, settings
```

## How we work: every change is a CR
1. **Raise:** `/new-cr <idea>` creates `docs/cr/CR-NNNN-slug.md` from `docs/cr/TEMPLATE.md`, with scope, affected feature IDs, acceptance criteria and a test plan. Status `Proposed`.
2. **Approve:** the owner approves the CR (status `Approved`). Don't code an unapproved CR.
3. **Implement:** `/implement-cr CR-NNNN`. Build only what the CR allows; existing colours, layout, text, behaviour and data stay unchanged unless the CR says otherwise.
4. **Test:** add or extend tests (unit in `tests/run.php`, routes in `smoke.sh`, behaviour in `flows.sh`), then run `/test`. Everything must be green.
5. **Record:** update `docs/FEATURES.md`, `docs/TEST-PLAN.md`, `docs/CHANGELOG.md`, `.10x/status.md`, the relevant `.10x/decisions/<role>/` file, and an ADR in `.10x/adrs/` if the architecture changed. CR status `Done`.
6. **Commit:** `CR-NNNN: <summary>` (Conventional style is fine too). CI must pass.

## Coding rules (non-negotiable)
- **SQL:** only via `DB::q/all/one/val/insert/update` with bound params. Never interpolate request data. Table and column names come only from code constants.
- **Output:** every dynamic value goes through `e()`. JSON in `<script>` uses `json_encode(..., JSON_HEX_TAG|JSON_HEX_AMP)`.
- **POST:** all state changes are POST. The Router enforces CSRF; fetch calls use `TFL.post()` (it sends `X-CSRF-Token`). No state-changing GET.
- **Auth:** routes are private by default. Only `/login` is public. Never add `true` (public) to a new route without a CR.
- **Uploads:** only through `App\Services\Upload` (re-encode, random name). Never store user-named files.
- **Validation:** whitelist enums (`opp_stages()`, `interaction_types()` …), clamp numbers, `nullable()` / `int_or_null()` for optional fields.
- **Views:** use helpers (`avatar()`, `pillar_chip()`, `icon()`, `empty_state()`, `contact_select()`, `due_label()`). Page JS goes inside `start_script()…end_script()`; vendor libraries via `need('chart.umd.min.js')`.
- **Design system:** brand blue `#1F51C6`, amber `#EC8F10`, navy `#0B1640`, Plus Jakarta Sans. Use CSS variables and existing components (`.card`, `.hero`, `.chip`, `.kpi`, `.list-item`, `.tabs`, `.k-card` …). Support dark mode (`[data-theme=dark]`) and mobile (≤980px, ≤640px).
- **Schema changes:** update `schema.sql` **and** add an idempotent migration in `database/migrations/`.
- **Alerts:** keys must stay deterministic (`fu:ID`, `cm:ID`, `op:ID:DATE`, `cold:ID:YYYYMM`, `bd:ID:YYYY`, `ask:ID`). The `alertAction` regex validates them.
- Keep controllers thin. Put business logic in `app/Services/` so it can be unit-tested.
- Never commit `config/config.php`, uploads, dumps or real contact data.

## Commands
| Task | Command |
|---|---|
| Docker stack (app + DB + Xdebug) | `make up` → http://localhost:8080 (owner@example.com / ChangeMe123!) |
| All tests in Docker | `make test` |
| Native dev server | `php -S 127.0.0.1:8080 -t public tools/dev-router.php` |
| Install / migrate (CLI) | `php tools/install-cli.php` (env: DB_*, ADMIN_*, LOAD_DEMO=1) |
| Quick tests (no server) | `tests/run-all.sh --quick` |
| Full tests | `BASE=… EMAIL=… PASS=… MYSQL_CMD="mysql -h… tfl_network" tests/run-all.sh` |
| DB browser | `docker compose --profile tools up -d` → http://localhost:8081 |

VS Code: **Terminal → Run Task** lists all of the above. **Run and Debug → "Listen for Xdebug (Docker)"**, then append `?XDEBUG_TRIGGER=1` to a URL.

## Roles (`.claude/agents/`)
`product-owner` (CRs, scope, acceptance) · `architect` (design, ADRs, data model) · `php-developer` (implementation) · `qa-engineer` (tests, regressions) · `security-reviewer` (threats, OWASP) · `devops` (Docker, CI, cPanel deploy). Use the right one for the job. The `/implement-cr` workflow chains them.

## Definition of done
CR approved → code follows the rules above → new or updated tests → `tests/run-all.sh` green locally or in Docker → CI green → docs, feature register, changelog and `.10x` state updated.
