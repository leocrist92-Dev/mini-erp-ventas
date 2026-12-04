<?php

namespace App\Models;

use PDO;

/**
 * Encapsula las operaciones SQL sobre la tabla `categorias`.
 */
class CategoriaModel
{
    public function __construct(private PDO $db) {}

    /**
     * Obtiene todas las categorías junto con el conteo de productos asociados.
     */
    public function allWithProductCount(): array
    {
        $sql = "SELECT c.id, c.nombre, c.descripcion, c.estado, c.created_at,
                       COUNT(p.id) AS total_productos
                FROM categorias c
                LEFT JOIN productos p ON p.categoria_id = c.id
                GROUP BY c.id, c.nombre, c.descripcion, c.estado, c.created_at
                ORDER BY c.nombre ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Obtiene únicamente categorías activas para selectores de formularios.
     */
    public function allActive(): array
    {
        $sql = "SELECT id, nombre FROM categorias WHERE estado = 'ACTIVO' ORDER BY nombre ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM categorias WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByName(string $nombre): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM categorias WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1");
        $stmt->execute([':nombre' => trim($nombre)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function nameExists(string $nombre, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM categorias WHERE LOWER(nombre) = LOWER(:nombre) AND id != :id"
            );
            $stmt->execute([':nombre' => trim($nombre), ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM categorias WHERE LOWER(nombre) = LOWER(:nombre)"
            );
            $stmt->execute([':nombre' => trim($nombre)]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO categorias (nombre, descripcion, estado)
                VALUES (:nombre, :descripcion, :estado)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre'      => $data['nombre'],
            ':descripcion' => $data['descripcion'] ?: null,
            ':estado'      => $data['estado'] ?? 'ACTIVO',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE categorias
                SET nombre = :nombre, descripcion = :descripcion, estado = :estado
                WHERE id = :id";
        return $this->db->prepare($sql)->execute([
            ':nombre'      => $data['nombre'],
            ':descripcion' => $data['descripcion'] ?: null,
            ':estado'      => $data['estado'],
            ':id'          => $id,
        ]);
    }
}