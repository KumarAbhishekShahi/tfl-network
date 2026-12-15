---
name: tfl-capture
description: Turn raw pasted notes about people, calls, meetings, promises, follow-ups, referrals, opportunities or asks into TFL Connect database rows with one script call — no build, no code reading. Use when the user says "update this for <person>", pastes meeting/call notes, a visiting card, or a list of things someone is helping with, or asks to log/add/record anything in the CRM.
---
# TFL Connect — capture raw input → DB

Cheap path: **do not read the schema, app code or docs.** Everything needed is here. Only include keys that the input actually supports (omit the rest; the template is a menu, not a form).

## Steps
1. **Resolve the person** (skip if creating a new one): `RUN --find "name"` → `id | name | org | city`. Several hits → use the id; ask the user only if truly ambiguous.
2. **Build one JSON object** from the raw text using `template.json` (see keys below). Use `"contact": <id>` when known. Several people → a JSON array of objects.
3. **Dry-run, then save** (same payload; `--dry` validates and rolls back):
   `RUN --dry < payload.json` then `RUN < payload.json`
4. Reply with the script's one-line-per-entry output. Nothing else to verify.

`RUN` (Docker stack up; repo is mounted into the `app` container, DB creds come from its env):
```
MSYS_NO_PATHCONV=1 docker compose exec -T app php /var/www/html/.claude/skills/tfl-capture/capture.php
```
Write the payload with a heredoc piped in: `... capture.php <<'JSON' ... JSON` (use `-T` as above; no temp file needed).
No Docker? run `php .claude/skills/tfl-capture/capture.php` with `DB_HOST/DB_PORT/DB_NAME/DB_USER/DB_PASS` set (docker defaults: host `127.0.0.1`, port `3308` or `3307`, `tfl_network`, `tfl`, `tflpass`).

## Field-fitting rules (how to map raw text)
- "X is helping with / can help with …" → `update.how_they_help` (one line, numbered if several) **and** each item as `commitments` with `owner:"them"`.
- "I will / I need to …" → `commitments` `owner:"me"`. "send/share link/deck" → `shares` (`to_them`/`from_them`).
- "call/met/spoke on <date> about …" → `interaction` (summary = 1–2 sentences; outcome = result/next). Sets last-contacted.
- Dates: absolute `YYYY-MM-DD` (convert "next Friday" using today's date). Time-specific meeting/call → `followups`; date-only promise → commitment `due`.
- "introduced me to / can refer …" → `referrals` on the referrer. A deal/gig/lead → `opportunity`; a need we are looking to fill → `ask`.
- Business of the person → `update.what_they_do`/`expertise`; where/how met → `create.how_met`; leftovers → `notes_append`.
- Pillars (exact): Academy, Studio, Excellence, AI-SDLC, AI Adoption, Strategy Consulting. Tag `pillars` only when the topic clearly belongs.
- `strength` 1–5 (relationship), `sentiment` -1/0/1. Don't invent values; leave unknown fields out.
- New person: `"contact":{"name":"…","org":"…","phone":"…",…}`. The script refuses if a same-name contact exists (returns ids) — use the id, or add `"force":true` only if it is truly a different person.

## Guarantees / limits
- One transaction per call: any error ⇒ nothing saved, message names the problem (bad enum, unknown pillar, ambiguous contact).
- Idempotent for commitments, shares, followups, opportunities: re-running the same payload skips duplicates.
- Insert/update only — no deletes, no edits to existing commitments/interactions (do those in the app UI). `update` replaces the field value, so merge with the existing text first when appending (or use `notes_append`).
- Local DB only. Data for the live server must be entered there (UI or Import) — say so if asked.
- Never echo phone/email back in summaries beyond what the user gave.
