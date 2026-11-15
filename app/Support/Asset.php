<?php

namespace App\Support;

/**
 * Versioned public asset URLs.
 *
 * Static files are served by nginx with "expires max" (10-year cache), so any
 * file that can change must carry a version in its URL or returning visitors
 * keep the old copy forever. The version is the file's modification time.
 */
class Asset
{
    /** @var array<string, string> */
    private static array $versions = [];

    public static function url(string $path): string
    {
        $path = ltrim($path, '/');

        if (! array_key_exists($path, self::$versions)) {
            $file = public_path($path);
            self::$versions[$path] = is_file($file) ? (string) filemtime($file) : '';
        }

        $url = asset($path);

        return self::$versions[$path] === '' ? $url : $url.'?v='.self::$versions[$path];
    }
}
