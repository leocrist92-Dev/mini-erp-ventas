<?php

namespace App\Middleware;

use App\Core\Session;

/**
 * Intercepta las peticiones a rutas protegidas para verificar que exista
 * una sesión autenticada válida y controla la expiración por inactividad.
 */
class AuthMiddleware
{
    private const INACTIVITY_TIMEOUT = 1800; // 30 minutos en segundos

    public function handle(): void
    {
        Session::start();

        // 1. Verificar existencia del usuario en sesión
        if (Session::userId() === null) {
            if ($this->isAjaxRequest()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok'      => false,
                    'message' => 'Su sesión ha expirado. Por favor inicie sesión nuevamente.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            Session::flash('warning', 'Debe iniciar sesión para acceder al sistema.');
            $loginUrl = (defined('BASE_URL') ? BASE_URL : '') . '/login';
            header('Location: ' . $loginUrl);
            exit;
        }

        // 2. Verificar tiempo máximo de inactividad
        $lastActivity = (int) Session::get('last_activity', time());
        if ((time() - $lastActivity) > self::INACTIVITY_TIMEOUT) {
            Session::destroy();
            Session::start();

            if ($this->isAjaxRequest()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok'      => false,
                    'message' => 'Sesión cerrada por inactividad (30 minutos).',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            Session::flash('warning', 'Tu sesión expiró tras 30 minutos de inactividad.');
            $loginUrl = (defined('BASE_URL') ? BASE_URL : '') . '/login';
            header('Location: ' . $loginUrl);
            exit;
        }

        // Actualizar marca de actividad reciente
        Session::set('last_activity', time());
    }

    private function isAjaxRequest(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}