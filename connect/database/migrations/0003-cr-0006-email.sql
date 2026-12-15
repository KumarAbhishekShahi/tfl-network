-- CR-0006: outgoing email (outbox, per-follow-up reminder, per-contact opt-out)
ALTER TABLE followups ADD COLUMN IF NOT EXISTS email_reminder_hours SMALLINT UNSIGNED NULL;
ALTER TABLE contacts ADD COLUMN IF NOT EXISTS email_optout TINYINT(1) NOT NULL DEFAULT 0;
CREATE TABLE IF NOT EXISTS outbox (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('digest','reminder','manual','test') NOT NULL DEFAULT 'manual',
  contact_id INT UNSIGNED NULL,
  followup_id INT UNSIGNED NULL,
  to_email VARCHAR(190) NOT NULL,
  to_name VARCHAR(190) NULL,
  subject VARCHAR(255) NOT NULL,
  body_text MEDIUMTEXT NOT NULL,
  body_html MEDIUMTEXT NULL,
  status ENUM('queued','sent','failed','cancelled','skipped') NOT NULL DEFAULT 'queued',
  send_after DATETIME NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(255) NULL,
  sent_at DATETIME NULL,
  dedupe_key VARCHAR(80) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_outbox_dedupe (dedupe_key),
  INDEX idx_outbox_due (status, send_after),
  INDEX idx_outbox_contact (contact_id),
  CONSTRAINT fk_ob_c FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL,
  CONSTRAINT fk_ob_f FOREIGN KEY (followup_id) REFERENCES followups(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
