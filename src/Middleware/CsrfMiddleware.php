<?php

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Session;

/**
 * Protege todas las peticiones mutadoras (POST / AJAX) verificando que
 * incluyan el token criptográfico CSRF generado en la sesión actual.
 */
class CsrfMiddleware
{
    public function handle(): void
    {
        $submittedToken = $_POST['_csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? null;

        if (!Csrf::verify($submittedToken)) {
            $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
                && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

            http_response_code(419);

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok'      => false,
                    'message' => 'Token de seguridad CSRF inválido o expirado. Recargue la página.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            Session::flash('error', 'Token de seguridad inválido o sesión expirada. Intente nuevamente.');
            $defaultLogin = (defined('BASE_URL') ? BASE_URL : '') . '/login';
            $referer      = $_SERVER['HTTP_REFERER'] ?? $defaultLogin;
            header('Location: ' . $referer);
            exit;
        }
    }
}