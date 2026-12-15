-- TFL Network schema (MySQL 5.7+/MariaDB 10.3+), utf8mb4
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_time (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pillars (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  subdomain VARCHAR(190) NOT NULL DEFAULT '',
  color VARCHAR(9) NOT NULL DEFAULT '#1F51C6',
  icon VARCHAR(40) NOT NULL DEFAULT 'sparkles',
  tagline VARCHAR(255) NULL,
  goal TEXT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  parent_id INT UNSIGNED NULL,
  archived TINYINT(1) NOT NULL DEFAULT 0,
  INDEX idx_pillar_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS organisations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  industry VARCHAR(120) NULL,
  website VARCHAR(255) NULL,
  city VARCHAR(120) NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_org_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contacts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NULL,
  photo VARCHAR(120) NULL,
  org_id INT UNSIGNED NULL,
  role VARCHAR(150) NULL,
  city VARCHAR(120) NULL,
  phone VARCHAR(40) NULL,
  whatsapp VARCHAR(40) NULL,
  email VARCHAR(190) NULL,
  linkedin VARCHAR(255) NULL,
  website VARCHAR(255) NULL,
  how_met VARCHAR(255) NULL,
  referred_by_id INT UNSIGNED NULL,
  what_they_do TEXT NULL,
  expertise TEXT NULL,
  how_they_help TEXT NULL,
  how_i_help TEXT NULL,
  strength TINYINT UNSIGNED NOT NULL DEFAULT 3,
  cadence_days SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  birthday DATE NULL,
  notes TEXT NULL,
  last_contacted_at DATETIME NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  archived TINYINT(1) NOT NULL DEFAULT 0,
  email_optout TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_contact_name (first_name, last_name),
  INDEX idx_contact_org (org_id),
  INDEX idx_contact_ref (referred_by_id),
  CONSTRAINT fk_contact_org FOREIGN KEY (org_id) REFERENCES organisations(id) ON DELETE SET NULL,
  CONSTRAINT fk_contact_ref FOREIGN KEY (referred_by_id) REFERENCES contacts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tags (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_tags (
  contact_id INT UNSIGNED NOT NULL,
  tag_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (contact_id, tag_id),
  CONSTRAINT fk_ct_c FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
  CONSTRAINT fk_ct_t FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_pillars (
  contact_id INT UNSIGNED NOT NULL,
  pillar_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (contact_id, pillar_id),
  CONSTRAINT fk_cp_c FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cp_p FOREIGN KEY (pillar_id) REFERENCES pillars(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS opportunities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  type VARCHAR(40) NOT NULL DEFAULT 'project',
  pillar_id INT UNSIGNED NULL,
  source_contact_id INT UNSIGNED NULL,
  org_id INT UNSIGNED NULL,
  value DECIMAL(14,2) NOT NULL DEFAULT 0,
  probability TINYINT UNSIGNED NOT NULL DEFAULT 20,
  stage VARCHAR(20) NOT NULL DEFAULT 'identified',
  next_step VARCHAR(255) NULL,
  next_step_date DATE NULL,
  notes TEXT NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_opp_stage (stage),
  CONSTRAINT fk_opp_p FOREIGN KEY (pillar_id) REFERENCES pillars(id) ON DELETE SET NULL,
  CONSTRAINT fk_opp_c FOREIGN KEY (source_contact_id) REFERENCES contacts(id) ON DELETE SET NULL,
  CONSTRAINT fk_opp_o FOREIGN KEY (org_id) REFERENCES organisations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS interactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contact_id INT UNSIGNED NOT NULL,
  type VARCHAR(20) NOT NULL DEFAULT 'call',
  occurred_at DATETIME NOT NULL,
  summary TEXT NOT NULL,
  outcome TEXT NULL,
  sentiment TINYINT NOT NULL DEFAULT 0,
  pillar_id INT UNSIGNED NULL,
  opportunity_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_int_contact (contact_id, occurred_at),
  CONSTRAINT fk_int_c FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
  CONSTRAINT fk_int_p FOREIGN KEY (pillar_id) REFERENCES pillars(id) ON DELETE SET NULL,
  CONSTRAINT fk_int_o FOREIGN KEY (opportunity_id) REFERENCES opportunities(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commitments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contact_id INT UNSIGNED NOT NULL,
  interaction_id INT UNSIGNED NULL,
  owner ENUM('me','them') NOT NULL DEFAULT 'me',
  title VARCHAR(255) NOT NULL,
  due_date DATE NULL,
  status ENUM('open','done','dropped') NOT NULL DEFAULT 'open',
  done_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cm_status (status, due_date),
  CONSTRAINT fk_cm_c FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_i FOREIGN KEY (interaction_id) REFERENCES interactions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS followups (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contact_id INT UNSIGNED NOT NULL,
  kind ENUM('meeting','call','followup') NOT NULL DEFAULT 'followup',
  title VARCHAR(190) NOT NULL,
  scheduled_at DATETIME NOT NULL,
  duration_min SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  location VARCHAR(255) NULL,
  agenda TEXT NULL,
  prep_notes TEXT NULL,
  email_reminder_hours SMALLINT UNSIGNED NULL,
  status ENUM('scheduled','done','cancelled') NOT NULL DEFAULT 'scheduled',
  outcome TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_fu_status (status, scheduled_at),
  CONSTRAINT fk_fu_c FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS share_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contact_id INT UNSIGNED NOT NULL,
  direction ENUM('to_them','from_them') NOT NULL DEFAULT 'to_them',
  title VARCHAR(255) NOT NULL,
  url VARCHAR(500) NULL,
  notes TEXT NULL,
  status ENUM('pending','done') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sh_c FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS referrals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  referrer_id INT UNSIGNED NOT NULL,
  referred_id INT UNSIGNED NULL,
  referred_name VARCHAR(190) NULL,
  purpose VARCHAR(255) NULL,
  pillar_id INT UNSIGNED NULL,
  status ENUM('requested','made','met','converted','stalled') NOT NULL DEFAULT 'requested',
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rf_a FOREIGN KEY (referrer_id) REFERENCES contacts(id) ON DELETE CASCADE,
  CONSTRAINT fk_rf_b FOREIGN KEY (referred_id) REFERENCES contacts(id) ON DELETE SET NULL,
  CONSTRAINT fk_rf_p FOREIGN KEY (pillar_id) REFERENCES pillars(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  pillar_id INT UNSIGNED NULL,
  status ENUM('idea','active','on_hold','done') NOT NULL DEFAULT 'idea',
  description TEXT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pr_p FOREIGN KEY (pillar_id) REFERENCES pillars(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS project_contacts (
  project_id INT UNSIGNED NOT NULL,
  contact_id INT UNSIGNED NOT NULL,
  role VARCHAR(120) NULL,
  PRIMARY KEY (project_id, contact_id),
  CONSTRAINT fk_pc_p FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_pc_c FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS asks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pillar_id INT UNSIGNED NULL,
  title VARCHAR(190) NOT NULL,
  details TEXT NULL,
  keywords VARCHAR(255) NULL,
  needed_by DATE NULL,
  status ENUM('open','fulfilled','parked') NOT NULL DEFAULT 'open',
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ask_p FOREIGN KEY (pillar_id) REFERENCES pillars(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ask_contacts (
  ask_id INT UNSIGNED NOT NULL,
  contact_id INT UNSIGNED NOT NULL,
  status ENUM('shortlisted','asked','yes','no') NOT NULL DEFAULT 'shortlisted',
  PRIMARY KEY (ask_id, contact_id),
  CONSTRAINT fk_ac_a FOREIGN KEY (ask_id) REFERENCES asks(id) ON DELETE CASCADE,
  CONSTRAINT fk_ac_c FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS alert_state (
  alert_key VARCHAR(80) NOT NULL PRIMARY KEY,
  snoozed_until DATETIME NULL,
  dismissed_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(60) NOT NULL PRIMARY KEY,
  v TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- CR-0003: materialised relationship graph (rebuilt automatically when its signature changes)
CREATE TABLE IF NOT EXISTS graph_edges (
  from_key VARCHAR(16) NOT NULL,
  to_key VARCHAR(16) NOT NULL,
  kind VARCHAR(10) NOT NULL,
  weight TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (from_key, to_key, kind),
  INDEX idx_ge_to (to_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS graph_cache (
  k VARCHAR(40) NOT NULL PRIMARY KEY,
  sig CHAR(32) NOT NULL,
  payload MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- CR-0006: outgoing email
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
