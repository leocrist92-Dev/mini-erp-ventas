<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
$esAdmin = ($authUser['rol'] ?? '') === 'ADMIN';
$utilidadTotalFactura = 0.00;
foreach ($detalles as $d) {
    $utilidadTotalFactura += (float) $d['utilidad_linea'];
}
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Comprobante <?= htmlspecialchars($venta['numero_comprobante'], ENT_QUOTES, 'UTF-8') ?></h4>
        <p class="text-muted small mb-0">
            Emitido el <?= htmlspecialchars($venta['fecha_venta'], ENT_QUOTES, 'UTF-8') ?> por <strong><?= htmlspecialchars($venta['vendedor_nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
        </p>
    </div>

    <div class="d-flex gap-2">
        <a href="/ventas/<?= (int) $venta['id'] ?>/pdf" target="_blank" class="btn btn-danger">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Imprimir / PDF
        </a>

        <?php if ($esAdmin && $venta['estado'] === 'PAGADA'): ?>
            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalAnularVenta">
                <i class="bi bi-x-octagon me-1"></i> Anular Factura
            </button>
        <?php endif; ?>

        <a href="/ventas" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Volver
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-7">
        <div class="card card-erp h-100">
            <div class="card-header">Datos del Cliente</div>
            <div class="card-body">
                <h5 class="fw-bold text-primary mb-1"><?= htmlspecialchars($venta['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?></h5>
                <div class="small text-muted mb-2">
                    Documento: <strong><?= htmlspecialchars($venta['cliente_tipo_doc'] . ' ' . $venta['cliente_documento'], ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="small">Teléfono: <?= htmlspecialchars((string) ($venta['cliente_telefono'] ?? 'No registrado'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="small">Correo: <?= htmlspecialchars((string) ($venta['cliente_email'] ?? 'No registrado'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="small">Dirección: <?= htmlspecialchars((string) ($venta['cliente_direccion'] ?? 'No registrada'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="mt-2">
                    <span class="badge bg-light text-dark border">Método de Pago: <?= htmlspecialchars($venta['metodo_pago'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card card-erp h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Resumen Financiero</span>
                <?php if ($venta['estado'] === 'PAGADA'): ?>
                    <span class="badge bg-success">PAGADA</span>
                <?php else: ?>
                    <span class="badge bg-danger">ANULADA</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Subtotal:</span>
                    <span class="fw-semibold"><?= $simbolo . number_format((float) $venta['subtotal'], 2) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted">Descuento:</span>
                    <span class="fw-semibold text-danger">-<?= $simbolo . number_format((float) $venta['descuento'], 2) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Impuesto (IVA):</span>
                    <span class="fw-semibold"><?= $simbolo . number_format((float) $venta['impuesto'], 2) ?></span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Total Cobrado:</span>
                    <span class="fs-4 fw-bold text-primary"><?= $simbolo . number_format((float) $venta['total'], 2) ?></span>
                </div>

                <?php if ($esAdmin && $venta['estado'] === 'PAGADA'): ?>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between small">
                        <span class="text-muted">Utilidad Bruta Real (Admin):</span>
                        <span class="fw-bold text-success"><?= $simbolo . number_format($utilidadTotalFactura, 2) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($venta['observaciones'])): ?>
                    <div class="alert alert-light border small mt-3 mb-0" style="white-space: pre-line;">
                        <strong>Observaciones:</strong><br><?= htmlspecialchars($venta['observaciones'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- TABLA DE ARTÍCULOS VENDIDOS -->
<div class="card card-erp">
    <div class="card-header">Detalle de Productos Facturados</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-end">Precio Unit.</th>
                        <?php if ($esAdmin): ?>
                            <th class="text-end">Costo Hist.</th>
                        <?php endif; ?>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detalles as $d): ?>
                        <tr>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($d['sku'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($d['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-center"><?= (int) $d['cantidad'] ?> <?= htmlspecialchars($d['unidad_medida'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end"><?= $simbolo . number_format((float) $d['precio_unitario_venta'], 2) ?></td>
                            <?php if ($esAdmin): ?>
                                <td class="text-end text-muted small"><?= $simbolo . number_format((float) $d['costo_unitario_momento'], 2) ?></td>
                            <?php endif; ?>
                            <td class="text-end fw-bold"><?= $simbolo . number_format((float) $d['subtotal_linea'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($esAdmin && $venta['estado'] === 'PAGADA'): ?>
<!-- MODAL ANULAR FACTURA -->
<div class="modal fade" id="modalAnularVenta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="/ventas/<?= (int) $venta['id'] ?>/anular" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Anular Factura <?= htmlspecialchars($venta['numero_comprobante'], ENT_QUOTES, 'UTF-8') ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary">
                    Al anular esta factura, todas las unidades vendidas <strong>regresarán automáticamente al stock del inventario</strong>, se creará un asiento de reversión en el Kardex y se descontará del Dashboard Financiero.
                </p>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Motivo Obligatorio de Anulación (mín. 10 caracteres) *</label>
                    <textarea name="motivo" class="form-control" rows="3" minlength="10" required
                              placeholder="Ej: Devolución del cliente o error en selección de artículo..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger fw-semibold">Confirmar Anulación</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>