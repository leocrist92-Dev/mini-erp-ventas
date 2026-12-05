<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ReporteService;
use App\Services\ExcelService;
use App\Services\PdfService;

/**
 * Controlador del Módulo 4: Dashboard ejecutivo con Chart.js y reportes de cierre.
 */
class DashboardController extends Controller
{
    private ReporteService $reporteService;
    private ExcelService $excelService;
    private PdfService $pdfService;

    public function __construct(\PDO $db, array $appConfig)
    {
        parent::__construct($db, $appConfig);
        $this->reporteService = new ReporteService($db);
        $this->excelService   = new ExcelService($db);
        $this->pdfService     = new PdfService($appConfig);
    }

    public function index(): void
    {
        $datos = $this->reporteService->obtenerDatosDashboard();

        $this->view('dashboard/index', [
            'pageTitle'    => 'Dashboard Financiero y Operativo',
            'kpis'         => $datos['kpis'],
            'stockCritico' => $datos['stockCritico'],
        ]);
    }

    /**
     * Endpoint JSON consumido por `public/assets/js/dashboard.js` para renderizar Chart.js.
     */
    public function apiResumen(): void
    {
        $datos = $this->reporteService->obtenerDatosDashboard();

        $this->json([
            'ok'              => true,
            'kpis'            => $datos['kpis'],
            'flujoMensual'    => $datos['flujoMensual'],
            'topProductos'    => $datos['topProductos'],
            'ventasCategoria' => $datos['ventasCategoria'],
        ]);
    }

    /**
     * Vista de reporte gerencial de cierre de caja y rentabilidad por rango de fechas.
     */
    public function cierreCaja(): void
    {
        $fechaInicio = (string) $this->query('fecha_inicio', date('Y-m-01'));
        $fechaFin    = (string) $this->query('fecha_fin', date('Y-m-d'));

        $reporte = $this->reporteService->obtenerCierreYRentabilidad($fechaInicio, $fechaFin);

        $this->view('dashboard/cierre', [
            'pageTitle'   => 'Reporte de Cierre de Caja y Rentabilidad',
            'fechaInicio' => $fechaInicio,
            'fechaFin'    => $fechaFin,
            'ventas'      => $reporte['ventas'],
            'resumen'     => $reporte['resumen'],
        ]);
    }

    public function exportarExcel(): void
    {
        $fechaInicio = (string) $this->query('fecha_inicio', date('Y-m-01'));
        $fechaFin    = (string) $this->query('fecha_fin', date('Y-m-d'));
        $reporte     = $this->reporteService->obtenerCierreYRentabilidad($fechaInicio, $fechaFin);
        $empresa     = $this->appConfig['company']['name'] ?? 'Mini-ERP Comercial';

        $this->excelService->exportarReporteCierre(
            $reporte['ventas'],
            $reporte['resumen'],
            $fechaInicio,
            $fechaFin,
            $empresa
        );
    }

    public function exportarPdf(): void
    {
        $fechaInicio = (string) $this->query('fecha_inicio', date('Y-m-01'));
        $fechaFin    = (string) $this->query('fecha_fin', date('Y-m-d'));
        $reporte     = $this->reporteService->obtenerCierreYRentabilidad($fechaInicio, $fechaFin);

        $this->pdfService->generarReporteCierre(
            $reporte['ventas'],
            $reporte['resumen'],
            $fechaInicio,
            $fechaFin
        );
    }
}