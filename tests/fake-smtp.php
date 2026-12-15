<?php
// Tiny one-shot SMTP server for tests:  php tests/fake-smtp.php PORT OUTFILE   (speaks EHLO/AUTH LOGIN/MAIL/RCPT/DATA/QUIT)
$srv = stream_socket_server('tcp://127.0.0.1:' . (int)$argv[1], $e, $m) or exit(1);
$c = stream_socket_accept($srv, 20); if (!$c) exit(2);
$log = ''; $w = fn($s) => fwrite($c, $s . "\r\n");
$w('220 fake ESMTP'); $state = '';
while (($l = fgets($c)) !== false) {
    $l = rtrim($l, "\r\n"); $log .= "C: $l\n";
    if ($state === 'user') { $w('334 UGFzc3dvcmQ6'); $state = 'pass'; continue; }
    if ($state === 'pass') { $w('235 ok'); $state = ''; continue; }
    if ($state === 'data') { if ($l === '.') { $w('250 queued'); $state = ''; } else $log .= "D: $l\n"; continue; }
    $u = strtoupper($l);
    if (str_starts_with($u, 'EHLO')) { fwrite($c, "250-fake\r\n250 AUTH LOGIN\r\n"); }
    elseif ($u === 'AUTH LOGIN') { $w('334 VXNlcm5hbWU6'); $state = 'user'; }
    elseif (str_starts_with($u, 'MAIL FROM') || str_starts_with($u, 'RCPT TO')) $w('250 ok');
    elseif ($u === 'DATA') { $w('354 go'); $state = 'data'; }
    elseif ($u === 'QUIT') { $w('221 bye'); break; }
    else $w('500 ?');
}
file_put_contents($argv[2], $log);
