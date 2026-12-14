<?php

declare(strict_types=1);

final class Csrf
{
    public static function token(): string
    {
        if (!Session::get('_csrf_token')) {
            Session::set('_csrf_token', bin2hex(random_bytes(32)));
        }
        return (string) Session::get('_csrf_token');
    }

    public static function validate(?string $token): bool
    {
        $stored = Session::get('_csrf_token');
        return is_string($stored) && is_string($token) && hash_equals($stored, $token);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
