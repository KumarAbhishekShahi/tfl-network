#!/bin/sh
# Installs/migrates on every start (idempotent), then hands over to Apache.
set -e
cd /var/www/html
mkdir -p public/uploads config && chown -R www-data:www-data public/uploads config 2>/dev/null || true
php tools/install-cli.php
chown www-data:www-data config/config.php 2>/dev/null || true
exec "$@"
