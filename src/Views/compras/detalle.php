<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
$esAdmin = ($authUser['rol'] ?? '') === 'ADMIN';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">
            Compra #<?= (int) $compra['id'] ?> — Factura <?= htmlspecialchars($compra['numero_factura_proveedor'], ENT_QUOTES, 'UTF-8') ?>
        </h4>
        <p class="text-muted small mb-0">Registrada el <?= htmlspecialchars($compra['fecha_compra'], ENT_QUOTES, 'UTF-8') ?> por <?= htmlspecialchars($compra['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="d-flex gap-2">
        <?php if ($esAdmin && $compra['estado'] === 'COMPLETADA'): ?>
            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalAnularCompra">
                <i class="bi bi-x-octagon me-1"></i> Anular Compra
            </button>
        <?php endif; ?>
        <a href="/compras" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Volver al Historial
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-7">
        <div class="card card-erp h-100">
            <div class="card-header">Datos del Proveedor</div>
            <div class="card-body">
                <h5 class="fw-bold text-primary mb-1"><?= htmlspecialchars($compra['proveedor_nombre'], ENT_QUOTES, 'UTF-8') ?></h5>
                <div class="small text-muted mb-2">NIT / RUC: <strong><?= htmlspecialchars($compra['proveedor_nit'], ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div class="small">Teléfono: <?= htmlspecialchars((string) ($compra['proveedor_telefono'] ?? 'No registrado'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="small">Correo: <?= htmlspecialchars((string) ($compra['proveedor_email'] ?? 'No registrado'), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="small">Dirección: <?= htmlspecialchars((string) ($compra['proveedor_direccion'] ?? 'No registrada'), ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card card-erp h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Estado del Documento</span>
                <?php if ($compra['estado'] === 'COMPLETADA'): ?>
                    <span class="badge bg-success">COMPLETADA</span>
                <?php else: ?>
                    <span class="badge bg-danger">ANULADA</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Subtotal:</span>
                    <span class="fw-semibold"><?= $simbolo . number_format((float) $compra['subtotal'], 2) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Impuesto (IVA):</span>
                    <span class="fw-semibold"><?= $simbolo . number_format((float) $compra['impuesto'], 2) ?></span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Total Egresado:</span>
                    <span class="fs-4 fw-bold text-primary"><?= $simbolo . number_format((float) $compra['total'], 2) ?></span>
                </div>
                <?php if (!empty($compra['observaciones'])): ?>
                    <div class="alert alert-light border small mt-3 mb-0" style="white-space: pre-line;">
                        <strong>Observaciones:</strong><br><?= htmlspecialchars($compra['observaciones'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- TABLA DE ÍTEMS COMPRADOS -->
<div class="card card-erp">
    <div class="card-header">Productos Ingresados al Inventario</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th class="text-center">Cantidad Ingresada</th>
                        <th class="text-end">Costo Unitario</th>
                        <th class="text-end">Subtotal Línea</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($detalles as $d): ?>
                        <tr>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($d['sku'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($d['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-center">
                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1">
                                    +<?= (int) $d['cantidad'] ?> <?= htmlspecialchars($d['unidad_medida'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="text-end"><?= $simbolo . number_format((float) $d['precio_unitario_compra'], 2) ?></td>
                            <td class="text-end fw-bold"><?= $simbolo . number_format((float) $d['subtotal_linea'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($esAdmin && $compra['estado'] === 'COMPLETADA'): ?>
<!-- MODAL ANULAR COMPRA -->
<div class="modal fade" id="modalAnularCompra" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="/compras/<?= (int) $compra['id'] ?>/anular" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Anular Compra #<?= (int) $compra['id'] ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary">
                    Esta acción descontará del inventario todas las unidades ingresadas en esta factura y creará asientos de anulación en el Kardex.
                    <strong>Solo procederá si el stock actual de cada producto es suficiente.</strong>
                </p>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Motivo Obligatorio de Anulación (mín. 10 caracteres) *</label>
                    <textarea name="motivo" class="form-control" rows="3" minlength="10" required
                              placeholder="Ej: Factura duplicada o devolución total de mercancía al proveedor..."></textarea>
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