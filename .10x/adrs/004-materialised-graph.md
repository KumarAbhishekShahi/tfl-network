# ADR-004: Materialised graph in MySQL instead of a graph database

**Status:** Accepted  **Date:** 2026-12-16  **Feature:** NET-02 / CR-0003

## Context
The network map took very long with ~1,700 contacts. The cost was the browser: one base64 SVG per node and 250 physics iterations. Owner suggested a lightweight graph database. Hard constraints: PHP + MySQL on cPanel shared hosting, no Composer, upload one folder (ADR-001/003).

## Decision
Keep the graph as data we already own, pre-computed:
- `graph_edges` (adjacency list, indexed both ways) gives O(degree) neighbour queries.
- `graph_cache` stores the node set with a **server-computed layout** (hubs on a ring sized to their clusters, people on a sunflower spiral around their primary hub).
- A cheap signature (counts, latest update times, hub structure, current date) decides when to rebuild; callers never manage staleness. A Refresh button forces it.
- Browser draws final coordinates (physics off), loads the closest 150 people by default, and fetches neighbours / search hits on demand. API responses carry an ETag.

## Alternatives Considered
| Alternative | Pros | Cons | Why Not |
|---|---|---|---|
| Neo4j / Memgraph / Redis Graph | True graph queries | Cannot run on cPanel shared hosting; new server to run and secure | Violates deployment model |
| SQLite graph file | No server | Second datastore; no benefit at this scale | Complexity without gain |
| Keep browser physics, reduce nodes | No backend work | Still slow when "show all"; unstable layouts | Does not fix root cause |

## Consequences
+ 1,700 contacts: cold rebuild 175 ms, cached default view 5 ms / 29 KB.
+ Same service can feed any page that needs relationships.
− Layout is deterministic but not "organic"; clusters are readable rather than force-directed.
− Graph is eventually consistent within one request (signature check) — acceptable for a single-owner CRM.
