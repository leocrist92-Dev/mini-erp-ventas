<?php

namespace App\Middleware;

use App\Core\Session;

/**
 * Verifica que el usuario autenticado posea uno de los roles permitidos
 * para ejecutar la ruta solicitada (Control de Acceso Basado en Roles).
 */
class RoleMiddleware
{
    public function __construct(
        private array $allowedRoles
    ) {}

    public function handle(): void
    {
        $currentRole = Session::userRole();

        if ($currentRole === null || !in_array($currentRole, $this->allowedRoles, true)) {
            $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
                && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

            http_response_code(403);

            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok'      => false,
                    'message' => 'Acceso denegado (403): Su perfil no tiene permisos para esta operación.',
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>403 Acceso Denegado</title>';
            echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>';
            echo '<body class="bg-light d-flex align-items-center justify-content-center vh-100">';
            echo '<div class="card shadow-sm border-0 p-4 text-center" style="max-width:460px;">';
            echo '<div class="display-4 fw-bold text-danger mb-2">403</div>';
            echo '<h4 class="fw-bold text-dark">Acceso Restringido</h4>';
            echo '<p class="text-muted">Tu rol actual (<strong>' . htmlspecialchars((string) $currentRole, ENT_QUOTES, 'UTF-8') . '</strong>) no está autorizado para ingresar a este módulo.</p>';
            echo '<a href="/dashboard" class="btn btn-primary mt-2">Volver al Panel Principal</a>';
            echo '</div></body></html>';
            exit;
        }
    }
}