# CR-0005: "Today" to-do on the dashboard and friendlier daily use

| Field | Value |
|---|---|
| Status | Done (2026-12-16) |
| Raised | 2026-12-16 by owner |
| Priority | P1 |
| Pillar(s) | All |
| Features | DSH-01 (changed), DSH-02 (new), UX-04 (new) |

## Summary
Open the app and immediately see **what to do today**: one prioritised, tickable list built from everything due, plus quick actions (done, snooze, email, log) without leaving the page.

## Scope
**In:**
- **Today panel** at the top of the dashboard: overdue → due today → meetings/calls today → commitments on me due → deal next-steps due → people to reconnect (max 5) → birthdays. Each row: checkbox (marks done where applicable), person, why, and inline actions (Snooze 1d/3d/7d, Email, Open). Progress bar "3 of 8 done today". "All clear 🎉" empty state with a suggested next best action.
- Today panel reuses `Alerts` (keys unchanged) via `Services/Today`, so the bell and the panel agree.
- "Next best action" suggestions: one-line recommendations (oldest promise to someone, hottest cold contact, ask with no outreach).
- Quick wins: keyboard shortcut hints (`g d`, `n` quick add, `/` search) shown in the palette; dashboard hero text counts link to the filtered lists; people list "Never contacted" and "Overdue to contact" filters; empty states with a primary action on lists.
- Sidebar highlights today's count on Dashboard.

**Out:**
- No change to alert rules, keys or snooze storage; no removal of existing dashboard blocks (they move below Today).

## Acceptance criteria
1. Dashboard shows Today with items sorted overdue → today → soon → nudges; each is actionable inline.
2. Ticking a commitment/follow-up marks it done without a page reload and updates progress.
3. Snooze removes the row and persists (same `alert_state`).
4. With nothing due, an encouraging empty state with a suggestion appears.
5. Counts in the hero equal counts in the panel and the bell.
6. Works at ≤980px and ≤640px and in dark mode.

## Design (architect)
- Files: `Services/Today.php` (pure ordering/limits + progress, unit-tested), `DashboardController`, `Views/dashboard/index.php`, `Views/people/index.php` (filters), `app.css` (`.today*`), existing `TFL.post()` for actions.
- Routes: none new for the panel (reuses `/api/*/done`, `/api/alerts/action`); `GET /people?due=never|overdue`.
- Schema: none.
- ADR: no.

## Implementation notes (dev)
Dropped from scope: sidebar count badge on Dashboard (duplicated existing badges) and hero-count links. Added instead: People pagination (the list rendered all 1,700 rows), keyboard shortcuts. Alerts now carry `cid` so rows can offer Email (wired in CR-0006).

## Test plan (qa)
| AC | Test | File |
|---|---|---|
| 1,5 | unit: `Today::build` ordering, caps, progress | tests/run.php |
| 1–4 | smoke: `/` contains Today markers; flows: done/snooze via API | smoke, flows |
| people filters | smoke `/people?due=overdue`, `?due=never` | smoke |

## Addendum (2026-12-16): mobile layout
On phones the single-row Today item left the title only a sliver of width. At ≤640px each row is now a CSS grid: tick + avatar + full-width, wrapping title/date on the first line; status badge and Email/Snooze buttons (36px touch targets) on the second. No markup, route or behaviour change. Verified by: CSS-only change, desktop rules untouched; visual check on a 390px viewport.

## Sign-off
- [x] Tests green · [x] Security review (self) · [x] docs/.10x updated
