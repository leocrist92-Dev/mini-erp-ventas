<?php

namespace App\Models;

use PDO;

/**
 * Encapsula las consultas SQL sobre las tablas `ventas` y `detalle_ventas`.
 */
class VentaModel
{
    public function __construct(private PDO $db) {}

    /**
     * Lista el historial de ventas con filtros opcionales por fechas, cliente y método de pago.
     */
    public function allFiltered(
        ?string $fechaInicio = null,
        ?string $fechaFin = null,
        ?int $clienteId = null,
        ?string $metodoPago = null
    ): array {
        $sql = "SELECT v.*,
                       c.nombre_completo AS cliente_nombre,
                       c.tipo_documento AS cliente_tipo_doc,
                       c.numero_documento AS cliente_documento,
                       u.nombre_completo AS vendedor_nombre
                FROM ventas v
                INNER JOIN clientes c ON c.id = v.cliente_id
                INNER JOIN usuarios u ON u.id = v.usuario_id
                WHERE 1 = 1";

        $params = [];

        if (!empty($fechaInicio)) {
            $sql .= " AND DATE(v.fecha_venta) >= :f_ini";
            $params[':f_ini'] = $fechaInicio;
        }
        if (!empty($fechaFin)) {
            $sql .= " AND DATE(v.fecha_venta) <= :f_fin";
            $params[':f_fin'] = $fechaFin;
        }
        if (!empty($clienteId)) {
            $sql .= " AND v.cliente_id = :cli_id";
            $params[':cli_id'] = $clienteId;
        }
        if (!empty($metodoPago)) {
            $sql .= " AND v.metodo_pago = :metodo";
            $params[':metodo'] = $metodoPago;
        }

        $sql .= " ORDER BY v.fecha_venta DESC, v.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene la cabecera completa de una factura de venta con datos del cliente y cajero.
     */
    public function findByIdWithRelations(int $id): ?array
    {
        $sql = "SELECT v.*,
                       c.nombre_completo AS cliente_nombre,
                       c.tipo_documento AS cliente_tipo_doc,
                       c.numero_documento AS cliente_documento,
                       c.telefono AS cliente_telefono,
                       c.email AS cliente_email,
                       c.direccion AS cliente_direccion,
                       u.nombre_completo AS vendedor_nombre
                FROM ventas v
                INNER JOIN clientes c ON c.id = v.cliente_id
                INNER JOIN usuarios u ON u.id = v.usuario_id
                WHERE v.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Obtiene las líneas de detalle de una venta incluyendo el costo histórico para utilidad.
     */
    public function getDetalles(int $ventaId): array
    {
        $sql = "SELECT dv.*,
                       p.sku,
                       p.nombre AS producto_nombre,
                       p.unidad_medida,
                       ((dv.precio_unitario_venta - dv.costo_unitario_momento) * dv.cantidad) AS utilidad_linea
                FROM detalle_ventas dv
                INNER JOIN productos p ON p.id = dv.producto_id
                WHERE dv.venta_id = :venta_id
                ORDER BY dv.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':venta_id' => $ventaId]);
        return $stmt->fetchAll();
    }

    /**
     * Calcula los totales financieros consolidados de un rango de fechas para Cierre de Caja.
     */
    public function getResumenCierre(string $fechaInicio, string $fechaFin): array
    {
        $sqlVentas = "SELECT
                        COUNT(v.id) AS cantidad_ventas,
                        COALESCE(SUM(v.subtotal), 0.00) AS subtotal_ventas,
                        COALESCE(SUM(v.descuento), 0.00) AS total_descuentos,
                        COALESCE(SUM(v.impuesto), 0.00) AS total_impuestos,
                        COALESCE(SUM(v.total), 0.00) AS total_facturado
                      FROM ventas v
                      WHERE v.estado = 'PAGADA'
                        AND DATE(v.fecha_venta) BETWEEN :f1 AND :f2";
        $stmtV = $this->db->prepare($sqlVentas);
        $stmtV->execute([':f1' => $fechaInicio, ':f2' => $fechaFin]);
        $totales = $stmtV->fetch() ?: [];

        $sqlCosto = "SELECT
                        COALESCE(SUM(dv.costo_unitario_momento * dv.cantidad), 0.00) AS costo_ventas,
                        COALESCE(SUM((dv.precio_unitario_venta - dv.costo_unitario_momento) * dv.cantidad), 0.00) AS utilidad_bruta
                     FROM detalle_ventas dv
                     INNER JOIN ventas v ON v.id = dv.venta_id
                     WHERE v.estado = 'PAGADA'
                       AND DATE(v.fecha_venta) BETWEEN :f1 AND :f2";
        $stmtC = $this->db->prepare($sqlCosto);
        $stmtC->execute([':f1' => $fechaInicio, ':f2' => $fechaFin]);
        $costos = $stmtC->fetch() ?: [];

        $sqlMetodos = "SELECT metodo_pago, COUNT(id) AS cantidad, COALESCE(SUM(total), 0.00) AS monto
                       FROM ventas
                       WHERE estado = 'PAGADA'
                         AND DATE(fecha_venta) BETWEEN :f1 AND :f2
                       GROUP BY metodo_pago";
        $stmtM = $this->db->prepare($sqlMetodos);
        $stmtM->execute([':f1' => $fechaInicio, ':f2' => $fechaFin]);

        return array_merge($totales, $costos, [
            'por_metodo_pago' => $stmtM->fetchAll(),
        ]);
    }
}