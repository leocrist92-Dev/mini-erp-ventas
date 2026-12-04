<?php

namespace App\Models;

use PDO;

/**
 * Encapsula las consultas SQL sobre la tabla `proveedores`.
 */
class ProveedorModel
{
    public function __construct(private PDO $db) {}

    /**
     * Lista todos los proveedores con el conteo de compras completadas y monto acumulado.
     */
    public function allWithStats(): array
    {
        $sql = "SELECT pr.*,
                       COUNT(c.id) AS total_compras,
                       COALESCE(SUM(CASE WHEN c.estado = 'COMPLETADA' THEN c.total ELSE 0 END), 0.00) AS monto_comprado
                FROM proveedores pr
                LEFT JOIN compras c ON c.proveedor_id = pr.id
                GROUP BY pr.id
                ORDER BY pr.razon_social ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Obtiene proveedores activos para selectores en formularios de compras.
     */
    public function allActive(): array
    {
        $sql = "SELECT id, nit_ruc, razon_social, contacto_nombre
                FROM proveedores
                WHERE estado = 'ACTIVO'
                ORDER BY razon_social ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM proveedores WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function nitExists(string $nitRuc, ?int $excludeId = null): bool
    {
        $nit = strtoupper(trim($nitRuc));
        if ($excludeId !== null) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM proveedores WHERE nit_ruc = :nit AND id != :id");
            $stmt->execute([':nit' => $nit, ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM proveedores WHERE nit_ruc = :nit");
            $stmt->execute([':nit' => $nit]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO proveedores
                (nit_ruc, razon_social, contacto_nombre, telefono, email, direccion, estado)
                VALUES
                (:nit, :razon, :contacto, :tel, :email, :dir, 'ACTIVO')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nit'      => strtoupper(trim($data['nit_ruc'])),
            ':razon'    => trim($data['razon_social']),
            ':contacto' => !empty($data['contacto_nombre']) ? trim($data['contacto_nombre']) : null,
            ':tel'      => !empty($data['telefono']) ? trim($data['telefono']) : null,
            ':email'    => !empty($data['email']) ? strtolower(trim($data['email'])) : null,
            ':dir'      => !empty($data['direccion']) ? trim($data['direccion']) : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE proveedores
                SET nit_ruc = :nit,
                    razon_social = :razon,
                    contacto_nombre = :contacto,
                    telefono = :tel,
                    email = :email,
                    direccion = :dir,
                    estado = :estado
                WHERE id = :id";
        return $this->db->prepare($sql)->execute([
            ':nit'      => strtoupper(trim($data['nit_ruc'])),
            ':razon'    => trim($data['razon_social']),
            ':contacto' => !empty($data['contacto_nombre']) ? trim($data['contacto_nombre']) : null,
            ':tel'      => !empty($data['telefono']) ? trim($data['telefono']) : null,
            ':email'    => !empty($data['email']) ? strtolower(trim($data['email'])) : null,
            ':dir'      => !empty($data['direccion']) ? trim($data['direccion']) : null,
            ':estado'   => $data['estado'],
            ':id'       => $id,
        ]);
    }
}