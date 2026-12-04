<?php

namespace App\Services;

use PDO;
use Exception;
use App\Models\ProductoModel;
use App\Models\KardexModel;
use App\Models\UsuarioModel;

/**
 * Orquesta las operaciones atómicas sobre el inventario: creación con saldo inicial
 * auditado y ajustes manuales de existencias con bloqueo pesimista FOR UPDATE.
 */
class InventarioService
{
    private ProductoModel $productoModel;
    private KardexModel $kardexModel;
    private UsuarioModel $usuarioModel;

    public function __construct(private PDO $db)
    {
        $this->productoModel = new ProductoModel($db);
        $this->kardexModel   = new KardexModel($db);
        $this->usuarioModel  = new UsuarioModel($db);
    }

    /**
     * Crea un producto nuevo y, si posee stock inicial > 0, asienta su apertura en el Kardex.
     */
    public function crearProducto(int $usuarioId, array $data): int
    {
        $stockInicial = max(0, (int) ($data['stock_actual'] ?? 0));
        $data['stock_actual'] = $stockInicial;

        try {
            $this->db->beginTransaction();

            $productoId = $this->productoModel->create($data);

            if ($stockInicial > 0) {
                $this->kardexModel->registrarMovimiento([
                    'producto_id'      => $productoId,
                    'usuario_id'       => $usuarioId,
                    'tipo_movimiento'  => 'AJUSTE_POSITIVO',
                    'cantidad'         => $stockInicial,
                    'stock_anterior'   => 0,
                    'stock_nuevo'      => $stockInicial,
                    'referencia_tabla' => 'apertura_producto',
                    'referencia_id'    => $productoId,
                    'motivo'           => 'Saldo inicial al crear el producto en catálogo',
                ]);
            }

            $this->db->commit();
            return $productoId;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ejecuta un ajuste manual de inventario (merma, daño, conteo físico) protegiendo
     * la integridad del stock y escribiendo en Kardex y Auditoría.
     */
    public function registrarAjusteManual(
        int $productoId,
        int $usuarioId,
        string $usuarioEmail,
        string $tipoMovimiento,
        int $cantidad,
        string $motivo
    ): void {
        if (!in_array($tipoMovimiento, ['AJUSTE_POSITIVO', 'AJUSTE_NEGATIVO'], true)) {
            throw new Exception('Tipo de ajuste de inventario no válido.');
        }

        if ($cantidad <= 0) {
            throw new Exception('La cantidad a ajustar debe ser mayor a cero.');
        }

        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            throw new Exception('Debe ingresar una justificación detallada (mínimo 10 caracteres).');
        }

        try {
            $this->db->beginTransaction();

            // Bloqueo pesimista sobre el producto para evitar condiciones de carrera
            $stmtLock = $this->db->prepare("SELECT id, sku, nombre, stock_actual FROM productos WHERE id = ? FOR UPDATE");
            $stmtLock->execute([$productoId]);
            $prod = $stmtLock->fetch();

            if (!$prod) {
                throw new Exception('El producto seleccionado no existe.');
            }

            $stockAnterior = (int) $prod['stock_actual'];

            if ($tipoMovimiento === 'AJUSTE_NEGATIVO') {
                if ($stockAnterior < $cantidad) {
                    throw new Exception(
                        "No es posible descontar {$cantidad} unidades de '{$prod['nombre']}'. Stock disponible: {$stockAnterior}."
                    );
                }
                $stockNuevo = $stockAnterior - $cantidad;
            } else {
                $stockNuevo = $stockAnterior + $cantidad;
            }

            // 1. Actualizar stock en productos
            $stmtUpd = $this->db->prepare("UPDATE productos SET stock_actual = :nuevo WHERE id = :id");
            $stmtUpd->execute([':nuevo' => $stockNuevo, ':id' => $productoId]);

            // 2. Registrar asiento en Kardex
            $this->kardexModel->registrarMovimiento([
                'producto_id'      => $productoId,
                'usuario_id'       => $usuarioId,
                'tipo_movimiento'  => $tipoMovimiento,
                'cantidad'         => $cantidad,
                'stock_anterior'   => $stockAnterior,
                'stock_nuevo'      => $stockNuevo,
                'referencia_tabla' => 'ajuste_manual',
                'referencia_id'    => $productoId,
                'motivo'           => $motivo,
            ]);

            // 3. Registrar evento en auditoría de seguridad
            $this->usuarioModel->logAudit(
                $usuarioId,
                $usuarioEmail,
                'AJUSTE_STOCK',
                "{$tipoMovimiento} ({$cantidad} und) en SKU {$prod['sku']}: {$motivo}"
            );

            $this->db->commit();
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}