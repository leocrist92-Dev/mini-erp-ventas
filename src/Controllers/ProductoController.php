<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ProductoModel;
use App\Models\CategoriaModel;
use App\Models\KardexModel;
use App\Services\InventarioService;
use App\Services\ExcelService;
use Exception;

/**
 * Controlador principal del Módulo 1 (Catálogo, Inventario, Kardex y Excel).
 */
class ProductoController extends Controller
{
    private ProductoModel $productoModel;
    private CategoriaModel $categoriaModel;
    private KardexModel $kardexModel;
    private InventarioService $inventarioService;
    private ExcelService $excelService;

    public function __construct(\PDO $db, array $appConfig)
    {
        parent::__construct($db, $appConfig);
        $this->productoModel     = new ProductoModel($db);
        $this->categoriaModel    = new CategoriaModel($db);
        $this->kardexModel       = new KardexModel($db);
        $this->inventarioService = new InventarioService($db);
        $this->excelService      = new ExcelService($db);
    }

    public function index(): void
    {
        $soloCriticos = $this->query('solo_criticos') === '1';

        $this->view('inventario/index', [
            'pageTitle'    => $soloCriticos ? 'Productos en Stock Crítico' : 'Catálogo e Inventario',
            'productos'    => $this->productoModel->allWithCategory($soloCriticos),
            'soloCriticos' => $soloCriticos,
        ]);
    }

    public function create(): void
    {
        $this->view('inventario/form', [
            'pageTitle'  => 'Registrar Nuevo Producto',
            'categorias' => $this->categoriaModel->allActive(),
            'producto'   => null,
        ]);
    }

    public function store(): void
    {
        $sku          = strtoupper((string) $this->post('sku', ''));
        $barcode      = (string) $this->post('codigo_barras', '');
        $nombre       = (string) $this->post('nombre', '');
        $categoriaId  = (int) $this->post('categoria_id', 0);
        $unidad       = (string) $this->post('unidad_medida', 'UND');
        $precioCompra = (float) $this->post('precio_compra', 0);
        $precioVenta  = (float) $this->post('precio_venta', 0);
        $stockInicial = (int) $this->post('stock_actual', 0);
        $stockMinimo  = (int) $this->post('stock_minimo', 5);
        $descripcion  = (string) $this->post('descripcion', '');

        if ($sku === '' || mb_strlen($nombre) < 3 || $categoriaId <= 0 || $precioVenta <= 0) {
            Session::flash('error', 'Complete todos los campos obligatorios. El precio de venta debe ser mayor a 0.');
            $this->redirect('/productos/crear');
        }

        if ($this->productoModel->skuExists($sku)) {
            Session::flash('error', "El código SKU '{$sku}' ya está registrado en otro producto.");
            $this->redirect('/productos/crear');
        }

        if ($this->productoModel->barcodeExists($barcode)) {
            Session::flash('error', "El código de barras '{$barcode}' ya pertenece a otro producto.");
            $this->redirect('/productos/crear');
        }

        try {
            $this->inventarioService->crearProducto((int) Session::userId(), [
                'categoria_id'  => $categoriaId,
                'sku'           => $sku,
                'codigo_barras' => $barcode,
                'nombre'        => $nombre,
                'descripcion'   => $descripcion,
                'unidad_medida' => $unidad,
                'precio_compra' => max(0, $precioCompra),
                'precio_venta'  => $precioVenta,
                'stock_actual'  => max(0, $stockInicial),
                'stock_minimo'  => max(0, $stockMinimo),
                'estado'        => 'ACTIVO',
            ]);

            Session::flash('success', "Producto '{$nombre}' registrado correctamente.");
            $this->redirect('/productos');
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/productos/crear');
        }
    }

    public function edit(string $id): void
    {
        $producto = $this->productoModel->findById((int) $id);
        if (!$producto) {
            Session::flash('error', 'El producto solicitado no existe.');
            $this->redirect('/productos');
        }

        $this->view('inventario/form', [
            'pageTitle'  => 'Editar Producto: ' . $producto['sku'],
            'categorias' => $this->categoriaModel->allActive(),
            'producto'   => $producto,
        ]);
    }

