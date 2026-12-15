<?php
declare(strict_types=1);
namespace App\Services;

/** Encrypts small secrets (the SMTP password) with a random key kept in config/mail.key (git-ignored, web-blocked folder). */
final class Secret
{
    public static function keyFile(): string { return getenv('TFL_MAIL_KEY_FILE') ?: APP_ROOT . '/config/mail.key'; }

    private static function key(bool $create): ?string
    {
        $f = self::keyFile();
        if (is_file($f)) { $k = (string) file_get_contents($f); return strlen($k) === 32 ? $k : null; }
        if (!$create) return null;
        $k = random_bytes(32);
        if (@file_put_contents($f, $k, LOCK_EX) === false) return null;
        @chmod($f, 0600);
        return $k;
    }

    /** @throws \RuntimeException when the key file cannot be created */
    public static function encrypt(string $plain): string
    {
        if ($plain === '') return '';
        $k = self::key(true) ?? throw new \RuntimeException('Cannot store the password: make connect/config writable so a key file can be created.');
        $iv = random_bytes(12); $tag = '';
        $ct = openssl_encrypt($plain, 'aes-256-gcm', $k, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct === false) throw new \RuntimeException('Encryption failed.');
        return 'v1:' . base64_encode($iv . $tag . $ct);
    }

    public static function decrypt(string $blob): string
    {
        if ($blob === '' || !str_starts_with($blob, 'v1:')) return '';
        $k = self::key(false); if (!$k) return '';
        $raw = base64_decode(substr($blob, 3), true); if ($raw === false || strlen($raw) < 29) return '';
        $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $k, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $pt === false ? '' : $pt;
    }
}
