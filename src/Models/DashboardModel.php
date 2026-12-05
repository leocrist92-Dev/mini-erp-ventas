<?php

namespace App\Models;

use PDO;

/**
 * Ejecuta las consultas analíticas y lee las vistas SQL que alimentan los KPIs
 * y las gráficas de Chart.js en el Dashboard Financiero.
 */
class DashboardModel
{
    public function __construct(private PDO $db) {}

    /**
     * Obtiene los indicadores KPI principales (Hoy, Mes Actual, Utilidad Bruta y Stock Crítico).
     */
    public function getKpis(): array
    {
        $hoy       = date('Y-m-d');
        $inicioMes = date('Y-m-01');
        $finMes    = date('Y-m-t');

        // 1. Ventas de hoy
        $stmtHoy = $this->db->prepare(
            "SELECT COUNT(*) AS conteo, COALESCE(SUM(total), 0.00) AS monto
             FROM ventas WHERE estado = 'PAGADA' AND DATE(fecha_venta) = :hoy"
        );
        $stmtHoy->execute([':hoy' => $hoy]);
        $ventasHoy = $stmtHoy->fetch();

        // 2. Ventas del mes actual
        $stmtMes = $this->db->prepare(
            "SELECT COUNT(*) AS conteo, COALESCE(SUM(total), 0.00) AS monto
             FROM ventas WHERE estado = 'PAGADA' AND DATE(fecha_venta) BETWEEN :ini AND :fin"
        );
        $stmtMes->execute([':ini' => $inicioMes, ':fin' => $finMes]);
        $ventasMes = $stmtMes->fetch();

        // 3. Utilidad bruta real del mes (usando costo_unitario_momento)
        $stmtUtil = $this->db->prepare(
            "SELECT COALESCE(SUM((dv.precio_unitario_venta - dv.costo_unitario_momento) * dv.cantidad), 0.00) AS utilidad
             FROM detalle_ventas dv
             INNER JOIN ventas v ON v.id = dv.venta_id
             WHERE v.estado = 'PAGADA' AND DATE(v.fecha_venta) BETWEEN :ini AND :fin"
        );
        $stmtUtil->execute([':ini' => $inicioMes, ':fin' => $finMes]);
        $utilidadMes = (float) $stmtUtil->fetchColumn();

        // 4. Compras del mes
        $stmtComp = $this->db->prepare(
            "SELECT COALESCE(SUM(total), 0.00) AS monto
             FROM compras WHERE estado = 'COMPLETADA' AND DATE(fecha_compra) BETWEEN :ini AND :fin"
        );
        $stmtComp->execute([':ini' => $inicioMes, ':fin' => $finMes]);
        $comprasMes = (float) $stmtComp->fetchColumn();

        // 5. Productos en alerta de stock bajo
        $criticosCount = (int) $this->db->query("SELECT COUNT(*) FROM vw_productos_bajo_stock")->fetchColumn();

        return [
            'ventas_hoy_monto'   => (float) ($ventasHoy['monto'] ?? 0),
            'ventas_hoy_conteo'  => (int) ($ventasHoy['conteo'] ?? 0),
            'ventas_mes_monto'   => (float) ($ventasMes['monto'] ?? 0),
            'ventas_mes_conteo'  => (int) ($ventasMes['conteo'] ?? 0),
            'utilidad_mes_monto' => $utilidadMes,
            'compras_mes_monto'  => $comprasMes,
            'productos_criticos' => $criticosCount,
        ];
    }

    /**
     * Consulta la vista `vw_flujo_mensual` (últimos 12 meses) para Chart.js.
     */
    public function getFlujoMensual(): array
    {
        $sql = "SELECT mes, ingresos_ventas, egresos_compras, flujo_neto
                FROM vw_flujo_mensual
                ORDER BY mes DESC
                LIMIT 12";
        $rows = $this->db->query($sql)->fetchAll();
        return array_reverse($rows);
    }

    /**
     * Consulta los 5 productos líderes desde la vista `vw_top_productos_vendidos`.
     */
    public function getTopProductos(int $limit = 5): array
    {
        $stmt = $this->db->prepare("SELECT * FROM vw_top_productos_vendidos LIMIT :lim");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Distribución de ingresos por categoría de producto para gráfico circular Chart.js.
     */
    public function getVentasPorCategoria(): array
    {
        $sql = "SELECT c.nombre AS categoria,
                       COALESCE(SUM(dv.subtotal_linea), 0.00) AS ingresos
                FROM detalle_ventas dv
                INNER JOIN ventas v ON v.id = dv.venta_id
                INNER JOIN productos p ON p.id = dv.producto_id
                INNER JOIN categorias c ON c.id = p.categoria_id
                WHERE v.estado = 'PAGADA'
                GROUP BY c.id, c.nombre
                ORDER BY ingresos DESC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Lista los productos en alerta de stock crítico para la tabla rápida del Dashboard.
     */
    public function getProductosBajoStock(int $limit = 8): array
    {
        $stmt = $this->db->prepare("SELECT * FROM vw_productos_bajo_stock LIMIT :lim");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}