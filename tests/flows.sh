#!/usr/bin/env bash
# Functional + security checks against a running instance. Usage: BASE=... EMAIL=... PASS=... tests/flows.sh
set -u
BASE=${BASE:-http://127.0.0.1:8080}; J=$(mktemp); F=0; U=$RANDOM$RANDOM
ok() { echo "  ✓ $1"; }; bad() { echo "  ✗ $1"; F=1; }
q() { mysql -N -uroot ${DB:-tfl_network} -e "$1"; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
c=$(code "$BASE/people"); [ "$c" = 302 ] && ok "anonymous request redirects to login" || bad "anon got $c"
c=$(code -H 'X-Requested-With: fetch' "$BASE/api/alerts"); [ "$c" = 401 ] && ok "anonymous API → 401" || bad "anon api $c"
T=$(curl -s -c $J -b $J "$BASE/login" | grep -o 'name="_csrf" value="[^"]*"' | sed 's/.*value="//;s/"//')
curl -s -c $J -b $J -o /dev/null -X POST "$BASE/login" --data-urlencode "_csrf=$T" --data-urlencode "email=$EMAIL" --data-urlencode "password=$PASS"
T=$(curl -s -c $J -b $J "$BASE/" | grep -o 'name="csrf" content="[^"]*"' | sed 's/.*content="//;s/"//')
c=$(code -b $J -X POST "$BASE/commitments" -d contact_id=1 -d title=x); [ "$c" = 419 ] && ok "POST without CSRF rejected (419)" || bad "csrf missing → $c"
CID=$(q "select id from contacts order by id limit 1")
before=$(q "select count(*) from commitments")
curl -s -b $J -o /dev/null -X POST "$BASE/interactions" --data-urlencode "_csrf=$T" -d contact_id=$CID -d type=call -d "summary=Test call" -d "outcome=Good" -d sentiment=1 \
  -d "c_me[]=Send deck" -d "c_me_due[]=2026-12-20" -d "c_them[]=Intro to CFO" -d "c_them_due[]=" -d "share[]=Pilot PDF $U" -d "next_at=2026-12-22T10:00" -d "next_title=Check in $U"
after=$(q "select count(*) from commitments"); [ $((after-before)) = 2 ] && ok "quick log created 2 commitments (me+them)" || bad "commitments delta $((after-before))"
[ "$(q "select count(*) from followups where title='Check in $U'")" = 1 ] && ok "quick log scheduled next follow-up" || bad "followup missing"
[ "$(q "select count(*) from share_items where title='Pilot PDF $U'")" = 1 ] && ok "quick log queued share item" || bad "share missing"
[ "$(q "select date(last_contacted_at)=curdate() from contacts where id=$CID")" = 1 ] && ok "last_contacted_at updated" || bad "touch not updated"
OID=$(q "select id from opportunities order by id desc limit 1"); q "update opportunities set stage='identified' where id=$OID"
r=$(curl -s -b $J -X POST "$BASE/api/opportunities/$OID/stage" -H "X-CSRF-Token: $T" -H 'X-Requested-With: fetch' -d stage=won)
[ "$(q "select concat(stage,probability) from opportunities where id=$OID")" = "won100" ] && ok "kanban stage API → won/100%" || bad "stage api failed"
r=$(curl -s -b $J -X POST "$BASE/api/opportunities/$OID/stage" -H "X-CSRF-Token: $T" -H 'X-Requested-With: fetch' -d stage=hacked -w '%{http_code}'); [[ "$r" == *422 ]] && ok "invalid stage rejected" || bad "bad stage $r"
KEY=$(curl -s -b $J "$BASE/api/alerts" | python3 -c "import sys,json;a=json.load(sys.stdin)['alerts'];print(a[0]['key'] if a else '')")
if [ -n "$KEY" ]; then
  curl -s -b $J -o /dev/null -X POST "$BASE/api/alerts/action" -H "X-CSRF-Token: $T" -H 'X-Requested-With: fetch' --data-urlencode "key=$KEY" -d action=snooze -d days=1
  curl -s -b $J "$BASE/api/alerts" | grep -q "\"$KEY\"" && bad "snoozed alert still listed" || ok "snooze hides alert ($KEY)"
else bad "no alerts generated from demo data"; fi
python3 -c "import struct,zlib;w=h=40;raw=b''.join(b'\x00'+b'\xec\x8f\x10'*w for _ in range(h));c=lambda t,d:struct.pack('>I',len(d))+t+d+struct.pack('>I',zlib.crc32(t+d));open('/tmp/p.png','wb').write(b'\x89PNG\r\n\x1a\n'+c(b'IHDR',struct.pack('>IIBBBBB',w,h,8,2,0,0,0))+c(b'IDAT',zlib.compress(raw))+c(b'IEND',b''))"
curl -s -b $J -o /dev/null -X POST "$BASE/people" -F "_csrf=$T" --form-string 'first_name=<script>alert(1)</script>' -F last_name=Test -F "photo=@/tmp/p.png;type=image/png" -F "pillars[]=1" -F "tags=qa, xss"
NID=$(q "select id from contacts where last_name='Test' order by id desc limit 1"); PH=$(q "select photo from contacts where id=$NID")
[[ "$PH" =~ ^[a-f0-9]{24}\.jpg$ ]] && [ -f public/uploads/$PH ] && ok "photo upload re-encoded to $PH" || bad "photo: '$PH'"
curl -s -b $J "$BASE/people/$NID" | grep -q '<script>alert(1)</script>' && bad "XSS: raw script rendered" || ok "user input HTML-escaped on profile"
echo '<?php echo 1;' > /tmp/evil.php
curl -s -b $J -o /dev/null -X POST "$BASE/people/$NID" -F "_csrf=$T" -F first_name=Evil -F "photo=@/tmp/evil.php;type=image/png"
[ -z "$(ls public/uploads | grep -i php)" ] && ok "non-image upload rejected" || bad "php file stored!"
printf 'First Name,Last Name,Email Address,Company,Position\nZed,Import,zed@x.com,Zeta,PM\nZed,Import,zed@x.com,Zeta,PM\n' > /tmp/i.csv
curl -s -b $J -o /dev/null -X POST "$BASE/settings/import" -F "_csrf=$T" -F "csv=@/tmp/i.csv" -F tag=import-test
[ "$(q "select count(*) from contacts where email='zed@x.com'")" = 1 ] && ok "CSV import with dedupe" || bad "import"
curl -s -b $J "$BASE/settings/export/csv" | grep -q "zed@x.com" && ok "CSV export contains data" || bad "export"
curl -s -b $J -o /dev/null -X POST "$BASE/people/$NID/delete" --data-urlencode "_csrf=$T"
[ "$(q "select count(*) from contacts where id=$NID")" = 0 ] && [ ! -f "public/uploads/$PH" ] && ok "delete removes person + photo" || bad "delete"
# Throttle (run last; uses a throwaway attempt counter)
q "delete from login_attempts"
for i in 1 2 3 4 5 6; do curl -s -o /dev/null -c /tmp/j2 -b /tmp/j2 "$BASE/login"; T2=$(curl -s -c /tmp/j2 -b /tmp/j2 "$BASE/login" | grep -o 'name="_csrf" value="[^"]*"' | sed 's/.*value="//;s/"//'); curl -s -o /dev/null -c /tmp/j2 -b /tmp/j2 -X POST "$BASE/login" --data-urlencode "_csrf=$T2" -d email=x@y.z -d password=wrong; done
T2=$(curl -s -c /tmp/j2 -b /tmp/j2 "$BASE/login" | grep -o 'name="_csrf" value="[^"]*"' | sed 's/.*value="//;s/"//')
curl -s -o /dev/null -c /tmp/j2 -b /tmp/j2 -X POST "$BASE/login" --data-urlencode "_csrf=$T2" --data-urlencode "email=$EMAIL" --data-urlencode "password=$PASS"
curl -s -b /tmp/j2 -o /dev/null -w '%{http_code}' "$BASE/" | grep -q 302 && ok "login throttled after 6 failures (even correct password)" || bad "throttle"
q "delete from login_attempts"
rm -f $J /tmp/j2; exit $F
