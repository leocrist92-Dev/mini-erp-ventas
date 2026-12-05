<?php

namespace App\Services;

use PDO;
use Exception;
use App\Models\VentaModel;
use App\Models\KardexModel;
use App\Models\UsuarioModel;

/**
 * Orquesta la conexión crítica entre Punto de Venta (POS), Inventario, Kardex y Dashboard.
 * Usa bloqueo pesimista FOR UPDATE dentro de una transacción ACID para impedir
 * sobreventas concurrentes y congelar el costo histórico de cada artículo vendido.
 */
class VentaService
{
    private VentaModel $ventaModel;
    private KardexModel $kardexModel;
    private UsuarioModel $usuarioModel;

    public function __construct(
        private PDO $db,
        private float $tasaIva = 0.19
    ) {
        $this->ventaModel   = new VentaModel($db);
        $this->kardexModel  = new KardexModel($db);
        $this->usuarioModel = new UsuarioModel($db);
    }

    /**
     * Registra una venta desde el POS de forma atómica.
     *
     * @return array{venta_id: int, comprobante: string, total: float}
     * @throws Exception Si el carrito está vacío, un producto está inactivo o no hay stock suficiente.
     */
    public function registrarVenta(int $usuarioId, array $cabecera, array $items): array
    {
        $clienteId     = (int) ($cabecera['cliente_id'] ?? 0);
        $metodoPago    = strtoupper(trim((string) ($cabecera['metodo_pago'] ?? 'EFECTIVO')));
        $descuentoReq  = max(0.00, (float) ($cabecera['descuento'] ?? 0));
        $observaciones = trim((string) ($cabecera['observaciones'] ?? ''));

        if ($clienteId <= 0) {
            throw new Exception('Debe seleccionar un cliente para emitir la factura.');
        }

        if (!in_array($metodoPago, ['EFECTIVO', 'TARJETA', 'TRANSFERENCIA', 'MIXTO'], true)) {
            $metodoPago = 'EFECTIVO';
        }

        // Agrupar cantidades si el mismo producto fue enviado en varias líneas
        $cantidadesPorProducto = [];
        foreach ($items as $raw) {
            $prodId = (int) ($raw['producto_id'] ?? 0);
            $cant   = (int) ($raw['cantidad'] ?? 0);
            if ($prodId <= 0 || $cant <= 0) {
                throw new Exception('Todos los ítems del carrito deben tener una cantidad válida mayor a cero.');
            }
            $cantidadesPorProducto[$prodId] = ($cantidadesPorProducto[$prodId] ?? 0) + $cant;
        }

        if (empty($cantidadesPorProducto)) {
            throw new Exception('El carrito de venta está vacío.');
        }

        try {
            $this->db->beginTransaction();

            // 1. Validar que el cliente exista y esté activo
            $stmtCli = $this->db->prepare("SELECT id, estado FROM clientes WHERE id = ? LIMIT 1");
            $stmtCli->execute([$clienteId]);
            $cliente = $stmtCli->fetch();
            if (!$cliente || $cliente['estado'] !== 'ACTIVO') {
                throw new Exception('El cliente seleccionado no existe o está inactivo.');
            }

            // 2. Bloquear filas de productos (FOR UPDATE), verificar stock y leer precios reales de BD
            $stmtLockProd = $this->db->prepare("
                SELECT id, sku, nombre, precio_compra, precio_venta, stock_actual, estado
                FROM productos
                WHERE id = ?
                FOR UPDATE
            ");

            $subtotal        = 0.00;
            $lineasValidadas = [];

            foreach ($cantidadesPorProducto as $prodId => $cantidad) {
                $stmtLockProd->execute([$prodId]);
                $prod = $stmtLockProd->fetch();

                if (!$prod || $prod['estado'] !== 'ACTIVO') {
                    throw new Exception("El producto ID {$prodId} no está disponible para la venta.");
                }

                $stockActual = (int) $prod['stock_actual'];
                if ($stockActual < $cantidad) {
                    throw new Exception(
                        "Stock insuficiente para '[{$prod['sku']}] {$prod['nombre']}'. " .
                        "Disponible en bodega: {$stockActual}, solicitado: {$cantidad}."
                    );
                }

                $precioVenta   = (float) $prod['precio_venta'];
                $costoMomento  = (float) $prod['precio_compra'];
                $subtotalLinea = round($cantidad * $precioVenta, 2);
                $subtotal     += $subtotalLinea;

                $lineasValidadas[] = [
                    'producto_id'   => $prodId,
                    'cantidad'      => $cantidad,
                    'precio_venta'  => $precioVenta,
                    'costo_momento' => $costoMomento,
                    'subtotal'      => $subtotalLinea,
                    'stock_actual'  => $stockActual,
                ];
            }

            // 3. Calcular descuento, base gravable, IVA y total neto
            $descuento = round(min($descuentoReq, $subtotal), 2);
            $baseIva   = round($subtotal - $descuento, 2);
            $impuesto  = round($baseIva * $this->tasaIva, 2);
            $total     = round($baseIva + $impuesto, 2);

            // 4. Generar consecutivo único de factura (ej. FAC-2026-00001)
            $anio        = date('Y');
            $ultimoId    = (int) $this->db->query("SELECT COALESCE(MAX(id), 0) FROM ventas")->fetchColumn();
            $comprobante = sprintf('FAC-%s-%05d', $anio, $ultimoId + 1);

            // 5. Insertar cabecera de venta
            $stmtVenta = $this->db->prepare("
                INSERT INTO ventas
                (cliente_id, usuario_id, numero_comprobante, fecha_venta, metodo_pago, subtotal, descuento, impuesto, total, estado, observaciones)
                VALUES
                (:cli, :usr, :comp, NOW(), :metodo, :sub, :desc, :imp, :tot, 'PAGADA', :obs)
            ");
            $stmtVenta->execute([
                ':cli'    => $clienteId,
                ':usr'    => $usuarioId,
                ':comp'   => $comprobante,
                ':metodo' => $metodoPago,
                ':sub'    => $subtotal,
                ':desc'   => $descuento,
                ':imp'    => $impuesto,
                ':tot'    => $total,
                ':obs'    => $observaciones !== '' ? $observaciones : null,
            ]);
            $ventaId = (int) $this->db->lastInsertId();

            // 6. Guardar líneas de detalle, descontar stock y registrar salida en Kardex
            $stmtDet = $this->db->prepare("
                INSERT INTO detalle_ventas
                (venta_id, producto_id, cantidad, precio_unitario_venta, costo_unitario_momento, subtotal_linea)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmtDescStock = $this->db->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?");

            foreach ($lineasValidadas as $linea) {
                $stockNuevo = $linea['stock_actual'] - $linea['cantidad'];

                $stmtDet->execute([
                    $ventaId,
                    $linea['producto_id'],
                    $linea['cantidad'],
                    $linea['precio_venta'],
                    $linea['costo_momento'],
                    $linea['subtotal'],
                ]);

                $stmtDescStock->execute([$stockNuevo, $linea['producto_id']]);

                $this->kardexModel->registrarMovimiento([
                    'producto_id'      => $linea['producto_id'],
                    'usuario_id'       => $usuarioId,
                    'tipo_movimiento'  => 'SALIDA_VENTA',
                    'cantidad'         => $linea['cantidad'],
                    'stock_anterior'   => $linea['stock_actual'],
                    'stock_nuevo'      => $stockNuevo,
                    'referencia_tabla' => 'ventas',
                    'referencia_id'    => $ventaId,
                    'motivo'           => "Venta POS Comprobante {$comprobante}",
                ]);
            }

            $this->db->commit();

            return [
                'venta_id'    => $ventaId,
                'comprobante' => $comprobante,
                'total'       => $total,
            ];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Anula una venta pagada (exclusivo ADMIN), devuelve las unidades al inventario
     * y asienta la reversión en el Kardex y en la bitácora de auditoría.
     */
    public function anularVenta(int $ventaId, int $adminUserId, string $adminEmail, string $motivo): void
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            throw new Exception('Debe indicar un motivo de anulación de al menos 10 caracteres.');
        }

        try {
            $this->db->beginTransaction();

            $stmtLockVenta = $this->db->prepare("SELECT * FROM ventas WHERE id = ? FOR UPDATE");
            $stmtLockVenta->execute([$ventaId]);
            $venta = $stmtLockVenta->fetch();

            if (!$venta) {
                throw new Exception('La factura de venta seleccionada no existe.');
            }
            if ($venta['estado'] === 'ANULADA') {
                throw new Exception('Esta venta ya se encuentra anulada.');
            }

            $detalles     = $this->ventaModel->getDetalles($ventaId);
            $stmtLockProd = $this->db->prepare("SELECT id, stock_actual FROM productos WHERE id = ? FOR UPDATE");
            $stmtUpdProd  = $this->db->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?");

            foreach ($detalles as $det) {
                $prodId   = (int) $det['producto_id'];
                $cantidad = (int) $det['cantidad'];

                $stmtLockProd->execute([$prodId]);
                $prod = $stmtLockProd->fetch();

                $stockAnterior = (int) $prod['stock_actual'];
                $stockNuevo    = $stockAnterior + $cantidad;

                $stmtUpdProd->execute([$stockNuevo, $prodId]);

                $this->kardexModel->registrarMovimiento([
                    'producto_id'      => $prodId,
                    'usuario_id'       => $adminUserId,
                    'tipo_movimiento'  => 'ANULACION_VENTA',
                    'cantidad'         => $cantidad,
                    'stock_anterior'   => $stockAnterior,
                    'stock_nuevo'      => $stockNuevo,
                    'referencia_tabla' => 'ventas',
                    'referencia_id'    => $ventaId,
                    'motivo'           => "Anulación Factura {$venta['numero_comprobante']}: {$motivo}",
                ]);
            }

            $obsActualizada = trim(($venta['observaciones'] ?? '') . "\n[ANULADA]: " . $motivo);
            $stmtAnular = $this->db->prepare("UPDATE ventas SET estado = 'ANULADA', observaciones = ? WHERE id = ?");
            $stmtAnular->execute([$obsActualizada, $ventaId]);

            $this->usuarioModel->logAudit(
                $adminUserId,
                $adminEmail,
                'ANULACION_VENTA',
                "Factura {$venta['numero_comprobante']} anulada: {$motivo}"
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