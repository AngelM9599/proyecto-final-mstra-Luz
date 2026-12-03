<?php
namespace App\Helpers;
final class Cookie {
    public static function set(string $key, string $value, int $seconds = 3600): void { setcookie($key, $value, ['expires'=>time()+$seconds, 'path'=>'/', 'httponly'=>true, 'samesite'=>'Lax']); }
    public static function get(string $key): ?string { return $_COOKIE[$key] ?? null; }
    public static function forget(string $key): void { setcookie($key, '', ['expires'=>time()-3600, 'path'=>'/']); unset($_COOKIE[$key]); }
}

