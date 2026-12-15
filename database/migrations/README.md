Numbered, idempotent migrations applied after schema.sql/seed.sql by `Installer::migrate()` (web installer, CLI, Docker, CI).
Name them `NNNN-cr-XXXX-short-title.sql` and write them so they can run repeatedly (e.g. `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`, `CREATE TABLE IF NOT EXISTS`).
Also add the change to schema.sql so fresh installs match.
