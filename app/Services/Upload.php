<?php
declare(strict_types=1);
namespace App\Services;

final class Upload
{
    /** Validates, re-encodes (strips metadata/payloads) and crops a profile photo to 400x400 JPEG. Returns stored filename or null. */
    public static function photo(array $file): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ($file['error'] !== UPLOAD_ERR_OK) throw new \RuntimeException('Upload failed (code ' . $file['error'] . ').');
        if ($file['size'] > 3 * 1024 * 1024) throw new \RuntimeException('Photo must be under 3 MB.');
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            throw new \RuntimeException('Photo must be a JPG, PNG, WEBP or GIF image.');
        }
        if (!function_exists('imagecreatefromstring')) {
            throw new \RuntimeException('GD extension missing on server; enable it in cPanel → Select PHP Version.');
        }
        $src = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
        if (!$src) throw new \RuntimeException('Could not read that image.');
        [$w, $h] = [imagesx($src), imagesy($src)];
        $side = min($w, $h);
        $dst = imagecreatetruecolor(400, 400);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, (int)(($w - $side) / 2), (int)(($h - $side) / 2), 400, 400, $side, $side);
        $name = bin2hex(random_bytes(12)) . '.jpg';
        $dir = PUBLIC_ROOT . '/uploads';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        imagejpeg($dst, $dir . '/' . $name, 85);
        imagedestroy($src); imagedestroy($dst);
        return $name;
    }

    public static function remove(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{24}\.jpg$/', $name)) @unlink(PUBLIC_ROOT . '/uploads/' . $name);
    }
}
