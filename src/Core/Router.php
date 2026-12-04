<?php

namespace App\Core;

use PDO;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\CsrfMiddleware;

/**
 * Enrutador HTTP con soporte para parámetros dinámicos ({id}) y tubería de Middlewares.
 */
class Router
{
    private array $routes = [];

    public function __construct(
        private PDO $db,
        private array $appConfig
    ) {}

    public function get(string $path, array $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, array $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    private function addRoute(string $method, string $path, array $handler, array $middlewares): void
    {
        $normalizedPath = '/' . trim($path, '/');
        if ($normalizedPath !== '/') {
            $normalizedPath = rtrim($normalizedPath, '/');
        }

        // Convierte /productos/{id}/editar en expresión regular ^/productos/([^/]+)/editar$
        $pattern = preg_replace('#\{([a-zA-Z0-9_]+)\}#', '([^/]+)', $normalizedPath);
        $regex   = '#^' . $pattern . '$#';

        $this->routes[$method][] = [
            'path'        => $normalizedPath,
            'regex'       => $regex,
            'handler'     => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $cleanUri = '/' . trim($uri, '/');
        if ($cleanUri !== '/') {
            $cleanUri = rtrim($cleanUri, '/');
        }

        foreach ($this->routes[$method] ?? [] as $route) {
            if (preg_match($route['regex'], $cleanUri, $matches)) {
                array_shift($matches); // Eliminar coincidencia completa, dejar solo parámetros

                // 1. Ejecutar Middlewares configurados para esta ruta
                foreach ($route['middlewares'] as $middlewareSpec) {
                    $this->runMiddleware($middlewareSpec);
                }

                // 2. Instanciar Controlador e invocar acción con parámetros
                [$controllerClass, $action] = $route['handler'];
                $controller = new $controllerClass($this->db, $this->appConfig);
                $controller->$action(...$matches);
                return;
            }
        }

        // Ruta no encontrada (404)
        http_response_code(404);
        echo '<div style="font-family:sans-serif;text-align:center;margin-top:80px;">';
        echo '<h1 style="font-size:48px;color:#1e293b;margin-bottom:8px;">404</h1>';
        echo '<p style="color:#64748b;">La ruta solicitada no existe en el sistema Mini-ERP.</p>';
        echo '<a href="/dashboard" style="color:#2563eb;text-decoration:none;font-weight:bold;">Volver al inicio</a>';
        echo '</div>';
    }

    private function runMiddleware(string $spec): void
    {
        if ($spec === 'auth') {
            (new AuthMiddleware())->handle();
            return;
        }

        if ($spec === 'csrf') {
            (new CsrfMiddleware())->handle();
            return;
        }

        if (str_starts_with($spec, 'role:')) {
            $rolesStr = substr($spec, 5);
            $allowedRoles = array_map('trim', explode(',', $rolesStr));
            (new RoleMiddleware($allowedRoles))->handle();
            return;
        }
    }
}