<?php

namespace App\Models;

use PDO;

/**
 * Encapsula las consultas SQL sobre la tabla `clientes`.
 */
class ClienteModel
{
    public function __construct(private PDO $db) {}

    /**
     * Lista todos los clientes junto con el total de compras realizadas y monto acumulado.
     */
    public function allWithStats(): array
    {
        $sql = "SELECT c.*,
                       COUNT(v.id) AS total_ventas,
                       COALESCE(SUM(CASE WHEN v.estado = 'PAGADA' THEN v.total ELSE 0 END), 0.00) AS monto_comprado
                FROM clientes c
                LEFT JOIN ventas v ON v.cliente_id = c.id
                GROUP BY c.id
                ORDER BY c.id ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Obtiene los clientes activos para el selector del Punto de Venta (POS) y filtros.
     */
    public function allActive(): array
    {
        $sql = "SELECT id, tipo_documento, numero_documento, nombre_completo, telefono, email
                FROM clientes
                WHERE estado = 'ACTIVO'
                ORDER BY id ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM clientes WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function documentExists(string $numeroDocumento, ?int $excludeId = null): bool
    {
        $doc = strtoupper(trim($numeroDocumento));
        if ($excludeId !== null) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM clientes WHERE numero_documento = :doc AND id != :id");
            $stmt->execute([':doc' => $doc, ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM clientes WHERE numero_documento = :doc");
            $stmt->execute([':doc' => $doc]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO clientes
                (tipo_documento, numero_documento, nombre_completo, telefono, email, direccion, estado)
                VALUES
                (:tipo, :num_doc, :nombre, :tel, :email, :dir, 'ACTIVO')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tipo'    => $data['tipo_documento'] ?? 'CC',
            ':num_doc' => strtoupper(trim($data['numero_documento'])),
            ':nombre'  => trim($data['nombre_completo']),
            ':tel'     => !empty($data['telefono']) ? trim($data['telefono']) : null,
            ':email'   => !empty($data['email']) ? strtolower(trim($data['email'])) : null,
            ':dir'     => !empty($data['direccion']) ? trim($data['direccion']) : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE clientes
                SET tipo_documento = :tipo,
                    numero_documento = :num_doc,
                    nombre_completo = :nombre,
                    telefono = :tel,
                    email = :email,
                    direccion = :dir,
                    estado = :estado
                WHERE id = :id";
        return $this->db->prepare($sql)->execute([
            ':tipo'    => $data['tipo_documento'],
            ':num_doc' => strtoupper(trim($data['numero_documento'])),
            ':nombre'  => trim($data['nombre_completo']),
            ':tel'     => !empty($data['telefono']) ? trim($data['telefono']) : null,
            ':email'   => !empty($data['email']) ? strtolower(trim($data['email'])) : null,
            ':dir'     => !empty($data['direccion']) ? trim($data['direccion']) : null,
            ':estado'  => $data['estado'],
            ':id'      => $id,
        ]);
    }
}