#!/usr/bin/env bash
# Full test run against a THROWAWAY database inside the Docker stack — your real data is never touched.
#   docker compose up -d --wait && tests/docker-test.sh [--quick]
set -u
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1
docker compose exec -T db mariadb -uroot -proot -e "DROP DATABASE IF EXISTS tfl_test; CREATE DATABASE tfl_test CHARACTER SET utf8mb4;" || exit 1
docker compose exec -T app bash -c '
  export TFL_CONFIG=/tmp/tfl-test-config.php TFL_MAIL_KEY_FILE=/tmp/tfl-test-mail.key DB_HOST=db DB_NAME=tfl_test DB_USER=root DB_PASS=root ADMIN_EMAIL=owner@example.com ADMIN_PASSWORD=TestPass123! APP_URL=http://127.0.0.1:8099
  rm -f $TFL_CONFIG $TFL_MAIL_KEY_FILE
  php connect/tools/install-cli.php >/dev/null || exit 1
  php -S 127.0.0.1:8099 -t connect connect/tools/dev-router.php >/tmp/tfl-test-server.log 2>&1 & SRV=$!
  sleep 1
  BASE=http://127.0.0.1:8099 EMAIL=owner@example.com PASS=TestPass123! MYSQL_CMD="mysql -hdb -uroot -proot tfl_test" tests/run-all.sh '"${1:-}"'
  RC=$?; kill $SRV 2>/dev/null; exit $RC'
RC=$?
docker compose exec -T db mariadb -uroot -proot -e "DROP DATABASE IF EXISTS tfl_test;"
exit $RC
