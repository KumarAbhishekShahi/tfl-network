# CR-0004: Add / edit / archive hubs; Consulting hub with Strategy Consulting and AI Adoption inside it

| Field | Value |
|---|---|
| Status | Done (2026-12-16) |
| Raised | 2026-12-16 by owner |
| Priority | P1 |
| Pillar(s) | All (Consulting) |
| Features | PIL-01 (changed), PIL-02 (new), PIL-03 (new) |

## Summary
There is no way to add a hub (pillar). Owners can add, edit, reorder and archive hubs, and hubs can have sub-hubs. **Strategy Consulting** and **AI Adoption** become sub-hubs of a new **Consulting** hub, and none of them has its own subdomain: they all point to `thefinalleap.top`.

## Motivation
The Final Leap site is `thefinalleap.top`; only Academy/Studio/Excellence/AI-SDLC have (or may have) their own address. Today the six hubs are fixed, each with a mandatory subdomain, and new ones cannot be created.

## Scope
**In:**
- "Add hub" button + form on `/pillars` (name, slug, colour, icon from allow-list, tagline, goal, site address, parent hub).
- Edit hub (already partly there) gains parent, icon, sort order and archive/restore; delete only when nothing references it (otherwise archive).
- `pillars.parent_id`, `pillars.archived`. Site address is a free host/path (`thefinalleap.top`, `thefinalleap.top/consulting`, `academy.thefinalleap.top`), optional.
- Migration: create **Consulting** hub (`thefinalleap.top`); set `strategy` and `aiadoption` parent = consulting and their site address = `thefinalleap.top` (rows and tags preserved).
- Consulting stats, helpers, asks, deals roll up its sub-hubs (hub page and `/pillars` card show sub-hubs as chips). Pillar pickers (people, asks, opps…) list hubs grouped "Consulting › Strategy Consulting".
- Archived hubs disappear from pickers/sidebar but keep their history.
- Seed + installer + demo data use the new structure; sidebar lists top-level hubs with sub-hubs indented.

**Out:**
- Other hubs' names, colours and subdomains remain unchanged. Contacts keep their existing hub tags (no data re-tagging).

## Acceptance criteria
1. **Given** `/pillars` **When** I click Add hub and submit a valid form **Then** the hub exists, appears in pickers and the sidebar.
2. **Given** a duplicate/invalid slug, colour, icon or parent loop **Then** it is rejected with a message and nothing is saved.
3. **Given** the migration ran **Then** Consulting exists, Strategy Consulting and AI Adoption are under it with site `thefinalleap.top`, and no contacts/deals/asks lost their hub.
4. **Given** the Consulting hub page **Then** it shows helpers/asks/deals of itself and both sub-hubs.
5. **Given** a hub with data **When** I delete it **Then** it is archived instead; an empty hub can be deleted.
6. Migration is idempotent; re-running changes nothing.

## Design (architect)
- Files: `Controllers/PillarController` (+`store`, `archive`, `destroy`), `Services/Hubs` (tree, descendants, validation), `Views/pillars/*`, `Views/layout.php`, `Views/partials/modals.php` (pickers), `Core/helpers.php` (`pillars()` unchanged for flat lookups; new `pillar_tree()`, `pillar_label()`, `hub_icons()`), seed.sql, Demo.
- Routes: `POST /pillars` (create), `POST /pillars/{slug}/archive`, `POST /pillars/{slug}/delete`; `POST /pillars/{slug}` extended.
- Schema / migration: `0002-cr-0004-hubs.sql` + schema.sql + seed.sql.
- Risks: roll-ups must not double count a contact tagged to parent and child (use `COUNT(DISTINCT)`).
- ADR needed? no (data-model note in decisions/architect).

## Implementation notes (dev)
Migration is guarded by `settings.cr0004_applied` so it never undoes later edits. Pillar filters on People/Opportunities/Conversations and Matcher bonuses include sub-hubs. Hubs without a bespoke illustration use `pillar-default.svg`. Existing contacts keep their Strategy / AI Adoption tags.

## Test plan (qa)
| AC | Test | File |
|---|---|---|
| 1,2,5 | flows: create hub, duplicate slug rejected, bad colour/icon/parent rejected, delete non-empty → archived | tests/flows.sh |
| 3,6 | flows (SQL): Consulting parent of strategy/aiadoption, site address; migrate twice | tests/flows.sh |
| 4 | unit: `Hubs::descendantIds`, loop detection | tests/run.php |

## Sign-off
- [x] Tests green · [x] Security review (self) · [x] docs/.10x updated
