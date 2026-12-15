# ADR-005: Email via outbox table + cPanel cron (no queue server, no libraries)

**Status:** Accepted  **Date:** 2026-12-16  **Feature:** EML-01..05, NTF-01 / CR-0006

## Context
Owner wants follow-ups and reminders emailed automatically, on cPanel shared hosting: PHP only, no Composer, no long-running workers, cron available.

## Decision
- **Outbox table** is the single source of truth for outgoing mail (queued → sent / failed / skipped / cancelled). UI, digest and reminders all enqueue; one function (`Notifier::sendDue`) delivers.
- **Cron** runs `tools/send-due.php` every ~10 minutes: queue digest (once/day via dedupe key), queue reminders (once per follow-up time), send due rows, retry with back-off (10 min × 4^n, 3 tries).
- **Mailer** is ~200 lines of PHP: MIME builder + SMTP client (SSL/STARTTLS, AUTH LOGIN) + `mail()` fallback + `log` transport for dev/tests.
- **Safety:** nothing is emailed to a person unless the owner ticks it per follow-up or presses Send; per-contact opt-out; daily cap; header-injection stripping; SMTP password AES-256-GCM encrypted with a key in `config/mail.key`.
- Docker: `scheduler` service loops the same script; Mailpit (tools profile) catches mail for visual checks.

## Alternatives Considered
| Alternative | Pros | Cons | Why Not |
|---|---|---|---|
| PHPMailer / Symfony Mailer | Battle-tested | Needs Composer/vendor folder | Violates no-Composer rule |
| Third-party API (SendGrid, SES) | Deliverability | New account, keys, CSP/outbound dependency | Owner has cPanel mailboxes |
| Send inline during requests only | Simple | No digest/reminders when owner is away; slow pages | Fails "by itself" |
| Long-running worker | Instant | Not possible on shared hosting | Infeasible |

## Consequences
+ Works wherever cron works; every email is auditable in `/outbox`.
+ Idempotent: running cron twice, or by hand, never double-sends.
− Delivery latency up to the cron interval (10 min) for scheduled/reminder mail; manual "Send" is immediate.
− Real SSL/STARTTLS paths are verified manually (Send test email), not in CI.
