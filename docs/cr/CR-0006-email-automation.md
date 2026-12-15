# CR-0006: Send follow-ups and reminders by email (automatically)

| Field | Value |
|---|---|
| Status | Done (2026-12-16) |
| Raised | 2026-12-16 by owner |
| Priority | P1 |
| Pillar(s) | All |
| Features | NTF-01 (promoted from planned), EML-01..05 (new) |

## Summary
TFL Connect can email by itself: a **daily digest to the owner** (today's to-do), **reminder emails to contacts** before agreed meetings/calls, and **follow-up emails** the owner composes once (or from templates) and lets the system send now or later. Works on cPanel shared hosting through its SMTP account or PHP `mail()`; a cPanel cron job triggers the sender.

## Scope
**In:**
- `Services/Mailer`: dependency-free SMTP client (SSL/STARTTLS, AUTH LOGIN/PLAIN) with `mail()` fallback and a `log` transport for dev/tests; RFC-compliant headers (UTF-8 subject, text + HTML multipart, CRLF-injection-safe, Message-ID, Reply-To).
- `outbox` table: queued → sent / failed / cancelled, attempts, error, scheduled time; every outgoing message (manual or automatic) is recorded and visible on the person's profile and on a new `/outbox` page (retry, cancel).
- `Services/Notifier` (called by cron `tools/send-due.php`, also callable from the Settings page "Send now"): (a) daily digest at a configured hour; (b) reminders to contacts N hours before a follow-up that has "Email a reminder to <contact>" ticked and the contact has an email; (c) sends queued outbox rows whose time has come; retries with back-off (max 3).
- UI: follow-up form gets "Email reminder to contact" (+hours before); person page "Email" composes with templates (Follow-up after call, Thanks for the intro, Gentle nudge, Meeting confirmation) with merge fields `{first_name} {my_name} {topic}`; Today panel row has "Email" shortcut; "Send now" / "Schedule".
- Settings → Email: transport, SMTP host/port/security/user/password (stored in `settings`, password encrypted with a key derived from the app secret file), from name/address, digest on/off + hour, "Send test email", cron command shown with copy button.
- Safety: contacts are never emailed unless the owner ticked the option per follow-up or pressed Send; a per-day cap (default 30); unsubscribe/"stop" flag per contact (`email_optout`).

**Out:**
- No inbound email, no tracking pixels, no bulk campaigns, no third-party email API.

## Acceptance criteria
1. **Given** SMTP (or log transport) configured **When** I press "Send test email" **Then** I receive it / see it in the outbox.
2. **Given** digest enabled **When** cron runs at/after the hour and nothing was sent today **Then** exactly one digest is sent listing today's to-do; running again the same day sends none.
3. **Given** a follow-up with email reminder ticked **When** cron runs within the window **Then** one reminder is sent to the contact and recorded; never twice.
4. **Given** a composed email with a future time **When** cron runs after that time **Then** it is sent; failures retry then stay `failed` with the error shown.
5. **Given** a contact with `email_optout` or no email **Then** automatic mail is skipped and the reason recorded.
6. Header/body injection attempts (CR/LF in subject, name, address) are neutralised; all POSTs need CSRF; the SMTP password is never rendered in HTML or logs.
7. Daily cap is enforced.

## Design (architect)
- Files: `Services/Mailer.php`, `Services/Notifier.php`, `Services/MailTemplates.php`, `Controllers/MailController.php` (outbox, compose, settings test), views `mail/*`, settings section, `tools/send-due.php` (CLI only; blocked from web with the existing `tools/` rules).
- Routes: `GET /outbox`, `POST /outbox/{id}/retry`, `POST /outbox/{id}/cancel`, `POST /people/{id}/email` (compose/send/schedule), `POST /settings/email`, `POST /settings/email/test`, `POST /settings/email/run`.
- Schema / migration: `0003-cr-0006-email.sql` + schema.sql: `outbox`, `followups.email_reminder_hours`, `followups.reminder_sent_at`, `contacts.email_optout`.
- Secrets: SMTP password encrypted (sodium if present else openssl) with a key from `config/config.php` (`app_key`, generated on first save). Not committed.
- Cron (cPanel): `*/10 * * * * /usr/local/bin/php /home/USER/connect.thefinalleap.top/tools/send-due.php`.
- ADR needed? yes — ADR-005 (email architecture).

## Implementation notes (dev)
- The key for the encrypted SMTP password lives in `connect/config/mail.key` (created on first save; git-ignored; folder is web-blocked). `config/config.php` is untouched.
- Reminder dedupe key includes the scheduled time, so a rescheduled follow-up gets a fresh reminder.
- Digest is skipped when nothing needs doing (no empty mail). Reconnect nudges appear in the digest but are not counted as to-dos.
- A sent manual email creates an `email` conversation and updates last-contacted.
- Not covered by automated tests: real SSL/STARTTLS handshakes and real cPanel delivery (needs the owner's mailbox credentials) — use Settings → "Send test email" after configuring.

## Test plan (qa)
| AC | Test | File |
|---|---|---|
| 1,6 | unit: MIME build, header injection stripped, UTF-8 subject, merge fields | tests/run.php |
| 2,3,4,5,7 | unit with in-memory `log` transport: digest once/day, reminder once, retry/back-off, opt-out, cap | tests/run.php |
| 1,6 | flows: `/settings/email` saves, password not in HTML, test email lands in outbox, CSRF 403 | tests/flows.sh |
| UI | smoke `/outbox` | tests/smoke.sh |
| SMTP wire | optional integration against Mailpit (`docker compose --profile tools`) | tests/flows.sh (skipped if absent) |

## Sign-off
- [x] Tests green · [x] Security review (self) · [x] docs/.10x updated
