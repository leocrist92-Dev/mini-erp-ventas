<?php

namespace App\Models;

use PDO;

/**
 * Encapsula las consultas SQL de la entidad central `productos`.
 */
class ProductoModel
{
    public function __construct(private PDO $db) {}

    /**
     * Lista todos los productos con el nombre de su categoría.
     * Permite filtrar únicamente aquellos en alerta de stock crítico.
     */
    public function allWithCategory(bool $soloCriticos = false): array
    {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre
                FROM productos p
                INNER JOIN categorias c ON c.id = p.categoria_id";

        if ($soloCriticos) {
            $sql .= " WHERE p.estado = 'ACTIVO' AND p.stock_actual <= p.stock_minimo";
        }

        $sql .= " ORDER BY p.id DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre
                FROM productos p
                INNER JOIN categorias c ON c.id = p.categoria_id
                WHERE p.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBySku(string $sku): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM productos WHERE sku = :sku LIMIT 1");
        $stmt->execute([':sku' => strtoupper(trim($sku))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function skuExists(string $sku, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM productos WHERE sku = :sku AND id != :id");
            $stmt->execute([':sku' => strtoupper(trim($sku)), ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM productos WHERE sku = :sku");
            $stmt->execute([':sku' => strtoupper(trim($sku))]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public function barcodeExists(?string $barcode, ?int $excludeId = null): bool
    {
        if ($barcode === null || trim($barcode) === '') {
            return false;
        }
        if ($excludeId !== null) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM productos WHERE codigo_barras = :cb AND id != :id");
            $stmt->execute([':cb' => trim($barcode), ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM productos WHERE codigo_barras = :cb");
            $stmt->execute([':cb' => trim($barcode)]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Búsqueda rápida para el componente Select2 en Punto de Venta (POS) y Compras.
     */
    public function searchForSelect2(string $term, bool $onlyWithStock = false): array
    {
        $like = '%' . trim($term) . '%';
        $sql = "SELECT p.id, p.sku, p.codigo_barras, p.nombre, p.unidad_medida,
                       p.precio_compra, p.precio_venta, p.stock_actual,
                       c.nombre AS categoria_nombre
                FROM productos p
                INNER JOIN categorias c ON c.id = p.categoria_id
                WHERE p.estado = 'ACTIVO'
                  AND (p.nombre LIKE :t1 OR p.sku LIKE :t2 OR p.codigo_barras LIKE :t3)";

        if ($onlyWithStock) {
            $sql .= " AND p.stock_actual > 0";
        }

        $sql .= " ORDER BY p.nombre ASC LIMIT 25";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':t1' => $like,
            ':t2' => $like,
            ':t3' => $like,
        ]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO productos
                (categoria_id, sku, codigo_barras, nombre, descripcion, unidad_medida,
                 precio_compra, precio_venta, stock_actual, stock_minimo, estado)
                VALUES
                (:cat_id, :sku, :barcode, :nombre, :desc, :unidad,
                 :p_compra, :p_venta, :stock_act, :stock_min, :estado)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':cat_id'    => (int) $data['categoria_id'],
            ':sku'       => strtoupper(trim($data['sku'])),
            ':barcode'   => !empty($data['codigo_barras']) ? trim($data['codigo_barras']) : null,
            ':nombre'    => trim($data['nombre']),
            ':desc'      => !empty($data['descripcion']) ? trim($data['descripcion']) : null,
            ':unidad'    => strtoupper(trim($data['unidad_medida'] ?? 'UND')),
            ':p_compra'  => (float) $data['precio_compra'],
            ':p_venta'   => (float) $data['precio_venta'],
            ':stock_act' => (int) ($data['stock_actual'] ?? 0),
            ':stock_min' => (int) ($data['stock_minimo'] ?? 5),
            ':estado'    => $data['estado'] ?? 'ACTIVO',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE productos
                SET categoria_id = :cat_id,
                    sku = :sku,
                    codigo_barras = :barcode,
                    nombre = :nombre,
                    descripcion = :desc,
                    unidad_medida = :unidad,
                    precio_compra = :p_compra,
                    precio_venta = :p_venta,
                    stock_minimo = :stock_min,
                    estado = :estado
                WHERE id = :id";
        return $this->db->prepare($sql)->execute([
            ':cat_id'    => (int) $data['categoria_id'],
            ':sku'       => strtoupper(trim($data['sku'])),
            ':barcode'   => !empty($data['codigo_barras']) ? trim($data['codigo_barras']) : null,
            ':nombre'    => trim($data['nombre']),
            ':desc'      => !empty($data['descripcion']) ? trim($data['descripcion']) : null,
            ':unidad'    => strtoupper(trim($data['unidad_medida'] ?? 'UND')),
            ':p_compra'  => (float) $data['precio_compra'],
            ':p_venta'   => (float) $data['precio_venta'],
            ':stock_min' => (int) ($data['stock_minimo'] ?? 5),
            ':estado'    => $data['estado'] ?? 'ACTIVO',
            ':id'        => $id,
        ]);
    }
}