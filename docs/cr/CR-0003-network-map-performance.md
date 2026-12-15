# CR-0003: Fast network map (materialised graph + server-side layout)

| Field | Value |
|---|---|
| Status | Done (2026-12-16) |
| Raised | 2026-12-16 by owner |
| Priority | P1 |
| Pillar(s) | All |
| Features | NET-01 (changed), NET-02 (new), NET-03 (new) |

## Summary
The network map takes very long to open with ~1,700 contacts. It will open instantly: the graph is kept as a lightweight, pre-computed adjacency store inside the existing MySQL database, laid out on the server, and drawn by the browser without a physics simulation. The same graph service feeds every place that needs relationships (map, pillar hub, person "connections").

## Motivation
Today `/api/network` loads every contact, builds one base64 SVG avatar per node and sends ~1,700 nodes to vis-network, which then runs 250 iterations of ForceAtlas2 physics in the browser. That is the cost, not the database.

## Decision on "graph database"
A separate graph database (Neo4j, Memgraph, Redis Graph…) cannot run on cPanel shared hosting and would break the "no framework, no Composer, upload one folder" constraint (CLAUDE.md, ADR-001). At this scale (thousands of nodes, a star-shaped graph around one owner) a dedicated engine is also unnecessary. We use a **materialised graph in MySQL** (`graph_edges` adjacency table + cached layout snapshot) — the same trade-off a graph DB makes (pre-joined neighbours, O(degree) traversal) with zero new infrastructure. See ADR-004.

## Scope
**In:**
- `Services/Graph`: builds nodes/edges (you → people → hubs, referrals, shared organisation), stores edges in `graph_edges` and a layout snapshot in `graph_cache`; auto-rebuilds when its signature (counts + latest update times) changes; manual "Rebuild" button.
- Server-side deterministic layout (hubs on a ring, people on sunflower spirals around their primary hub) — no browser physics, so first paint is immediate.
- Progressive loading: default view = top N (150) people by closeness/warmth plus all hubs; "Show everyone" toggle; click a node to expand its neighbours (`/api/network/node/{id}`); search finds anyone even if not drawn and pulls them in.
- Lightweight nodes (coloured dots with initials drawn by vis `dot`/`circularImage` only for uploaded photos); no base64 SVG per node. Payload is compact arrays and gzip-friendly.
- Reuse: pillar hub page gets a small "Connections" map; person profile gets "Introduced by / introduced / shares organisation" from `Graph::neighbours()`.
- New `/api/network` response is cached (ETag + `Cache-Control: private, max-age=60`).

**Out:**
- Any new vendored library, any external service, any change to scoring (Warmth) or to which relationships exist.
- Existing colours / legend text remain.

## Acceptance criteria
1. **Given** 1,700 contacts **When** `/api/network` is requested (warm cache) **Then** it returns in < 300 ms and < 400 KB with ≤ 160 nodes by default.
2. **Given** the map page **When** it opens **Then** nodes render at their final positions with no physics stabilisation step.
3. **Given** a contact is added/archived/re-pillared **When** the map is next requested **Then** it reflects the change without manual action (signature rebuild).
4. **Given** I search for a person not currently drawn **When** I select them **Then** they and their neighbours are loaded and focused.
5. **Given** a node **When** I click "Expand" **Then** its neighbours are added.
6. Pillar filter and the legend still work; unauthenticated access is 401; no state-changing GET.

## Design (architect)
- Files: `app/Services/Graph.php`, `Controllers/ExploreController` (thin: `network`, `networkData`, `networkNode`, `networkRebuild`), `Views/explore/network.php`, `Views/pillars/show.php`, `Views/people/show.php`, `assets/js/` inline via `start_script`.
- Routes: `GET /api/network`, `GET /api/network/node/{id}`, `POST /api/network/rebuild`.
- Schema / migration: `0001-cr-0003-graph.sql` + `schema.sql`: `graph_edges(from_key,to_key,kind,weight)`, `graph_cache(k,sig,payload MEDIUMTEXT)`.
- Alerts / keys: none.
- Risks: stale cache (mitigated by signature); layout overlap for very large clusters (mitigated by spiral spacing and top-N default).
- ADR needed? yes — ADR-004.

## Test plan (qa)
| AC | Test | File |
|---|---|---|
| 1,2 | unit: layout is deterministic, finite, no two nodes share a point; payload size; default cap | tests/run.php |
| 3 | unit: signature changes when data changes | tests/run.php |
| 4,5 | flows: `/api/network/node/{id}` returns neighbours; unknown id 404 | tests/flows.sh |
| 6 | smoke `/network`, `/api/network`, rebuild POST needs CSRF | tests/smoke.sh, flows.sh |

## Implementation notes (dev)
Default view = 150 closest people; "Show everyone" draws all 1,701 nodes with labels revealed on zoom. Person profile keeps its existing referral diagram and colleagues list (it already covers introduced-by / same-org), so only the hub page received the new mini-map. Measured on real data: cold rebuild 175 ms, cached default view 5 ms (158 nodes, 29 KB), full view 244 KB, zero overlapping points.

## Sign-off
- [x] Tests green (local/Docker + CI)
- [x] Security review done
- [x] FEATURES / TEST-PLAN / CHANGELOG / .10x updated
