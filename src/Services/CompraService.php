<?php

namespace App\Services;

use PDO;
use Exception;
use App\Models\CompraModel;
use App\Models\KardexModel;
use App\Models\UsuarioModel;

/**
 * Orquesta la conexión entre el Módulo de Compras y el Módulo de Inventario.
 * Garantiza atomicidad (ACID): inserta compra + detalles, incrementa stock,
 * actualiza costo de compra y asienta entradas en el Kardex.
 */
class CompraService
{
    private CompraModel $compraModel;
    private KardexModel $kardexModel;
    private UsuarioModel $usuarioModel;

    public function __construct(
        private PDO $db,
        private float $tasaIva = 0.19
    ) {
        $this->compraModel  = new CompraModel($db);
        $this->kardexModel  = new KardexModel($db);
        $this->usuarioModel = new UsuarioModel($db);
    }

    /**
     * Registra una factura de compra multi-ítem e incrementa existencias en inventario.
     *
     * @return int ID de la compra registrada
     * @throws Exception Si existen datos inválidos, factura duplicada o error de persistencia
     */
    public function registrarCompra(int $usuarioId, array $cabecera, array $items): int
    {
        $proveedorId   = (int) ($cabecera['proveedor_id'] ?? 0);
        $numeroFactura = strtoupper(trim((string) ($cabecera['numero_factura_proveedor'] ?? '')));
        $fechaCompra   = trim((string) ($cabecera['fecha_compra'] ?? date('Y-m-d H:i:s')));
        $observaciones = trim((string) ($cabecera['observaciones'] ?? ''));

        if ($proveedorId <= 0) {
            throw new Exception('Debe seleccionar un proveedor válido.');
        }

        if ($numeroFactura === '') {
            throw new Exception('El número de factura del proveedor es obligatorio.');
        }

        if ($this->compraModel->invoiceExistsForProvider($proveedorId, $numeroFactura)) {
            throw new Exception("La factura '{$numeroFactura}' ya se encuentra registrada para este proveedor.");
        }

        // Agrupar ítems por producto_id en caso de que el usuario agregue dos veces el mismo artículo
        $itemsAgrupados = [];
        foreach ($items as $rawItem) {
            $prodId   = (int) ($rawItem['producto_id'] ?? 0);
            $cantidad = (int) ($rawItem['cantidad'] ?? 0);
            $costo    = (float) ($rawItem['precio_compra'] ?? -1);

            if ($prodId <= 0 || $cantidad <= 0 || $costo < 0) {
                throw new Exception('Todos los productos de la compra deben tener cantidad mayor a 0 y costo válido.');
            }

            if (isset($itemsAgrupados[$prodId])) {
                $totalCant  = $itemsAgrupados[$prodId]['cantidad'] + $cantidad;
                $totalValor = ($itemsAgrupados[$prodId]['cantidad'] * $itemsAgrupados[$prodId]['precio_compra']) + ($cantidad * $costo);
                $itemsAgrupados[$prodId]['cantidad']      = $totalCant;
                $itemsAgrupados[$prodId]['precio_compra'] = round($totalValor / $totalCant, 2);
            } else {
                $itemsAgrupados[$prodId] = [
                    'producto_id'   => $prodId,
                    'cantidad'      => $cantidad,
                    'precio_compra' => round($costo, 2),
                ];
            }
        }

        if (empty($itemsAgrupados)) {
            throw new Exception('Debe agregar al menos un producto a la orden de compra.');
        }

        // Normalizar fecha si viene como YYYY-MM-DD desde input date
        if (strlen($fechaCompra) === 10) {
            $fechaCompra .= ' ' . date('H:i:s');
        }

        try {
            $this->db->beginTransaction();

            // 1. Verificar que el proveedor esté activo
            $stmtProv = $this->db->prepare("SELECT id, razon_social, estado FROM proveedores WHERE id = ? LIMIT 1");
            $stmtProv->execute([$proveedorId]);
            $proveedor = $stmtProv->fetch();
            if (!$proveedor || $proveedor['estado'] !== 'ACTIVO') {
                throw new Exception('El proveedor seleccionado no existe o está inactivo.');
            }

            // 2. Calcular totales contables en el servidor
            $subtotal = 0.00;
            foreach ($itemsAgrupados as $linea) {
                $subtotal += round($linea['cantidad'] * $linea['precio_compra'], 2);
            }
            $impuesto = round($subtotal * $this->tasaIva, 2);
            $total    = round($subtotal + $impuesto, 2);

            // 3. Insertar cabecera de compra
            $stmtCompra = $this->db->prepare("
                INSERT INTO compras
                (proveedor_id, usuario_id, numero_factura_proveedor, fecha_compra, subtotal, impuesto, total, estado, observaciones)
                VALUES
                (:prov_id, :usr_id, :num_fac, :fecha, :sub, :imp, :tot, 'COMPLETADA', :obs)
            ");
            $stmtCompra->execute([
                ':prov_id' => $proveedorId,
                ':usr_id'  => $usuarioId,
                ':num_fac' => $numeroFactura,
                ':fecha'   => $fechaCompra,
                ':sub'     => $subtotal,
                ':imp'     => $impuesto,
                ':tot'     => $total,
                ':obs'     => $observaciones !== '' ? $observaciones : null,
            ]);
            $compraId = (int) $this->db->lastInsertId();

            // 4. Bloquear productos, guardar detalle, sumar stock y registrar Kardex
            $stmtLockProd = $this->db->prepare("SELECT id, sku, nombre, stock_actual FROM productos WHERE id = ? FOR UPDATE");
            $stmtInsDet   = $this->db->prepare("
                INSERT INTO detalle_compras (compra_id, producto_id, cantidad, precio_unitario_compra, subtotal_linea)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtUpdProd  = $this->db->prepare("
                UPDATE productos
                SET stock_actual = :nuevo_stock, precio_compra = :nuevo_costo
                WHERE id = :prod_id
            ");

            foreach ($itemsAgrupados as $linea) {
                $prodId   = $linea['producto_id'];
                $cantidad = $linea['cantidad'];
                $costo    = $linea['precio_compra'];

                $stmtLockProd->execute([$prodId]);
                $producto = $stmtLockProd->fetch();
                if (!$producto) {
                    throw new Exception("El producto ID {$prodId} no existe en el catálogo.");
                }

                $stockAnterior = (int) $producto['stock_actual'];
                $stockNuevo    = $stockAnterior + $cantidad;
                $subtotalLinea = round($cantidad * $costo, 2);

                $stmtInsDet->execute([$compraId, $prodId, $cantidad, $costo, $subtotalLinea]);

                $stmtUpdProd->execute([
                    ':nuevo_stock' => $stockNuevo,
                    ':nuevo_costo' => $costo,
                    ':prod_id'     => $prodId,
                ]);

                $this->kardexModel->registrarMovimiento([
                    'producto_id'      => $prodId,
                    'usuario_id'       => $usuarioId,
                    'tipo_movimiento'  => 'ENTRADA_COMPRA',
                    'cantidad'         => $cantidad,
                    'stock_anterior'   => $stockAnterior,
                    'stock_nuevo'      => $stockNuevo,
                    'referencia_tabla' => 'compras',
                    'referencia_id'    => $compraId,
                    'motivo'           => "Compra Factura {$numeroFactura} ({$proveedor['razon_social']})",
                ]);
            }

            $this->db->commit();
            return $compraId;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Anula una compra completada revirtiendo las unidades al inventario solo si
     * ninguno de los productos queda con stock negativo.
     */
    public function anularCompra(int $compraId, int $adminUserId, string $adminEmail, string $motivo): void
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo) < 10) {
            throw new Exception('Debe especificar un motivo de anulación de al menos 10 caracteres.');
        }

        try {
            $this->db->beginTransaction();

            $stmtLockCompra = $this->db->prepare("SELECT * FROM compras WHERE id = ? FOR UPDATE");
            $stmtLockCompra->execute([$compraId]);
            $compra = $stmtLockCompra->fetch();

            if (!$compra) {
                throw new Exception('La compra seleccionada no existe.');
            }
            if ($compra['estado'] === 'ANULADA') {
                throw new Exception('Esta compra ya fue anulada previamente.');
            }

            $detalles = $this->compraModel->getDetalles($compraId);
            $stmtLockProd = $this->db->prepare("SELECT id, sku, nombre, stock_actual FROM productos WHERE id = ? FOR UPDATE");
            $stmtUpdProd  = $this->db->prepare("UPDATE productos SET stock_actual = ? WHERE id = ?");

            // Validar y descontar cada ítem ingresado en esa compra
            foreach ($detalles as $det) {
                $prodId   = (int) $det['producto_id'];
                $cantidad = (int) $det['cantidad'];

                $stmtLockProd->execute([$prodId]);
                $prod = $stmtLockProd->fetch();

                $stockAnterior = (int) $prod['stock_actual'];
                if ($stockAnterior < $cantidad) {
                    throw new Exception(
                        "No se puede anular la compra porque el producto '[{$prod['sku']}] {$prod['nombre']}' " .
                        "tiene stock actual ({$stockAnterior}) menor a las unidades compradas ({$cantidad})."
                    );
                }

                $stockNuevo = $stockAnterior - $cantidad;
                $stmtUpdProd->execute([$stockNuevo, $prodId]);

                $this->kardexModel->registrarMovimiento([
                    'producto_id'      => $prodId,
                    'usuario_id'       => $adminUserId,
                    'tipo_movimiento'  => 'ANULACION_COMPRA',
                    'cantidad'         => $cantidad,
                    'stock_anterior'   => $stockAnterior,
                    'stock_nuevo'      => $stockNuevo,
                    'referencia_tabla' => 'compras',
                    'referencia_id'    => $compraId,
                    'motivo'           => "Anulación Compra #{$compraId} ({$compra['numero_factura_proveedor']}): {$motivo}",
                ]);
            }

            // Actualizar estado de la compra y anexar motivo en observaciones
            $obsActualizada = trim(($compra['observaciones'] ?? '') . "\n[ANULADA]: " . $motivo);
            $stmtAnular = $this->db->prepare("UPDATE compras SET estado = 'ANULADA', observaciones = ? WHERE id = ?");
            $stmtAnular->execute([$obsActualizada, $compraId]);

            // Auditoría de seguridad
            $this->usuarioModel->logAudit(
                $adminUserId,
                $adminEmail,
                'ANULACION_COMPRA',
                "Compra #{$compraId} (Factura {$compra['numero_factura_proveedor']}) anulada: {$motivo}"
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