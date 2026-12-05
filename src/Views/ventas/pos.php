<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-1">Punto de Venta (POS)</h4>
        <p class="text-muted small mb-0">Busque productos con stock disponible, arme el carrito y emita la factura PDF al instante.</p>
    </div>
    <a href="/ventas" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-receipt-cutoff me-1"></i> Ver Historial de Ventas
    </a>
</div>

<div class="row g-4" id="posContainer" data-iva="<?= htmlspecialchars((string) $tasaIva, ENT_QUOTES, 'UTF-8') ?>">
    <!-- PANEL IZQUIERDO: BUSCADOR DE PRODUCTOS Y CARRITO -->
    <div class="col-lg-8">
        <div class="card card-erp mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-upc-scan me-2 text-primary"></i>Agregar Producto al Carrito</span>
                <span class="badge bg-success bg-opacity-10 text-success border border-success">Stock en Tiempo Real</span>
            </div>
            <div class="card-body">
                <select id="selectProductoPos" class="form-select"></select>
                <div class="form-text mt-1">
                    Solo se muestran productos <strong>ACTIVOS</strong> con existencias mayores a cero en almacén.
                </div>
            </div>
        </div>

        <div class="card card-erp">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-cart3 me-2 text-primary"></i>Detalle de Venta Actual</span>
                <button type="button" class="btn btn-sm btn-outline-danger" id="btnVaciarCarrito">
                    <i class="bi bi-trash me-1"></i> Vaciar Carrito
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>SKU / Producto</th>
                                <th class="text-end" style="width: 130px;">Precio Unit.</th>
                                <th class="text-center" style="width: 140px;">Cantidad</th>
                                <th class="text-end" style="width: 145px;">Subtotal</th>
                                <th class="text-center" style="width: 55px;"></th>
                            </tr>
                        </thead>
                        <tbody id="tbodyCarritoPos">
                            <tr id="filaCarritoVacio">
                                <td colspan="5" class="text-center text-muted py-5">
                                    <i class="bi bi-cart-x fs-1 d-block mb-2 opacity-50"></i>
                                    El carrito está vacío. Busque o escanee un producto para comenzar la venta.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- PANEL DERECHO: CLIENTE, PAGO Y RESUMEN DE COBRO -->
    <div class="col-lg-4">
        <div class="card card-erp">
            <div class="card-header">
                <i class="bi bi-cash-coin me-2 text-primary"></i>Datos de Facturación
            </div>
            <div class="card-body">
                <!-- Selector de cliente + Botón Cliente Rápido -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-semibold mb-0">Cliente *</label>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                data-bs-toggle="modal" data-bs-target="#modalClienteRapido">
                            <i class="bi bi-person-plus-fill"></i> + Cliente Rápido
                        </button>
                    </div>
                    <select id="selectClientePos" class="form-select">
                        <?php foreach ($clientes as $cli): ?>
                            <option value="<?= (int) $cli['id'] ?>" <?= ($cli['tipo_documento'] === 'CF') ? 'selected' : '' ?>>
                                [<?= htmlspecialchars($cli['tipo_documento'] . ' ' . $cli['numero_documento'], ENT_QUOTES, 'UTF-8') ?>] <?= htmlspecialchars($cli['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Método de Pago *</label>
                    <select id="selectMetodoPago" class="form-select">
                        <option value="EFECTIVO">Efectivo</option>
                        <option value="TARJETA">Tarjeta Débito / Crédito</option>
                        <option value="TRANSFERENCIA">Transferencia / QR</option>
                        <option value="MIXTO">Pago Mixto</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Descuento Global ($)</label>
                    <div class="input-group">
                        <span class="input-group-text"><?= $simbolo ?></span>
                        <input type="number" id="inputDescuentoPos" class="form-control" min="0" step="100" value="0">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Observaciones (Opcional)</label>
                    <input type="text" id="inputObsPos" class="form-control" placeholder="Notas adicionales en factura...">
                </div>

                <hr>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Subtotal:</span>
                    <span class="fw-semibold" id="posSubtotal"><?= $simbolo ?>0.00</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Descuento:</span>
                    <span class="fw-semibold text-danger" id="posDescuento">-<?= $simbolo ?>0.00</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">IVA (<?= (int) ($tasaIva * 100) ?>%):</span>
                    <span class="fw-semibold" id="posImpuesto"><?= $simbolo ?>0.00</span>
                </div>

                <div class="pos-total-box mt-3 mb-3 d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">TOTAL A COBRAR:</span>
                    <span class="fs-3 fw-bold" id="posTotal"><?= $simbolo ?>0.00</span>
                </div>

                <button type="button" id="btnConfirmarVentaPos" class="btn btn-success btn-lg w-100 fw-bold shadow-sm">
                    <i class="bi bi-check-circle-fill me-1"></i> Procesar Venta y Emitir PDF
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CLIENTE RÁPIDO DESDE EL POS -->
<div class="modal fade" id="modalClienteRapido" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formClienteRapido" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill me-2 text-primary"></i>Registro Rápido de Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">Tipo Doc. *</label>
                        <select name="tipo_documento" class="form-select" required>
                            <option value="CC">CC</option>
                            <option value="NIT">NIT</option>
                            <option value="CE">CE</option>
                            <option value="PASAPORTE">PASAPORTE</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label fw-semibold">Número Documento *</label>
                        <input type="text" name="numero_documento" class="form-control text-uppercase" required minlength="3">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Nombre Completo / Razón Social *</label>
                        <input type="text" name="nombre_completo" class="form-control" required minlength="3">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Teléfono</label>
                        <input type="text" name="telefono" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Correo</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar y Seleccionar</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = '<script src="/assets/js/pos.js"></script>';
?>