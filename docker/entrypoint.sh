#!/bin/sh
# Installs/migrates on every start (idempotent), then hands over to Apache.
set -e
cd /var/www/html
mkdir -p connect/uploads connect/config && chown -R www-data:www-data connect/uploads connect/config 2>/dev/null || true
php connect/tools/install-cli.php
chown www-data:www-data connect/config/config.php 2>/dev/null || true
exec "$@"
