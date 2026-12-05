<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\ClienteModel;
use App\Models\VentaModel;
use App\Services\VentaService;
use App\Services\PdfService;
use Exception;

/**
 * Controlador del Módulo 3: Punto de Venta (POS), historial, factura DomPDF y anulaciones.
 */
class VentaController extends Controller
{
    private ClienteModel $clienteModel;
    private VentaModel $ventaModel;
    private VentaService $ventaService;
    private PdfService $pdfService;

    public function __construct(\PDO $db, array $appConfig)
    {
        parent::__construct($db, $appConfig);
        $this->clienteModel = new ClienteModel($db);
        $this->ventaModel   = new VentaModel($db);
        $this->ventaService = new VentaService($db, (float) ($appConfig['iva'] ?? 0.19));
        $this->pdfService   = new PdfService($appConfig);
    }

    /**
     * Renderiza la interfaz interactiva del Punto de Venta (POS).
     */
    public function pos(): void
    {
        $this->view('ventas/pos', [
            'pageTitle' => 'Punto de Venta (POS)',
            'clientes'  => $this->clienteModel->allActive(),
            'tasaIva'   => (float) ($this->appConfig['iva'] ?? 0.19),
        ]);
    }

    /**
     * Procesa el cobro de una venta desde el POS (soporta petición JSON Fetch y POST tradicional).
     */
    public function store(): void
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $isJsonBody  = str_contains($contentType, 'application/json');

        if ($isJsonBody) {
            $payload  = json_decode((string) file_get_contents('php://input'), true) ?: [];
            $cabecera = [
                'cliente_id'    => $payload['cliente_id'] ?? 0,
                'metodo_pago'   => $payload['metodo_pago'] ?? 'EFECTIVO',
                'descuento'     => $payload['descuento'] ?? 0,
                'observaciones' => $payload['observaciones'] ?? '',
            ];
            $items = $payload['items'] ?? [];
        } else {
            $cabecera = [
                'cliente_id'    => $this->post('cliente_id'),
                'metodo_pago'   => $this->post('metodo_pago', 'EFECTIVO'),
                'descuento'     => $this->post('descuento', 0),
                'observaciones' => $this->post('observaciones', ''),
            ];
            $items = $_POST['items'] ?? [];
        }

        try {
            $resultado = $this->ventaService->registrarVenta(
                (int) Session::userId(),
                $cabecera,
                is_array($items) ? $items : []
            );

            if ($isJsonBody) {
                $this->json([
                    'ok'          => true,
                    'message'     => "Venta {$resultado['comprobante']} registrada exitosamente.",
                    'venta_id'    => $resultado['venta_id'],
                    'comprobante' => $resultado['comprobante'],
                    'total'       => $resultado['total'],
                    'pdf_url'     => "/ventas/{$resultado['venta_id']}/pdf",
                    'detalle_url' => "/ventas/{$resultado['venta_id']}/detalle",
                ]);
            }

            Session::flash('success', "Venta {$resultado['comprobante']} registrada correctamente.");
            $this->redirect("/ventas/{$resultado['venta_id']}/detalle");
        } catch (Exception $e) {
            if ($isJsonBody) {
                $this->json([
                    'ok'      => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            Session::flash('error', $e->getMessage());
            $this->redirect('/pos');
        }
    }

    /**
     * Lista el historial de facturas emitidas con filtros.
     */
    public function index(): void
    {
        $fechaInicio = $this->query('fecha_inicio', '');
        $fechaFin    = $this->query('fecha_fin', '');
        $clienteId   = (int) $this->query('cliente_id', 0);
        $metodoPago  = $this->query('metodo_pago', '');

        $ventas = $this->ventaModel->allFiltered(
            $fechaInicio !== '' ? $fechaInicio : null,
            $fechaFin !== '' ? $fechaFin : null,
            $clienteId > 0 ? $clienteId : null,
            $metodoPago !== '' ? $metodoPago : null
        );

        $this->view('ventas/index', [
            'pageTitle' => 'Historial de Ventas y Facturación',
            'ventas'    => $ventas,
            'clientes'  => $this->clienteModel->allActive(),
            'filtros'   => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin'    => $fechaFin,
                'cliente_id'   => $clienteId,
                'metodo_pago'  => $metodoPago,
            ],
        ]);
    }

    /**
     * Muestra el detalle completo de una factura de venta.
     */
    public function show(string $id): void
    {
        $ventaId = (int) $id;
        $venta   = $this->ventaModel->findByIdWithRelations($ventaId);

        if (!$venta) {
            Session::flash('error', 'La factura solicitada no existe.');
            $this->redirect('/ventas');
        }

        $this->view('ventas/detalle', [
            'pageTitle' => 'Factura ' . $venta['numero_comprobante'],
            'venta'     => $venta,
            'detalles'  => $this->ventaModel->getDetalles($ventaId),
        ]);
    }

    /**
     * Genera y descarga/muestra el PDF oficial de la factura mediante DomPDF.
     */
    public function generarPdf(string $id): void
    {
        $ventaId = (int) $id;
        $venta   = $this->ventaModel->findByIdWithRelations($ventaId);

        if (!$venta) {
            Session::flash('error', 'Factura no encontrada para generar PDF.');
            $this->redirect('/ventas');
        }

        $detalles = $this->ventaModel->getDetalles($ventaId);
        $this->pdfService->generarFacturaVenta($venta, $detalles);
    }

    /**
     * Anula una factura pagada y devuelve todas las unidades al inventario (Exclusivo ADMIN).
     */
    public function anular(string $id): void
    {
        $ventaId = (int) $id;
        $motivo  = (string) $this->post('motivo', '');
        $user    = Session::user();

        try {
            $this->ventaService->anularVenta(
                $ventaId,
                (int) $user['id'],
                (string) $user['email'],
                $motivo
            );
            Session::flash('success', 'Factura anulada. Las unidades retornaron al stock del inventario.');
        } catch (Exception $e) {
            Session::flash('error', $e->getMessage());
        }

        $this->redirect("/ventas/{$ventaId}/detalle");
    }
}