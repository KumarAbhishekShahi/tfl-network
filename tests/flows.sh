#!/usr/bin/env bash
# Functional + security checks against a running instance. Usage: BASE=... EMAIL=... PASS=... tests/flows.sh
set -u
BASE=${BASE:-http://127.0.0.1:8070}; J=$(mktemp); F=0; U=$RANDOM$RANDOM
ok() { echo "  ✓ $1"; }; bad() { echo "  ✗ $1"; F=1; }
MYSQL_CMD=${MYSQL_CMD:-mysql -uroot tfl_network}
q() { $MYSQL_CMD -N -e "$1"; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
c=$(code "$BASE/people"); [ "$c" = 302 ] && ok "anonymous request redirects to login" || bad "anon got $c"
c=$(code -H 'X-Requested-With: fetch' "$BASE/api/alerts"); [ "$c" = 401 ] && ok "anonymous API → 401" || bad "anon api $c"
for p in /config/config.php /config/config.example.php /app/bootstrap.php /app/Core/DB.php /database/schema.sql /tools/install-cli.php /.htaccess /uploads/.htaccess /app/ /config/; do
  c=$(code "$BASE$p"); [ "$c" = 403 ] || [ "$c" = 404 ] && ok "internal path blocked: $p ($c)" || bad "EXPOSED $p → $c"; done
T=$(curl -s -c $J -b $J "$BASE/login" | grep -o 'name="_csrf" value="[^"]*"' | sed 's/.*value="//;s/"//')
curl -s -c $J -b $J -o /dev/null -X POST "$BASE/login" --data-urlencode "_csrf=$T" --data-urlencode "email=$EMAIL" --data-urlencode "password=$PASS"
T=$(curl -s -c $J -b $J "$BASE/" | grep -o 'name="csrf" content="[^"]*"' | sed 's/.*content="//;s/"//')
c=$(code -b $J -X POST "$BASE/commitments" -d contact_id=1 -d title=x); [ "$c" = 403 ] && ok "POST without CSRF rejected (403)" || bad "csrf missing → $c"
CID=$(q "select id from contacts order by id limit 1")
before=$(q "select count(*) from commitments")
curl -s -b $J -o /dev/null -X POST "$BASE/interactions" --data-urlencode "_csrf=$T" -d contact_id=$CID -d type=call -d "summary=Test call" -d "outcome=Good" -d sentiment=1 \
  -d "c_me[]=Send deck" -d "c_me_due[]=2026-12-20" -d "c_them[]=Intro to CFO" -d "c_them_due[]=" -d "share[]=Pilot PDF $U" -d "next_at=2026-12-22T10:00" -d "next_title=Check in $U"
after=$(q "select count(*) from commitments"); [ $((after-before)) = 2 ] && ok "quick log created 2 commitments (me+them)" || bad "commitments delta $((after-before))"
[ "$(q "select count(*) from followups where title='Check in $U'")" = 1 ] && ok "quick log scheduled next follow-up" || bad "followup missing"
[ "$(q "select count(*) from share_items where title='Pilot PDF $U'")" = 1 ] && ok "quick log queued share item" || bad "share missing"
[ "$(q "select last_contacted_at >= now() - interval 1 day from contacts where id=$CID")" = 1 ] && ok "last_contacted_at updated" || bad "touch not updated"
OID=$(q "select id from opportunities order by id desc limit 1"); q "update opportunities set stage='identified' where id=$OID"
r=$(curl -s -b $J -X POST "$BASE/api/opportunities/$OID/stage" -H "X-CSRF-Token: $T" -H 'X-Requested-With: fetch' -d stage=won)
[ "$(q "select concat(stage,probability) from opportunities where id=$OID")" = "won100" ] && ok "kanban stage API → won/100%" || bad "stage api failed"
r=$(curl -s -b $J -X POST "$BASE/api/opportunities/$OID/stage" -H "X-CSRF-Token: $T" -H 'X-Requested-With: fetch' -d stage=hacked -w '%{http_code}'); [[ "$r" == *422 ]] && ok "invalid stage rejected" || bad "bad stage $r"
KEY=$(curl -s -b $J "$BASE/api/alerts" | php -r '$a=json_decode(stream_get_contents(STDIN),true)["alerts"]??[]; echo $a[0]["key"]??"";')
if [ -n "$KEY" ]; then
  curl -s -b $J -o /dev/null -X POST "$BASE/api/alerts/action" -H "X-CSRF-Token: $T" -H 'X-Requested-With: fetch' --data-urlencode "key=$KEY" -d action=snooze -d days=1
  curl -s -b $J "$BASE/api/alerts" | grep -q "\"$KEY\"" && bad "snoozed alert still listed" || ok "snooze hides alert ($KEY)"
else bad "no alerts generated from demo data"; fi
php -r '$i=imagecreatetruecolor(40,40); imagefill($i,0,0,imagecolorallocate($i,236,143,16)); imagepng($i,"/tmp/p.png");'
curl -s -b $J -o /dev/null -X POST "$BASE/people" -F "_csrf=$T" --form-string 'first_name=<script>alert(1)</script>' -F last_name=Test -F "photo=@/tmp/p.png;type=image/png" -F "pillars[]=1" -F "tags=qa, xss"
NID=$(q "select id from contacts where last_name='Test' order by id desc limit 1"); PH=$(q "select photo from contacts where id=$NID")
[[ "$PH" =~ ^[a-f0-9]{24}\.jpg$ ]] && [ -f "${UPLOADS:-connect/uploads}/$PH" ] && ok "photo upload re-encoded to $PH" || bad "photo: '$PH'"
curl -s -b $J "$BASE/people/$NID" | grep -q '<script>alert(1)</script>' && bad "XSS: raw script rendered" || ok "user input HTML-escaped on profile"
echo '<?php echo 1;' > /tmp/evil.php
curl -s -b $J -o /dev/null -X POST "$BASE/people/$NID" -F "_csrf=$T" -F first_name=Evil -F "photo=@/tmp/evil.php;type=image/png"
[ -z "$(ls ${UPLOADS:-connect/uploads} | grep -i php)" ] && ok "non-image upload rejected" || bad "php file stored!"
printf 'First Name,Last Name,Email Address,Company,Position\nZed,Import,zed@x.com,Zeta,PM\nZed,Import,zed@x.com,Zeta,PM\n' > /tmp/i.csv
curl -s -b $J -o /dev/null -X POST "$BASE/settings/import" -F "_csrf=$T" -F "csv=@/tmp/i.csv" -F tag=import-test
[ "$(q "select count(*) from contacts where email='zed@x.com'")" = 1 ] && ok "CSV import with dedupe" || bad "import"
curl -s -b $J "$BASE/settings/export/csv" | grep -q "zed@x.com" && ok "CSV export contains data" || bad "export"
curl -s -b $J -o /dev/null -X POST "$BASE/people/$NID/delete" --data-urlencode "_csrf=$T"
[ "$(q "select count(*) from contacts where id=$NID")" = 0 ] && [ ! -f "${UPLOADS:-connect/uploads}/$PH" ] && ok "delete removes person + photo" || bad "delete"
# --- CR-0004 hubs + CR-0003 graph ---
HS="hub$U"
curl -s -b $J -o /dev/null -X POST "$BASE/pillars" --data-urlencode "_csrf=$T" -d "name=Hub $U" -d "color=#336699" -d icon=rocket -d "subdomain=https://x$U.thefinalleap.top" -d "tagline=t"
[ "$(q "select count(*) from pillars where name='Hub $U' and subdomain='x$U.thefinalleap.top'")" = 1 ] && ok "add hub (site address normalised)" || bad "add hub"
curl -s -b $J -o /dev/null -X POST "$BASE/pillars" --data-urlencode "_csrf=$T" -d "name=Hub $U" -d "color=#336699" -d icon=rocket
[ "$(q "select count(*) from pillars where name='Hub $U'")" = 1 ] && ok "duplicate hub rejected" || bad "duplicate hub"
curl -s -b $J -o /dev/null -X POST "$BASE/pillars" --data-urlencode "_csrf=$T" -d "name=Bad $U" -d "color=red" -d icon=rocket
curl -s -b $J -o /dev/null -X POST "$BASE/pillars" --data-urlencode "_csrf=$T" -d "name=Bad2 $U" -d "color=#336699" -d "icon=<x>"
[ "$(q "select count(*) from pillars where name like 'Bad%$U'")" = 0 ] && ok "invalid colour/icon rejected" || bad "invalid hub saved"
SLUG=$(q "select slug from pillars where name='Hub $U'")
curl -s -b $J "$BASE/pillars" | grep -q "Hub $U" && ok "new hub listed on /pillars" || bad "hub not listed"
curl -s -b $J "$BASE/people/new" | grep -q "Hub $U" && ok "new hub offered in pickers" || bad "hub not in picker"
curl -s -b $J -o /dev/null -X POST "$BASE/pillars" --data-urlencode "_csrf=$T" -d "name=Sub $U" -d "color=#336699" -d icon=rocket -d "parent_id=$(q "select id from pillars where slug='$SLUG'")"
curl -s -b $J -o /dev/null -X POST "$BASE/pillars/$SLUG" --data-urlencode "_csrf=$T" -d "name=Hub $U" -d "color=#336699" -d icon=rocket -d "parent_id=$(q "select id from pillars where name='Sub $U'")"
[ "$(q "select parent_id is null from pillars where slug='$SLUG'")" = 1 ] && ok "hub cannot move under its own sub-hub" || bad "hub loop allowed"
[ "$(q "select count(*) from pillars c join pillars p on p.id=c.parent_id where p.slug='consulting' and c.slug in ('strategy','aiadoption') and c.subdomain='thefinalleap.top'")" = 2 ] && ok "Strategy + AI Adoption sit under Consulting on thefinalleap.top" || bad "consulting structure"
curl -s -b $J -o /dev/null -w '%{http_code}' "$BASE/pillars/consulting" | grep -q 200 && ok "Consulting hub page" || bad "consulting page"
OUTSLUG=$(q "select slug from pillars where name='Sub $U'")
curl -s -b $J -o /dev/null -X POST "$BASE/pillars/$OUTSLUG/delete" --data-urlencode "_csrf=$T"
[ "$(q "select count(*) from pillars where slug='$OUTSLUG'")" = 0 ] && ok "empty hub deleted" || bad "empty hub not deleted"
HID=$(q "select id from pillars where slug='$SLUG'")
q "insert into contact_pillars (contact_id,pillar_id) values ($CID,$HID)"
curl -s -b $J -o /dev/null -X POST "$BASE/pillars/$SLUG/delete" --data-urlencode "_csrf=$T"
[ "$(q "select archived from pillars where slug='$SLUG'")" = 1 ] && ok "hub with people is archived, not deleted" || bad "non-empty hub deleted"
curl -s -b $J "$BASE/people/new" | grep -q "Hub $U" && bad "archived hub still in pickers" || ok "archived hub hidden from pickers"
# graph
N=$(curl -s -b $J "$BASE/api/network"); echo "$N" | grep -q '"nodes"' && ok "graph API returns nodes" || bad "graph API"
curl -s -b $J -o /dev/null -w '%{http_code}' -X POST "$BASE/api/network/rebuild" | grep -q 403 && ok "graph rebuild needs CSRF" || bad "rebuild without csrf"
curl -s -b $J -X POST "$BASE/api/network/rebuild" -H "X-CSRF-Token: $T" | grep -q '"ok":true' && ok "graph rebuild" || bad "graph rebuild"
[ "$(q "select count(*) from graph_edges")" -gt 0 ] && ok "graph edges materialised" || bad "no graph edges"
curl -s -b $J "$BASE/api/network/node/c$CID" | grep -q '"node"' && ok "graph node neighbours" || bad "graph node"
curl -s -b $J -o /dev/null -w '%{http_code}' "$BASE/api/network/node/zzz" | grep -q 404 && ok "unknown graph node 404" || bad "graph 404"
ET=$(curl -s -b $J -D - -o /dev/null "$BASE/api/network" | grep -i '^etag' | tr -d '\r' | cut -d' ' -f2)
curl -s -b $J -o /dev/null -w '%{http_code}' -H "If-None-Match: $ET" "$BASE/api/network" | grep -q 304 && ok "graph API ETag → 304" || bad "graph etag"
before=$(q "select count(*) from graph_cache"); q "update contacts set strength=strength where id=$CID" >/dev/null
# --- CR-0005 Today ---
curl -s -b $J "$BASE/" | grep -q 'id="today"' && ok "dashboard shows Today panel" || bad "no Today panel"
q "insert into commitments (contact_id,owner,title,due_date) values ($CID,'me','Today test $U',curdate())"
TID=$(q "select id from commitments where title='Today test $U'")
curl -s -b $J "$BASE/" | grep -q "Today test $U" && ok "commitment due today appears in Today" || bad "due-today missing"
curl -s -b $J -X POST "$BASE/api/commitments/$TID/done" -H "X-CSRF-Token: $T" | grep -q '"ok"' && [ "$(q "select status from commitments where id=$TID")" = done ] && ok "tick marks commitment done" || bad "tick done"
curl -s -b $J "$BASE/" | grep -q "Today test $U" && bad "done item still listed" || ok "done item leaves Today"
q "update contacts set last_contacted_at=null where id=$CID"
curl -s -b $J "$BASE/people?due=never&q=$(q "select first_name from contacts where id=$CID" | head -c 20)" | grep -q "/people/$CID" && ok "never-contacted filter finds person" || bad "never filter"
# Throttle (run last; uses a throwaway attempt counter)
q "delete from login_attempts"
for i in 1 2 3 4 5 6; do curl -s -o /dev/null -c /tmp/j2 -b /tmp/j2 "$BASE/login"; T2=$(curl -s -c /tmp/j2 -b /tmp/j2 "$BASE/login" | grep -o 'name="_csrf" value="[^"]*"' | sed 's/.*value="//;s/"//'); curl -s -o /dev/null -c /tmp/j2 -b /tmp/j2 -X POST "$BASE/login" --data-urlencode "_csrf=$T2" -d email=x@y.z -d password=wrong; done
T2=$(curl -s -c /tmp/j2 -b /tmp/j2 "$BASE/login" | grep -o 'name="_csrf" value="[^"]*"' | sed 's/.*value="//;s/"//')
curl -s -o /dev/null -c /tmp/j2 -b /tmp/j2 -X POST "$BASE/login" --data-urlencode "_csrf=$T2" --data-urlencode "email=$EMAIL" --data-urlencode "password=$PASS"
curl -s -b /tmp/j2 -o /dev/null -w '%{http_code}' "$BASE/" | grep -q 302 && ok "login throttled after 6 failures (even correct password)" || bad "throttle"
q "delete from login_attempts"
rm -f $J /tmp/j2; exit $F
