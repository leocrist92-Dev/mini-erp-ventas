<?php

namespace App\Services;

use PDO;
use App\Models\DashboardModel;
use App\Models\VentaModel;

/**
 * Consolida métricas financieras y series temporales para el Dashboard (Chart.js)
 * y los reportes gerenciales de cierre de caja y rentabilidad.
 */
class ReporteService
{
    private DashboardModel $dashboardModel;
    private VentaModel $ventaModel;

    public function __construct(private PDO $db)
    {
        $this->dashboardModel = new DashboardModel($db);
        $this->ventaModel     = new VentaModel($db);
    }

    public function obtenerDatosDashboard(): array
    {
        return [
            'kpis'            => $this->dashboardModel->getKpis(),
            'flujoMensual'    => $this->dashboardModel->getFlujoMensual(),
            'topProductos'    => $this->dashboardModel->getTopProductos(5),
            'ventasCategoria' => $this->dashboardModel->getVentasPorCategoria(),
            'stockCritico'    => $this->dashboardModel->getProductosBajoStock(8),
        ];
    }

    public function obtenerCierreYRentabilidad(string $fechaInicio, string $fechaFin): array
    {
        $ventas  = $this->ventaModel->allFiltered($fechaInicio, $fechaFin);
        $resumen = $this->ventaModel->getResumenCierre($fechaInicio, $fechaFin);

        // Filtrar solo ventas pagadas para el listado contable del cierre
        $ventasPagadas = array_values(array_filter(
            $ventas,
            static fn(array $v): bool => $v['estado'] === 'PAGADA'
        ));

        return [
            'ventas'  => $ventasPagadas,
            'resumen' => $resumen,
        ];
    }
}