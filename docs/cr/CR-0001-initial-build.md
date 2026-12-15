# CR-0001: Initial build — TFL Connect v1.0

| Field | Value |
|---|---|
| Status | Done (2026-12-15) |
| Raised | 2026-12-15 by Kumar Abhishek Shahi |
| Priority | P1 |
| Pillar(s) | All |
| Features | All ✅ items in docs/FEATURES.md |

## Summary
Network CRM to navigate the founder's network for The Final Leap: people, how they help, conversation log, commitments on me / on them, shares, referrals, opportunities, projects, pillar hubs, asks + matching, in-app reminders, network graph, charts and flowcharts, PWA.

## Acceptance criteria (abridged)
1. Given a logged conversation with promises and a next date, when saved, then commitments (me/them), share items and a follow-up exist and the contact's last-contacted is updated. → flows.sh
2. Given a follow-up within 3 days or overdue, when any page is open, then the bell shows a count and a pop-up with on me / on them / to share; snoozing hides it. → flows.sh + visual
3. Given a need, when searching "who can help", then people are ranked by expertise/help fit × warmth × closeness. → run.php
4. Every page renders without PHP notices; anonymous access is blocked; CSRF enforced; uploads safe; output escaped. → smoke.sh + flows.sh

## Design
See `.10x/specs/2026-12-15-tfl-network-design.md` and ADR-001.

## Sign-off
- [x] Tests green — 19 unit, 45 smoke, 17 flows
- [x] Security review — `.10x/reviews/2026-12-15-security-review.md`
- [x] Docs updated
