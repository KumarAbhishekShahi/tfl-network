<?php
// cPanel cron entry point (CLI only):  */10 * * * * /usr/local/bin/php /home/USER/connect.thefinalleap.top/tools/send-due.php
// Queues the daily digest + contact reminders and sends everything that is due. Safe to run as often as you like.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require dirname(__DIR__) . '/app/bootstrap.php';
$r = \App\Services\Notifier::run();
echo date('c'), ' ', json_encode($r), PHP_EOL;
