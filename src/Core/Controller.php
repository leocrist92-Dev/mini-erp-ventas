<?php

namespace App\Core;

use PDO;
use RuntimeException;

/**
 * Clase base heredada por todos los controladores del Mini-ERP.
 * Provee renderizado de vistas con layout, respuestas JSON, redirecciones y sanitización.
 */
abstract class Controller
{
    public function __construct(
        protected PDO $db,
        protected array $appConfig
    ) {}

    /**
     * Renderiza una vista dentro de la plantilla maestra (header + sidebar + contenido + footer).
     */
    protected function view(string $viewPath, array $data = [], bool $useLayout = true): void
    {
        $fullViewFile = BASE_PATH . '/src/Views/' . ltrim($viewPath, '/') . '.php';
        if (!file_exists($fullViewFile)) {
            throw new RuntimeException("Vista no encontrada: {$viewPath}");
        }

        // Variables globales disponibles automáticamente en todas las vistas
        $sharedData = [
            'appConfig'   => $this->appConfig,
            'authUser'    => Session::user(),
            'csrfToken'   => Csrf::token(),
            'csrfField'   => Csrf::field(),
            'flashes'     => Session::getFlashes(),
            'currentPath' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
        ];

        extract(array_merge($sharedData, $data), EXTR_SKIP);

        if ($useLayout) {
            require BASE_PATH . '/src/Views/layouts/header.php';
            require BASE_PATH . '/src/Views/layouts/sidebar.php';
            require $fullViewFile;
            require BASE_PATH . '/src/Views/layouts/footer.php';
        } else {
            require $fullViewFile;
        }
    }

    /**
     * Devuelve una respuesta JSON estructurada (usada por Select2, POS y Chart.js).
     */
    protected function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Redirige hacia una ruta interna y detiene la ejecución.
     */
    protected function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }

    /**
     * Obtiene y limpia un campo enviado por POST.
     */
    protected function post(string $key, mixed $default = null): mixed
    {
        if (!isset($_POST[$key])) {
            return $default;
        }
        return is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
    }

    /**
     * Obtiene un parámetro enviado por GET.
     */
    protected function query(string $key, mixed $default = null): mixed
    {
        if (!isset($_GET[$key])) {
            return $default;
        }
        return is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key];
    }

    /**
     * Escapa cadenas para prevenir Cross-Site Scripting (XSS).
     */
    protected function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}