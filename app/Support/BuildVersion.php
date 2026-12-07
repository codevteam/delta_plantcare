<?php

namespace App\Support;

final class BuildVersion
{
    public static function current(): string
    {
        $path = public_path('build/version.txt');
        $version = is_file($path) ? trim((string) file_get_contents($path)) : '';

        return $version !== '' ? $version : (string) config('app.version', 'dev');
    }
}
