<?php

namespace App\Models;

use PDO;

/**
 * Gestiona el historial contable e inmutable de variaciones de stock (`movimientos_inventario`).
 */
class KardexModel
{
    public function __construct(private PDO $db) {}

    /**
     * Obtiene todos los movimientos históricos de un producto ordenados del más reciente al más antiguo.
     */
    public function getByProducto(int $productoId): array
    {
        $sql = "SELECT m.*, u.nombre_completo AS usuario_nombre
                FROM movimientos_inventario m
                INNER JOIN usuarios u ON u.id = m.usuario_id
                WHERE m.producto_id = :prod_id
                ORDER BY m.fecha_movimiento DESC, m.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':prod_id' => $productoId]);
        return $stmt->fetchAll();
    }

    /**
     * Inserta un asiento de Kardex dentro de la conexión/transacción activa.
     */
    public function registrarMovimiento(array $data): int
    {
        $sql = "INSERT INTO movimientos_inventario
                (producto_id, usuario_id, tipo_movimiento, cantidad, stock_anterior,
                 stock_nuevo, referencia_tabla, referencia_id, motivo)
                VALUES
                (:prod_id, :usr_id, :tipo, :cant, :s_ant,
                 :s_nuevo, :ref_tabla, :ref_id, :motivo)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':prod_id'   => (int) $data['producto_id'],
            ':usr_id'    => (int) $data['usuario_id'],
            ':tipo'      => $data['tipo_movimiento'],
            ':cant'      => (int) $data['cantidad'],
            ':s_ant'     => (int) $data['stock_anterior'],
            ':s_nuevo'   => (int) $data['stock_nuevo'],
            ':ref_tabla' => $data['referencia_tabla'] ?? null,
            ':ref_id'    => isset($data['referencia_id']) ? (int) $data['referencia_id'] : null,
            ':motivo'    => $data['motivo'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }
}