    public function update(string $id): void
    {
        $prodId       = (int) $id;
        $sku          = strtoupper((string) $this->post('sku', ''));
        $barcode      = (string) $this->post('codigo_barras', '');
        $nombre       = (string) $this->post('nombre', '');
        $categoriaId  = (int) $this->post('categoria_id', 0);
        $unidad       = (string) $this->post('unidad_medida', 'UND');
        $precioCompra = (float) $this->post('precio_compra', 0);
        $precioVenta  = (float) $this->post('precio_venta', 0);
        $stockMinimo  = (int) $this->post('stock_minimo', 5);
        $estado       = (string) $this->post('estado', 'ACTIVO');
        $descripcion  = (string) $this->post('descripcion', '');

        if ($sku === '' || mb_strlen($nombre) < 3 || $categoriaId <= 0 || $precioVenta <= 0) {
            Session::flash('error', 'Datos inválidos al actualizar el producto.');
            $this->redirect("/productos/{$prodId}/editar");
        }

        if ($this->productoModel->skuExists($sku, $prodId)) {
            Session::flash('error', "El SKU '{$sku}' ya pertenece a otro artículo.");
            $this->redirect("/productos/{$prodId}/editar");
        }

        if ($this->productoModel->barcodeExists($barcode, $prodId)) {
            Session::flash('error', "El código de barras '{$barcode}' ya pertenece a otro artículo.");
            $this->redirect("/productos/{$prodId}/editar");
        }

        $this->productoModel->update($prodId, [
            'categoria_id'  => $categoriaId,
            'sku'           => $sku,
            'codigo_barras' => $barcode,
            'nombre'        => $nombre,
            'descripcion'   => $descripcion,
            'unidad_medida' => $unidad,
            'precio_compra' => max(0, $precioCompra),
            'precio_venta'  => $precioVenta,
            'stock_minimo'  => max(0, $stockMinimo),
            'estado'        => in_array($estado, ['ACTIVO', 'INACTIVO'], true) ? $estado : 'ACTIVO',
        ]);

        Session::flash('success', 'Producto actualizado correctamente.');
        $this->redirect('/productos');
    }

    public function kardex(string $id): void
    {
        $producto = $this->productoModel->findById((int) $id);
        if (!$producto) {
            Session::flash('error', 'Producto no encontrado.');
            $this->redirect('/productos');
        }

        $this->view('inventario/kardex', [
            'pageTitle'   => 'Kardex de Inventario: ' . $producto['sku'],
            'producto'    => $producto,
            'movimientos' => $this->kardexModel->getByProducto((int) $id),
        ]);
    }

    public function ajustarStock(string $id): void
    {
        $prodId   = (int) $id;
        $tipo     = (string) $this->post('tipo_movimiento', '');
        $cantidad = (int) $this->post('cantidad', 0);
        $motivo   = (string) $this->post('motivo', '');
        $user     = Session::user();

        try {
            $this->inventarioService->registrarAjusteManual(
                $prodId,
                (int) $user['id'],
                (string) $user['email'],
                $tipo,
                $cantidad,
                $motivo
            );
            Session::flash('success', 'Ajuste de inventario aplicado y registrado en el Kardex.');
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '/productos';
        $this->redirect($referer);
    }

    public function exportarExcel(): void
    {
        $productos = $this->productoModel->allWithCategory(false);
        $empresa   = $this->appConfig['company']['name'] ?? 'Mini-ERP Comercial';
        $this->excelService->exportarInventario($productos, $empresa);
    }

    public function showImportar(): void
    {
        $this->view('inventario/importar', [
            'pageTitle' => 'Importación Masiva de Inventario (Excel)',
        ]);
    }

    public function descargarPlantilla(): void
    {
        $categorias = $this->categoriaModel->allActive();
        $this->excelService->descargarPlantillaImportacion($categorias);
    }

    public function importarExcel(): void
    {
        if (empty($_FILES['archivo_excel']['tmp_name']) || $_FILES['archivo_excel']['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', 'Debe seleccionar un archivo Excel (.xlsx) válido.');
            $this->redirect('/productos/importar');
        }

        $ext = strtolower(pathinfo($_FILES['archivo_excel']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            Session::flash('error', 'Formato no soportado. Solo se permiten archivos .xlsx o .xls.');
            $this->redirect('/productos/importar');
        }

        try {
            $resultado = $this->excelService->importarProductosDesdeExcel(
                $_FILES['archivo_excel']['tmp_name'],
                (int) Session::userId()
            );

            Session::flash(
                'success',
                "Importación exitosa: {$resultado['creados']} productos creados y {$resultado['actualizados']} actualizados."
            );
            $this->redirect('/productos');
        } catch (Exception $e) {
            Session::flash('error_importacion', $e->getMessage());
            $this->redirect('/productos/importar');
        }
    }

    /**
     * Endpoint JSON consumido por Select2 en Punto de Venta (POS) y Compras.
     */
    public function buscarAjax(): void
    {
        $term          = (string) $this->query('q', '');
        $onlyWithStock = $this->query('con_stock') === '1';

        $items = $this->productoModel->searchForSelect2($term, $onlyWithStock);
        $results = array_map(static function (array $p): array {
            return [
                'id'            => (int) $p['id'],
                'text'          => "[{$p['sku']}] {$p['nombre']} — Stock: {$p['stock_actual']} {$p['unidad_medida']}",
                'sku'           => $p['sku'],
                'nombre'        => $p['nombre'],
                'unidad_medida' => $p['unidad_medida'],
                'precio_compra' => (float) $p['precio_compra'],
                'precio_venta'  => (float) $p['precio_venta'],
                'stock_actual'  => (int) $p['stock_actual'],
            ];
        }, $items);

        $this->json(['results' => $results]);
    }
}