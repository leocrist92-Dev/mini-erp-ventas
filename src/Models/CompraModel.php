<?php

namespace App\Models;

use PDO;

/**
 * Encapsula las consultas SQL sobre `compras` y `detalle_compras`.
 */
class CompraModel
{
    public function __construct(private PDO $db) {}

    /**
     * Lista el historial de compras con filtros opcionales por fecha y proveedor.
     */
    public function allFiltered(?string $fechaInicio = null, ?string $fechaFin = null, ?int $proveedorId = null): array
    {
        $sql = "SELECT c.*,
                       pr.razon_social AS proveedor_nombre,
                       pr.nit_ruc AS proveedor_nit,
                       u.nombre_completo AS usuario_nombre
                FROM compras c
                INNER JOIN proveedores pr ON pr.id = c.proveedor_id
                INNER JOIN usuarios u ON u.id = c.usuario_id
                WHERE 1 = 1";

        $params = [];

        if (!empty($fechaInicio)) {
            $sql .= " AND DATE(c.fecha_compra) >= :f_ini";
            $params[':f_ini'] = $fechaInicio;
        }
        if (!empty($fechaFin)) {
            $sql .= " AND DATE(c.fecha_compra) <= :f_fin";
            $params[':f_fin'] = $fechaFin;
        }
        if (!empty($proveedorId)) {
            $sql .= " AND c.proveedor_id = :prov_id";
            $params[':prov_id'] = $proveedorId;
        }

        $sql .= " ORDER BY c.fecha_compra DESC, c.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Obtiene la cabecera completa de una compra por su ID.
     */
    public function findByIdWithRelations(int $id): ?array
    {
        $sql = "SELECT c.*,
                       pr.razon_social AS proveedor_nombre,
                       pr.nit_ruc AS proveedor_nit,
                       pr.telefono AS proveedor_telefono,
                       pr.email AS proveedor_email,
                       pr.direccion AS proveedor_direccion,
                       u.nombre_completo AS usuario_nombre
                FROM compras c
                INNER JOIN proveedores pr ON pr.id = c.proveedor_id
                INNER JOIN usuarios u ON u.id = c.usuario_id
                WHERE c.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Obtiene todas las líneas de detalle de una compra junto con los datos del producto.
     */
    public function getDetalles(int $compraId): array
    {
        $sql = "SELECT dc.*,
                       p.sku,
                       p.nombre AS producto_nombre,
                       p.unidad_medida
                FROM detalle_compras dc
                INNER JOIN productos p ON p.id = dc.producto_id
                WHERE dc.compra_id = :compra_id
                ORDER BY dc.id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':compra_id' => $compraId]);
        return $stmt->fetchAll();
    }

    /**
     * Verifica si un proveedor ya tiene registrada una factura con el mismo número.
     */
    public function invoiceExistsForProvider(int $proveedorId, string $numeroFactura): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM compras
             WHERE proveedor_id = :prov_id
               AND LOWER(numero_factura_proveedor) = LOWER(:num_fac)
               AND estado = 'COMPLETADA'"
        );
        $stmt->execute([
            ':prov_id' => $proveedorId,
            ':num_fac' => trim($numeroFactura),
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }
}