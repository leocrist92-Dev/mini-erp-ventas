<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Registrar Compra a Proveedor</h4>
        <p class="text-muted small mb-0">Al guardar, el stock de cada producto se incrementará automáticamente y se generará su asiento en el Kardex.</p>
    </div>
    <a href="/compras" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Volver al Historial
    </a>
</div>

<form action="/compras/guardar" method="POST" id="formRegistrarCompra" data-iva="<?= htmlspecialchars((string) $tasaIva, ENT_QUOTES, 'UTF-8') ?>">
    <?= $csrfField ?>

    <div class="row g-4">
        <!-- COLUMNA IZQUIERDA: BÚSQUEDA Y TABLA DE PRODUCTOS COMPRADOS -->
        <div class="col-lg-8">
            <div class="card card-erp mb-4">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-search me-2 text-primary"></i>Agregar Productos a la Factura</span>
                    <span class="badge bg-primary bg-opacity-10 text-primary">Conexión Directa a Inventario</span>
                </div>
                <div class="card-body">
                    <label for="selectProductoCompra" class="form-label small fw-semibold text-secondary">
                        Busque por nombre, SKU o código de barras:
                    </label>
                    <select id="selectProductoCompra" class="form-select"></select>
                </div>
            </div>

            <div class="card card-erp">
                <div class="card-header">
                    <i class="bi bi-list-check me-2 text-primary"></i>Detalle de Mercancía Recibida
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0" id="tablaDetalleCompra">
                            <thead class="table-light">
                                <tr>
                                    <th>SKU / Producto</th>
                                    <th style="width: 130px;">Cantidad</th>
                                    <th style="width: 165px;">Costo Unitario</th>
                                    <th class="text-end" style="width: 150px;">Subtotal</th>
                                    <th class="text-center" style="width: 60px;"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyItemsCompra">
                                <tr id="filaVaciaCompra">
                                    <td colspan="5" class="text-center text-muted py-5">
                                        <i class="bi bi-box-seam fs-2 d-block mb-2 opacity-50"></i>
                                        Utilice el buscador superior para agregar productos a esta orden de compra.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: DATOS DE FACTURA PROVEEDOR Y TOTALES -->
        <div class="col-lg-4">
            <div class="card card-erp">
                <div class="card-header">
                    <i class="bi bi-file-earmark-text me-2 text-primary"></i>Datos de la Factura
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Proveedor *</label>
                        <select name="proveedor_id" id="selectProveedorCompra" class="form-select" required>
                            <option value="">Seleccione un proveedor...</option>
                            <?php foreach ($proveedores as $pr): ?>
                                <option value="<?= (int) $pr['id'] ?>">
                                    [<?= htmlspecialchars($pr['nit_ruc'], ENT_QUOTES, 'UTF-8') ?>] <?= htmlspecialchars($pr['razon_social'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">N° Factura del Proveedor *</label>
                        <input type="text"
                               name="numero_factura_proveedor"
                               class="form-control text-uppercase"
                               placeholder="Ej: FE-98452"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fecha de Compra *</label>
                        <input type="date"
                               name="fecha_compra"
                               class="form-control"
                               value="<?= date('Y-m-d') ?>"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Observaciones</label>
                        <textarea name="observaciones" class="form-control" rows="2" placeholder="Notas de recepción o remisión..."></textarea>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal:</span>
                        <span class="fw-semibold" id="compraSubtotal"><?= $simbolo ?>0.00</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">IVA (<?= (int) ($tasaIva * 100) ?>%):</span>
                        <span class="fw-semibold" id="compraImpuesto"><?= $simbolo ?>0.00</span>
                    </div>
                    <div class="pos-total-box mt-3 mb-3 d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">TOTAL COMPRA:</span>
                        <span class="fs-4 fw-bold" id="compraTotal"><?= $simbolo ?>0.00</span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Confirmar Ingreso a Bodega
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
$extraScripts = '<script src="/assets/js/compras.js"></script>';
?>