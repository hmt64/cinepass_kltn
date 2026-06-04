<?php

declare(strict_types=1);

namespace Core;

final class Auth
{
    private static string $sessionKey = 'auth_user';

    public static function init(array $config): void
    {
        self::$sessionKey = $config['session_key'] ?? 'auth_user';
    }

    public static function check(): bool
    {
        return !empty($_SESSION[self::$sessionKey]);
    }

    public static function user(): ?array
    {
        return $_SESSION[self::$sessionKey] ?? null;
    }

    public static function login(array $user): void
    {
        $_SESSION[self::$sessionKey] = $user;
    }

    public static function logout(): void
    {
        unset($_SESSION[self::$sessionKey]);
    }

    public static function requireAuth(string $redirect = '/admin/login'): bool
    {
        if (self::check()) {
            return true;
        }

        header('Location: ' . url($redirect));
        return false;
    }
}
