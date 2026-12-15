#!/usr/bin/env bash
# Smoke test: signs in, loads demo data, requests every page and API, fails on non-200 or PHP errors.
# Usage: BASE=http://127.0.0.1:8070 EMAIL=... PASS=... tests/smoke.sh
set -u
BASE=${BASE:-http://127.0.0.1:8070}; J=$(mktemp); FAIL=0
tok() { curl -s -c $J -b $J "$BASE$1" | grep -o 'name="csrf" content="[^"]*"\|name="_csrf" value="[^"]*"' | head -1 | sed 's/.*\(content\|value\)="//;s/"//'; }
T=$(tok /login)
curl -s -c $J -b $J -o /dev/null -X POST "$BASE/login" --data-urlencode "_csrf=$T" --data-urlencode "email=$EMAIL" --data-urlencode "password=$PASS"
T=$(tok /)
[ "${DEMO:-1}" = "1" ] && curl -s -c $J -b $J -o /dev/null -X POST "$BASE/settings/demo" --data-urlencode "_csrf=$T"
check() {
  local out code; out=$(curl -s -c $J -b $J -w '\n%{http_code}' "$BASE$1"); code=${out##*$'\n'}
  if [ "$code" != "200" ] || echo "$out" | grep -qiE 'Fatal error|Warning:|Notice:|Deprecated:|Uncaught|Something went wrong'; then
    echo "FAIL $code $1"; echo "$out" | grep -iE 'Fatal|Warning|Notice|Deprecated|Uncaught|went wrong' | head -3; FAIL=1
  else echo "ok   $1"; fi
}
MYSQL_CMD=${MYSQL_CMD:-mysql -uroot tfl_network}
first() { $MYSQL_CMD -N -e "select id from $1 order by id limit 1" 2>/dev/null || echo 1; }
PID=$(first contacts); OID=$(first organisations); FID=$(first followups); OPID=$(first opportunities); PRID=$(first projects); AID=$(first asks)
for u in / /people "/people?view=table" "/people?sort=warmth&warmth=hot" "/people?due=overdue" "/people?due=never" "/people?page=2" /people/new "/people/$PID" "/people/$PID/edit" /orgs /orgs/$OID /interactions /followups "/followups?tab=overdue" "/followups?tab=done" /followups/$FID \
  /commitments "/commitments?show=all" /outbox "/outbox?status=failed" /referrals /opportunities "/opportunities?pillar=1" /opportunities/$OPID /projects /projects/$PRID /pillars /pillars/academy /pillars/strategy \
  /asks /asks/$AID /match "/match?q=banking+ai" "/match?pillar=1" /network /calendar "/calendar?m=2027-01" "/search?q=a" /guide /settings \
  /api/alerts "/api/search?q=vi" /api/network "/api/network?pillar=2" /settings/export/csv /settings/export/vcf /settings/export/json /followups/$FID/ics /nope-404; do
  [ "$u" = "/nope-404" ] && { c=$(curl -s -o /dev/null -w '%{http_code}' -b $J "$BASE$u"); [ "$c" = 404 ] && echo "ok   404 page" || { echo "FAIL 404 page -> $c"; FAIL=1; }; continue; }
  check "$u"
done
rm -f $J; exit $FAIL
