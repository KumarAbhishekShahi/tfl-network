-- CR-0004: hubs can have a parent; Consulting hub holds Strategy Consulting + AI Adoption (site thefinalleap.top)
ALTER TABLE pillars ADD COLUMN IF NOT EXISTS parent_id INT UNSIGNED NULL;
ALTER TABLE pillars ADD COLUMN IF NOT EXISTS archived TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE pillars MODIFY subdomain VARCHAR(190) NOT NULL DEFAULT '';
CREATE INDEX IF NOT EXISTS idx_pillar_parent ON pillars (parent_id);
INSERT INTO pillars (slug,name,subdomain,color,icon,tagline,goal,sort_order)
  SELECT 'consulting','Consulting','thefinalleap.top','#0F766E','briefcase','Advisory that turns AI and technology into results','Boards, CXOs, founders, transformation sponsors',5
  WHERE NOT EXISTS (SELECT 1 FROM settings WHERE k='cr0004_applied') AND NOT EXISTS (SELECT 1 FROM pillars WHERE slug='consulting');
UPDATE pillars SET subdomain='thefinalleap.top', parent_id=(SELECT id FROM (SELECT id FROM pillars WHERE slug='consulting') c)
  WHERE slug IN ('strategy','aiadoption') AND NOT EXISTS (SELECT 1 FROM settings WHERE k='cr0004_applied');
UPDATE pillars SET subdomain='thefinalleap.top' WHERE slug='consulting' AND subdomain='';
INSERT IGNORE INTO settings (k,v) VALUES ('cr0004_applied', '1');
