<?php

namespace App\Core;

/**
 * Genera y valida tokens criptográficos por sesión para prevenir ataques
 * Cross-Site Request Forgery (CSRF) en formularios y peticiones AJAX.
 */
class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        Session::start();
        if (!Session::has(self::SESSION_KEY)) {
            Session::set(self::SESSION_KEY, bin2hex(random_bytes(32)));
        }
        return (string) Session::get(self::SESSION_KEY);
    }

    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    public static function verify(?string $submittedToken): bool
    {
        $sessionToken = Session::get(self::SESSION_KEY);
        if (empty($sessionToken) || empty($submittedToken)) {
            return false;
        }
        return hash_equals((string) $sessionToken, (string) $submittedToken);
    }
}