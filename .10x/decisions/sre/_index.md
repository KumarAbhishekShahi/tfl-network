# SRE
Single-user app; errors logged via error_log ([tfl] prefix) to the cPanel PHP error log. Backups: weekly JSON export + cPanel DB backup.
Runbook: 500 page → check error_log → DB creds in config/config.php → schema present. Locked out → wait 15 min or DELETE FROM login_attempts.
