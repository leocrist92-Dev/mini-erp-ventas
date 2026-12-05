<?php
/**
 * FRONT CONTROLLER - PUNTO DE ENTRADA ÚNICO DEL SISTEMA MINI-ERP
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

// 1. Cargar Autoloader PSR-4 de Composer
$autoloadFile = BASE_PATH . '/vendor/autoload.php';
if (!file_exists($autoloadFile)) {
    http_response_code(500);
    die('Error crítico: No se encontró vendor/autoload.php. Ejecute "composer install" en la raíz del proyecto.');
}
require_once $autoloadFile;

// 2. Cargar variables de entorno desde .env (si existe)
if (file_exists(BASE_PATH . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
    $dotenv->safeLoad();
}

// 3. Cargar configuración global y establecer zona horaria
$appConfig = require BASE_PATH . '/config/app.php';
require_once BASE_PATH . '/config/database.php';
date_default_timezone_set($appConfig['timezone']);

// 4. Manejador global de excepciones no capturadas con registro en log
set_exception_handler(function (Throwable $e) use ($appConfig): void {
    $logDir = BASE_PATH . '/storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }

    $logMessage = sprintf(
        "[%s] %s: %s in %s:%d\nStack trace:\n%s\n\n",
        date('Y-m-d H:i:s'),
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    @file_put_contents($logDir . '/app.log', $logMessage, FILE_APPEND);

    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    http_response_code(500);

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'      => false,
            'message' => $appConfig['debug'] ? $e->getMessage() : 'Error interno del servidor. Consulte al administrador.',
        ]);
        exit;
    }

    if ($appConfig['debug']) {
        echo '<div style="font-family:sans-serif;padding:24px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;margin:20px;border-radius:8px;">';
        echo '<h2>Error de Aplicación (Modo Debug)</h2>';
        echo '<p><strong>Mensaje:</strong> ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
        echo '<p><strong>Archivo:</strong> ' . htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8') . ' (Línea ' . $e->getLine() . ')</p>';
        echo '<pre style="background:#fff;padding:12px;overflow:auto;">' . htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8') . '</pre>';
        echo '</div>';
    } else {
        echo '<h1>500 - Error Interno del Servidor</h1><p>Ocurrió un problema inesperado. El incidente ha sido registrado.</p>';
    }
    exit;
});

// 5. Inicializar Sesión Segura, Base de Datos y Enrutador
use App\Core\Session;
use App\Core\Router;
use App\Config\Database;

Session::start();

$pdo    = Database::getConnection();
$router = new Router($pdo, $appConfig);

// Registrar tabla de rutas
$registerRoutes = require BASE_PATH . '/config/routes.php';
$registerRoutes($router);

// Despachar petición actual
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Soporte en caso de ejecutar dentro de un subdirectorio (ej. /mini-erp-ventas/public)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl   = ($scriptDir !== '/' && $scriptDir !== '') ? rtrim($scriptDir, '/') : '';
define('BASE_URL', $baseUrl);

if (BASE_URL !== '' && str_starts_with($uri, BASE_URL)) {
    $uri = substr($uri, strlen(BASE_URL)) ?: '/';
}

// Normalizar si se accede directamente incluyendo /index.php en la URL
if ($uri === '/index.php') {
    $uri = '/';
} elseif (str_starts_with($uri, '/index.php/')) {
    $uri = substr($uri, strlen('/index.php')) ?: '/';
}

$router->dispatch($method, $uri);