# DevOps
Deploy: cPanel subdomain connect.thefinalleap.top → docroot tfl-network/public; git pull via cPanel Git Version Control. Installer creates config and schema.
Rollback: git checkout previous tag; DB changes are additive.

## 2026-12-15 — Dev kit (ADR-002)
Docker: `docker-compose.yml` (db, app[dev+Xdebug], phpmyadmin[tools]); `make up/test/reset`. CI: `.github/workflows/ci.yml` (native + docker jobs). CLI installer `tools/install-cli.php` + `database/migrations/`.
