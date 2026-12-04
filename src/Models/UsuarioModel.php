<?php

namespace App\Models;

use PDO;

/**
 * Encapsula el acceso a datos de las tablas `usuarios`, `roles` y `auditoria_accesos`.
 */
class UsuarioModel
{
    public function __construct(private PDO $db) {}

    /**
     * Busca un usuario por correo electrónico incluyendo el nombre y permisos de su rol.
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "SELECT u.*, r.nombre AS rol_nombre, r.permisos_json
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE u.email = :email
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $sql = "SELECT u.*, r.nombre AS rol_nombre
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                WHERE u.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Lista todos los usuarios registrados con su rol asignado.
     */
    public function allWithRoles(): array
    {
        $sql = "SELECT u.id, u.rol_id, u.nombre_completo, u.email, u.intentos_fallidos,
                       u.estado, u.ultimo_acceso, u.created_at, r.nombre AS rol_nombre
                FROM usuarios u
                INNER JOIN roles r ON r.id = u.rol_id
                ORDER BY u.id ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getAllRoles(): array
    {
        return $this->db->query("SELECT id, nombre, descripcion FROM roles ORDER BY id ASC")->fetchAll();
    }

    public function emailExists(string $email, ?int $excludeUserId = null): bool
    {
        if ($excludeUserId !== null) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuarios WHERE email = :email AND id != :id");
            $stmt->execute([':email' => $email, ':id' => $excludeUserId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM usuarios WHERE email = :email");
            $stmt->execute([':email' => $email]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $sql = "INSERT INTO usuarios (rol_id, nombre_completo, email, password_hash, estado)
                VALUES (:rol_id, :nombre, :email, :hash, 'ACTIVO')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':rol_id' => (int) $data['rol_id'],
            ':nombre' => $data['nombre_completo'],
            ':email'  => $data['email'],
            ':hash'   => $data['password_hash'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        if (!empty($data['password_hash'])) {
            $sql = "UPDATE usuarios
                    SET rol_id = :rol_id, nombre_completo = :nombre, email = :email, password_hash = :hash
                    WHERE id = :id";
            $params = [
                ':rol_id' => (int) $data['rol_id'],
                ':nombre' => $data['nombre_completo'],
                ':email'  => $data['email'],
                ':hash'   => $data['password_hash'],
                ':id'     => $id,
            ];
        } else {
            $sql = "UPDATE usuarios
                    SET rol_id = :rol_id, nombre_completo = :nombre, email = :email
                    WHERE id = :id";
            $params = [
                ':rol_id' => (int) $data['rol_id'],
                ':nombre' => $data['nombre_completo'],
                ':email'  => $data['email'],
                ':id'     => $id,
            ];
        }
        return $this->db->prepare($sql)->execute($params);
    }

    public function updateEstado(int $id, string $nuevoEstado): bool
    {
        $sql = "UPDATE usuarios
                SET estado = :estado, intentos_fallidos = 0
                WHERE id = :id";
        return $this->db->prepare($sql)->execute([
            ':estado' => $nuevoEstado,
            ':id'     => $id,
        ]);
    }

    /**
     * Registra un intento fallido y bloquea automáticamente al llegar a 5 fallos.
     */
    public function registerFailedLogin(int $userId, int $currentFailures): bool
    {
        $newCount  = $currentFailures + 1;
        $newStatus = $newCount >= 5 ? 'BLOQUEADO' : 'ACTIVO';

        $sql = "UPDATE usuarios
                SET intentos_fallidos = :intentos, estado = :estado
                WHERE id = :id";
        $this->db->prepare($sql)->execute([
            ':intentos' => $newCount,
            ':estado'   => $newStatus,
            ':id'       => $userId,
        ]);

        return $newStatus === 'BLOQUEADO';
    }

    public function registerSuccessfulLogin(int $userId): void
    {
        $sql = "UPDATE usuarios
                SET intentos_fallidos = 0, ultimo_acceso = NOW()
                WHERE id = :id";
        $this->db->prepare($sql)->execute([':id' => $userId]);
    }

    /**
     * Escribe un evento en la bitácora de auditoría de seguridad.
     */
    public function logAudit(?int $userId, string $emailIntentado, string $accion, ?string $detalle = null): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $sql = "INSERT INTO auditoria_accesos (usuario_id, email_intentado, accion, ip_address, detalle)
                VALUES (:uid, :email, :accion, :ip, :detalle)";
        $this->db->prepare($sql)->execute([
            ':uid'     => $userId,
            ':email'   => $emailIntentado,
            ':accion'  => $accion,
            ':ip'      => $ip,
            ':detalle' => $detalle,
        ]);
    }
}