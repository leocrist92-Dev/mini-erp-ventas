<?php
/**
 * Definición centralizada de rutas HTTP (Web y API JSON) y sus middlewares.
 * Formato: $router->get('/ruta', [Controlador::class, 'metodo'], ['middleware1', 'middleware2']);
 */

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\UsuarioController;
use App\Controllers\CategoriaController;
use App\Controllers\ProductoController;
use App\Controllers\ProveedorController;
use App\Controllers\CompraController;
use App\Controllers\ClienteController;
use App\Controllers\VentaController;

return function (Router $router): void {
    // =========================================================================
    // RUTAS PÚBLICAS DE AUTENTICACIÓN
    // =========================================================================
    $router->get('/', [AuthController::class, 'showLogin']);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login'], ['csrf']);
    $router->post('/logout', [AuthController::class, 'logout'], ['auth', 'csrf']);

    // =========================================================================
    // MÓDULO 4: DASHBOARD FINANCIERO Y REPORTES
    // =========================================================================
    $router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);
    $router->get('/api/dashboard/resumen', [DashboardController::class, 'apiResumen'], ['auth']);
    $router->get('/reportes/cierre', [DashboardController::class, 'cierreCaja'], ['auth', 'role:ADMIN']);
    $router->get('/reportes/exportar-excel', [DashboardController::class, 'exportarExcel'], ['auth', 'role:ADMIN']);
    $router->get('/reportes/exportar-pdf', [DashboardController::class, 'exportarPdf'], ['auth', 'role:ADMIN']);

    // =========================================================================
    // MÓDULO 0: GESTIÓN DE USUARIOS (EXCLUSIVO ADMIN)
    // =========================================================================
    $router->get('/usuarios', [UsuarioController::class, 'index'], ['auth', 'role:ADMIN']);
    $router->post('/usuarios/guardar', [UsuarioController::class, 'store'], ['auth', 'role:ADMIN', 'csrf']);
    $router->post('/usuarios/{id}/actualizar', [UsuarioController::class, 'update'], ['auth', 'role:ADMIN', 'csrf']);
    $router->post('/usuarios/{id}/estado', [UsuarioController::class, 'toggleEstado'], ['auth', 'role:ADMIN', 'csrf']);

    // =========================================================================
    // MÓDULO 1: CATÁLOGO, INVENTARIO, KARDEX Y EXCEL
    // =========================================================================
    $router->get('/categorias', [CategoriaController::class, 'index'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->post('/categorias/guardar', [CategoriaController::class, 'store'], ['auth', 'role:ADMIN,ALMACENISTA', 'csrf']);
    $router->post('/categorias/{id}/actualizar', [CategoriaController::class, 'update'], ['auth', 'role:ADMIN,ALMACENISTA', 'csrf']);

    $router->get('/productos', [ProductoController::class, 'index'], ['auth']);
    $router->get('/productos/crear', [ProductoController::class, 'create'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->post('/productos/guardar', [ProductoController::class, 'store'], ['auth', 'role:ADMIN,ALMACENISTA', 'csrf']);
    $router->get('/productos/{id}/editar', [ProductoController::class, 'edit'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->post('/productos/{id}/actualizar', [ProductoController::class, 'update'], ['auth', 'role:ADMIN,ALMACENISTA', 'csrf']);
    $router->get('/productos/{id}/kardex', [ProductoController::class, 'kardex'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->post('/productos/{id}/ajuste', [ProductoController::class, 'ajustarStock'], ['auth', 'role:ADMIN,ALMACENISTA', 'csrf']);

    // Importación y Exportación Excel (PhpSpreadsheet)
    $router->get('/productos/exportar-excel', [ProductoController::class, 'exportarExcel'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->get('/productos/importar', [ProductoController::class, 'showImportar'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->get('/productos/plantilla-excel', [ProductoController::class, 'descargarPlantilla'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->post('/productos/importar-excel', [ProductoController::class, 'importarExcel'], ['auth', 'role:ADMIN,ALMACENISTA', 'csrf']);

    // Endpoint AJAX para buscador Select2 (POS y Compras)
    $router->get('/api/productos/buscar', [ProductoController::class, 'buscarAjax'], ['auth']);

    // =========================================================================
    // MÓDULO 2: PROVEEDORES Y COMPRAS (ENTRADAS DE INVENTARIO)
    // =========================================================================
    $router->get('/proveedores', [ProveedorController::class, 'index'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->post('/proveedores/guardar', [ProveedorController::class, 'store'], ['auth', 'role:ADMIN,ALMACENISTA', 'csrf']);
    $router->post('/proveedores/{id}/actualizar', [ProveedorController::class, 'update'], ['auth', 'role:ADMIN,ALMACENISTA', 'csrf']);

    $router->get('/compras', [CompraController::class, 'index'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->get('/compras/crear', [CompraController::class, 'create'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->post('/compras/guardar', [CompraController::class, 'store'], ['auth', 'role:ADMIN,ALMACENISTA', 'csrf']);
    $router->get('/compras/{id}/detalle', [CompraController::class, 'show'], ['auth', 'role:ADMIN,ALMACENISTA']);
    $router->post('/compras/{id}/anular', [CompraController::class, 'anular'], ['auth', 'role:ADMIN', 'csrf']);

    // =========================================================================
    // MÓDULO 3: CLIENTES, PUNTO DE VENTA (POS) Y FACTURACIÓN PDF
    // =========================================================================
    $router->get('/clientes', [ClienteController::class, 'index'], ['auth', 'role:ADMIN,VENDEDOR']);
    $router->post('/clientes/guardar', [ClienteController::class, 'store'], ['auth', 'role:ADMIN,VENDEDOR', 'csrf']);
    $router->post('/clientes/{id}/actualizar', [ClienteController::class, 'update'], ['auth', 'role:ADMIN,VENDEDOR', 'csrf']);
    $router->post('/api/clientes/rapido', [ClienteController::class, 'storeRapidoAjax'], ['auth', 'role:ADMIN,VENDEDOR', 'csrf']);

    $router->get('/pos', [VentaController::class, 'pos'], ['auth', 'role:ADMIN,VENDEDOR']);
    $router->post('/ventas/guardar', [VentaController::class, 'store'], ['auth', 'role:ADMIN,VENDEDOR', 'csrf']);
    $router->get('/ventas', [VentaController::class, 'index'], ['auth', 'role:ADMIN,VENDEDOR']);
    $router->get('/ventas/{id}/detalle', [VentaController::class, 'show'], ['auth', 'role:ADMIN,VENDEDOR']);
    $router->get('/ventas/{id}/pdf', [VentaController::class, 'generarPdf'], ['auth', 'role:ADMIN,VENDEDOR']);
    $router->post('/ventas/{id}/anular', [VentaController::class, 'anular'], ['auth', 'role:ADMIN', 'csrf']);
};