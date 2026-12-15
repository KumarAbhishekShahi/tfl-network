<?php
declare(strict_types=1);
namespace App\Services;

/**
 * Dependency-free mail sender (CR-0006). Transports: 'log' (records only — dev/tests), 'mail' (PHP mail()), 'smtp' (sockets, SSL or STARTTLS).
 * build() is pure and unit-tested; send() returns [bool ok, string error].
 */
final class Mailer
{
    /** Strip anything that could inject headers. */
    public static function clean(string $s): string { return trim(preg_replace('/[\r\n\0]+/', ' ', $s) ?? ''); }

    public static function validEmail(string $e): bool { return $e === self::clean($e) && filter_var($e, FILTER_VALIDATE_EMAIL) !== false && strlen($e) <= 190; }

    public static function encodeHeader(string $s): string
    {
        $s = self::clean($s);
        return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
    }

    public static function address(string $email, ?string $name = null): string
    {
        $name = self::clean((string)$name);
        return $name === '' ? $email : self::encodeHeader($name) . ' <' . $email . '>';
    }

    /**
     * Build a complete RFC 5322 message (CRLF, text + optional HTML alternative).
     * $m: from_email, from_name, to_email, to_name, subject, text, html?, reply_to?, message_id_domain?
     */
    public static function build(array $m, ?string $boundary = null, ?int $now = null): string
    {
        foreach (['from_email', 'to_email'] as $k) if (!self::validEmail((string)($m[$k] ?? ''))) throw new \InvalidArgumentException("Invalid $k address.");
        $now ??= time(); $boundary ??= 'b_' . bin2hex(random_bytes(12));
        $domain = preg_replace('/[^a-z0-9.-]/i', '', (string)($m['message_id_domain'] ?? substr(strrchr($m['from_email'], '@'), 1))) ?: 'localhost';
        $h = [
            'Date: ' . gmdate('D, d M Y H:i:s', $now) . ' +0000',
            'From: ' . self::address($m['from_email'], $m['from_name'] ?? null),
            'To: ' . self::address($m['to_email'], $m['to_name'] ?? null),
            'Subject: ' . self::encodeHeader((string)$m['subject']),
            'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'X-Mailer: TFL Connect',
        ];
        if (!empty($m['reply_to']) && self::validEmail((string)$m['reply_to'])) $h[] = 'Reply-To: ' . $m['reply_to'];
        $text = self::qp((string)$m['text']);
        if (empty($m['html'])) {
            $h[] = 'Content-Type: text/plain; charset=UTF-8'; $h[] = 'Content-Transfer-Encoding: quoted-printable';
            return implode("\r\n", $h) . "\r\n\r\n" . $text . "\r\n";
        }
        $h[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
        $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n$text\r\n"
              . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n" . self::qp((string)$m['html']) . "\r\n--$boundary--";
        return implode("\r\n", $h) . "\r\n\r\n" . $body . "\r\n";
    }

    private static function qp(string $s): string { return rtrim(quoted_printable_encode(preg_replace('/\r\n|\r|\n/', "\r\n", $s)), "\r\n"); }

    /** @return array{0:bool,1:string} */
    public static function send(array $cfg, array $m): array
    {
        try { $raw = self::build($m + ['message_id_domain' => $cfg['host'] ?? null]); } catch (\Throwable $e) { return [false, $e->getMessage()]; }
        $transport = $cfg['transport'] ?? 'log';
        if ($transport === 'log') return [true, 'log transport (not delivered)'];
        if ($transport === 'mail') {
            [$head, $body] = explode("\r\n\r\n", $raw, 2);
            $lines = array_filter(explode("\r\n", $head), fn($l) => !preg_match('/^(To|Subject):/i', $l));
            $ok = @mail($m['to_email'], self::encodeHeader((string)$m['subject']), $body, implode("\r\n", $lines), '-f' . $m['from_email']);
            return $ok ? [true, ''] : [false, 'PHP mail() refused the message (check the host mail setup).'];
        }
        if ($transport === 'smtp') return self::smtp($cfg, (string)$m['from_email'], (string)$m['to_email'], $raw);
        return [false, 'Unknown transport'];
    }

    /** Minimal SMTP client. security: ssl | tls (STARTTLS) | none. */
    private static function smtp(array $c, string $from, string $to, string $raw): array
    {
        $host = (string)($c['host'] ?? ''); $port = (int)($c['port'] ?? 587); $sec = (string)($c['security'] ?? 'tls');
        if ($host === '' || !preg_match('/^[a-z0-9.-]+$/i', $host)) return [false, 'SMTP host is not set.'];
        $errno = 0; $err = '';
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
        $fp = @stream_socket_client(($sec === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $errno, $err, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) return [false, "Cannot connect to $host:$port ($err)"];
        stream_set_timeout($fp, 20);
        $read = function () use ($fp): array { $code = 0; $text = ''; while (($l = fgets($fp, 1024)) !== false) { $text .= $l; $code = (int) substr($l, 0, 3); if (isset($l[3]) && $l[3] === ' ') break; if (!isset($l[3])) break; } return [$code, trim($text)]; };
        $cmd = function (string $line, array $ok) use ($fp, $read): array { fwrite($fp, $line . "\r\n"); [$code, $text] = $read(); return [in_array($code, $ok, true), $code, $text]; };
        try {
            [$code, $banner] = $read(); if ($code !== 220) throw new \RuntimeException("Server said: $banner");
            $ehlo = parse_url('//' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST) ?: 'localhost';
            [$ok, , $t] = $cmd('EHLO ' . $ehlo, [250]); if (!$ok) throw new \RuntimeException("EHLO failed: $t");
            if ($sec === 'tls') {
                [$ok, , $t] = $cmd('STARTTLS', [220]); if (!$ok) throw new \RuntimeException("STARTTLS refused: $t");
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new \RuntimeException('TLS handshake failed.');
                [$ok, , $t] = $cmd('EHLO ' . $ehlo, [250]); if (!$ok) throw new \RuntimeException("EHLO failed after TLS: $t");
            }
            if (($c['user'] ?? '') !== '') {
                [$ok, , $t] = $cmd('AUTH LOGIN', [334]); if (!$ok) throw new \RuntimeException("AUTH not accepted: $t");
                [$ok, , $t] = $cmd(base64_encode((string)$c['user']), [334]); if (!$ok) throw new \RuntimeException("Username rejected: $t");
                [$ok, , $t] = $cmd(base64_encode((string)($c['pass'] ?? '')), [235]); if (!$ok) throw new \RuntimeException('Login failed — check the SMTP username and password.');
            }
            [$ok, , $t] = $cmd('MAIL FROM:<' . $from . '>', [250]); if (!$ok) throw new \RuntimeException("Sender rejected: $t");
            [$ok, , $t] = $cmd('RCPT TO:<' . $to . '>', [250, 251]); if (!$ok) throw new \RuntimeException("Recipient rejected: $t");
            [$ok, , $t] = $cmd('DATA', [354]); if (!$ok) throw new \RuntimeException("DATA refused: $t");
            $data = preg_replace('/^\./m', '..', $raw) ?? $raw;
            fwrite($fp, $data . "\r\n.\r\n"); [$code, $t] = $read(); if ($code !== 250) throw new \RuntimeException("Message rejected: $t");
            $cmd('QUIT', [221]); fclose($fp);
            return [true, ''];
        } catch (\Throwable $e) { @fclose($fp); return [false, mb_substr($e->getMessage(), 0, 240)]; }
    }

    /** Current settings (password decrypted). */
    public static function config(): array
    {
        return [
            'transport' => in_array(setting('mail_transport'), ['log', 'mail', 'smtp'], true) ? setting('mail_transport') : 'log',
            'host' => (string) setting('mail_host', ''), 'port' => (int) (setting('mail_port') ?: 587), 'security' => in_array(setting('mail_security'), ['ssl', 'tls', 'none'], true) ? setting('mail_security') : 'tls',
            'user' => (string) setting('mail_user', ''), 'pass' => Secret::decrypt((string) setting('mail_pass', '')),
            'from_email' => (string) setting('mail_from_email', ''), 'from_name' => (string) setting('mail_from_name', ''),
            'digest_on' => setting('mail_digest_on', '0') === '1', 'digest_hour' => max(0, min(23, (int) setting('mail_digest_hour', '8'))),
            'daily_cap' => max(1, (int) (setting('mail_daily_cap') ?: 30)),
        ];
    }
}
