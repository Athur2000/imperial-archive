<?php

declare(strict_types=1);

final class Auth
{
    public static function check(): bool
    {
        return (bool) Session::get('user');
    }

    public static function user(): ?array
    {
        $user = Session::get('user');
        return is_array($user) ? $user : null;
    }

    public static function id(): ?int
    {
        $id = self::user()['id'] ?? null;
        return is_numeric($id) ? (int) $id : null;
    }

    public static function role(): string
    {
        return (string) (self::user()['role'] ?? 'visitor');
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user', [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role_name'] ?? $user['role'] ?? 'player',
        ]);
    }

    public static function logout(): void
    {
        Session::destroy();
        Session::start();
    }

    public static function hasRole(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }
}
