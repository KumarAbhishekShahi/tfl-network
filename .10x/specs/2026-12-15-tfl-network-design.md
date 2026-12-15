# TFL Network — Design Spec (approved 2026-12-15)

**Product:** Private relationship CRM for The Final Leap, hosted at `connect.thefinalleap.top`.
**Goal:** Navigate the founder's network to get help for six pillars — Academy, Studio, Excellence, AI-SDLC, AI Adoption, Strategy Consulting (each on a `*.thefinalleap.top` subdomain).
**User:** One owner (single-user login).

## Features (v1)
1. People profiles: identity, contacts, what they do, expertise, how they can help (per pillar), how I can help them, strength 1–5, keep-in-touch cadence, birthday, referred-by, tags, photo
2. Organisations
3. Communication log (call/meeting/WhatsApp/email/LinkedIn/event/other) with summary, outcome, sentiment. Quick-log creates follow-up + commitments (on me / on them) + share items in one form
4. Commitments: owner = me | them, due date, status
5. Follow-ups/appointments: date-time, duration, location/link, agenda, prep notes, .ics export
6. In-app notifications: bell + toasts, polled every 60s; overdue/today/soon follow-ups, due commitments, opportunity next steps, going-cold contacts, birthdays, ask deadlines. Each alert carries context: on me / on them / to share. Done / Snooze 1d / Snooze 1w / Open
7. Share queue: to_them / from_them
8. Referrals/intros: requested → made → met → converted (+ stalled)
9. Opportunities pipeline: drag-and-drop kanban, pillar, source person, value, probability, next step
10. Projects with people
11. Pillar hubs with subdomain link, goal, asks, helpers, opportunities, health
12. "Who can help?" matching engine
13. Dashboard: KPIs, agenda, overdue, going cold, charts, activity
14. Warmth score (recency + frequency + strength)
15. Calendar (month)
16. Global search + Ctrl/Cmd-K command palette
17. Import CSV (LinkedIn/Google), export CSV/vCard/JSON backup
18. Security: bcrypt, CSRF, PDO prepared statements, session hardening, login throttling, config outside web root, upload hardening
19. Mobile responsive + installable PWA
20. Network graph (interactive), Mermaid flowcharts (referral chains, workflow guide, pipeline funnel), Chart.js charts, SVG illustrations, avatars, dark mode, demo data loader

## Visual design
Brand from logo: royal blue `#1F51C6`, amber `#EC8F10`, white. Deep navy sidebar `#0B1640`, soft canvas `#F4F6FB`, pillar accent colours. Plus Jakarta Sans. Rounded 16px cards, soft shadows, gradient hero banners, glass top bar, micro-animations. Dark mode.

## Out of scope (phase 2)
AI summaries/drafting, email digest, Google Calendar sync, WhatsApp/email ingestion, multi-user.
