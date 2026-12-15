#!/usr/bin/env bash
# One command for every test layer. Used by VS Code tasks, Docker and CI.
#   tests/run-all.sh            → lint + unit + smoke + flows (needs running app + DB)
#   tests/run-all.sh --quick    → lint + unit only (no server needed)
# Env: BASE (app URL), EMAIL, PASS (owner login), MYSQL_CMD (e.g. "mysql -hdb -uroot -proot tfl_network")
set -u
cd "$(dirname "$0")/.."
export BASE=${BASE:-http://127.0.0.1:8070} EMAIL=${EMAIL:-owner@example.com} PASS=${PASS:-TestPass123!}
FAIL=0
echo "▶ PHP lint"
while IFS= read -r f; do php -l "$f" >/dev/null || { echo "  ✗ $f"; FAIL=1; }; done < <(find connect tests -name '*.php' -not -path 'connect/assets/*')
[ $FAIL = 0 ] && echo "  ✓ all PHP files parse"
echo "▶ Unit tests"; php tests/run.php || FAIL=1
if [ "${1:-}" != "--quick" ]; then
  echo "▶ Email automation (database + fake SMTP)"; php tests/mail.php || FAIL=1
  echo "▶ Smoke (every route)"; DEMO=${DEMO:-1} bash tests/smoke.sh | grep -v '^ok' ; [ "${PIPESTATUS[0]}" = 0 ] && echo "  ✓ all routes 200" || FAIL=1
  echo "▶ Flows & security"; bash tests/flows.sh || FAIL=1
fi
echo; [ $FAIL = 0 ] && echo "✅ ALL TESTS PASSED" || echo "❌ TESTS FAILED"
exit $FAIL
