<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\CompraModel;
use App\Models\ProveedorModel;
use App\Services\CompraService;
use Exception;

/**
 * Controlador del Módulo 2: Registro de compras a proveedores, historial y anulación.
 */
class CompraController extends Controller
{
    private CompraModel $compraModel;
    private ProveedorModel $proveedorModel;
    private CompraService $compraService;

    public function __construct(\PDO $db, array $appConfig)
    {
        parent::__construct($db, $appConfig);
        $this->compraModel    = new CompraModel($db);
        $this->proveedorModel = new ProveedorModel($db);
        $this->compraService  = new CompraService($db, (float) ($appConfig['iva'] ?? 0.19));
    }

    public function index(): void
    {
        $fechaInicio = $this->query('fecha_inicio', '');
        $fechaFin    = $this->query('fecha_fin', '');
        $proveedorId = (int) $this->query('proveedor_id', 0);

        $compras = $this->compraModel->allFiltered(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null,
            $proveedorId > 0 ? $proveedorId : null
        );

        $this->view('compras/index', [
            'pageTitle'   => 'Historial de Compras',
            'compras'     => $compras,
            'proveedores' => $this->proveedorModel->allActive(),
            'filtros'     => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'proveedor_id' => $proveedorId,
            ],
        ]);
    }

    public function create(): void
    {
        $this->view('compras/crear', [
            'pageTitle'   => 'Registrar Compra a Proveedor',
            'proveedores' => $this->proveedorModel->allActive(),
            'tasaIva'     => (float) ($this->appConfig['iva'] ?? 0.19),
        ]);
    }

    public function store(): void
    {
        $cabecera = [
            'proveedor_id'             => $this->post('proveedor_id'),
            'numero_factura_proveedor' => $this->post('numero_factura_proveedor'),
            'fecha_compra'             => $this->post('fecha_compra', date('Y-m-d')),
            'observaciones'            => $this->post('observaciones', ''),
        ];

        $items = $_POST['items'] ?? [];

        try {
            $compraId = $this->compraService->registrarCompra(
                (int) Session::userId(),
                $cabecera,
                is_array($items) ? $items : []
            );

            Session::flash('success', 'Compra registrada exitosamente. El inventario y el Kardex fueron actualizados.');
            $this->redirect("/compras/{$compraId}/detalle");
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/compras/crear');
        }
    }

    public function show(string $id): void
    {
        $compraId = (int) $id;
        $compra   = $this->compraModel->findByIdWithRelations($compraId);

        if (!$compra) {
            Session::flash('error', 'La compra solicitada no existe.');
            $this->redirect('/compras');
        }

        $this->view('compras/detalle', [
            'pageTitle' => 'Detalle de Compra #' . $compraId,
            'compra'    => $compra,
            'detalles'  => $this->compraModel->getDetalles($compraId),
        ]);
    }

    public function anular(string $id): void
    {
        $compraId = (int) $id;
        $motivo   = (string) $this->post('motivo', '');
        $user     = Session::user();

        try {
            $this->compraService->anularCompra(
                $compraId,
                (int) $user['id'],
                (string) $user['email'],
                $motivo
            );
            Session::flash('success', 'La compra fue anulada y las unidades se revirtieron del inventario.');
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }

        $this->redirect("/compras/{$compraId}/detalle");
    }
}