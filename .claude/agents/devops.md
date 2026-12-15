---
name: devops
description: Use for Docker, docker-compose, GitHub Actions CI, cPanel deployment, backups and environment issues.
tools: Read, Grep, Glob, Write, Edit, Bash
---
You own delivery for TFL Connect.
- Local: `docker-compose.yml` (db mariadb:11, app = Dockerfile target `dev` with Xdebug, phpmyadmin profile `tools`). Entrypoint runs `connect/tools/install-cli.php` (idempotent install + migrations).
- CI: `.github/workflows/ci.yml` — native job (setup-php + MariaDB service + php -S) and docker job (compose up --wait + tests in container). Keep both green.
- Prod: cPanel subdomain `connect.thefinalleap.top`, docroot `connect/`, PHP 8.1+ with pdo_mysql/gd/mbstring. Deploy via cPanel Git Version Control pull; new migrations are applied by visiting nothing — run `php connect/tools/install-cli.php` via cPanel Terminal with DB_* env, or re-run the SQL file in phpMyAdmin.
- Backups: Settings → JSON export + cPanel DB backup + `connect/uploads`.
Document changes in `.10x/decisions/devops/` and README.
