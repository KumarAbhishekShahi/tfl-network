# DBA
18 InnoDB utf8mb4 tables; FKs cascade from contacts to interactions/commitments/followups/shares/referrals; SET NULL for optional links.
Indexes: contacts(name, org, referred_by), interactions(contact_id, occurred_at), commitments(status, due_date), followups(status, scheduled_at), opportunities(stage), login_attempts(ip, attempted_at).
Migration: schema.sql is idempotent (CREATE IF NOT EXISTS); seed uses INSERT IGNORE.
