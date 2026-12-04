<?php
$esEdicion = !empty($producto);
$actionUrl = $esEdicion ? "/productos/{$producto['id']}/actualizar" : '/productos/guardar';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><?= $esEdicion ? 'Editar Producto' : 'Registrar Nuevo Producto' ?></h4>
        <p class="text-muted small mb-0">Complete las especificaciones comerciales, precios y umbral mínimo de reposición.</p>
    </div>
    <a href="/productos" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Volver al Inventario
    </a>
</div>

<div class="card card-erp">
    <div class="card-body p-4">
        <form action="<?= $actionUrl ?>" method="POST" id="formProducto">
            <?= $csrfField ?>

            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Código SKU *</label>
                    <input type="text"
                           name="sku"
                           class="form-control text-uppercase"
                           value="<?= htmlspecialchars((string) ($producto['sku'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="Ej: PER-010"
                           maxlength="40"
                           required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Código de Barras (EAN / UPC)</label>
                    <input type="text"
                           name="codigo_barras"
                           class="form-control"
                           value="<?= htmlspecialchars((string) ($producto['codigo_barras'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="Opcional para escáner POS"
                           maxlength="64">
                </div>

                <div class="col-md-5">
                    <label class="form-label fw-semibold">Categoría *</label>
                    <select name="categoria_id" class="form-select" required>
                        <option value="">Seleccione una categoría...</option>
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"
                                <?= ((int) ($producto['categoria_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-9">
                    <label class="form-label fw-semibold">Nombre Comercial del Producto *</label>
                    <input type="text"
                           name="nombre"
                           class="form-control"
                           value="<?= htmlspecialchars((string) ($producto['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                           minlength="3"
                           maxlength="150"
                           required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Unidad de Medida *</label>
                    <select name="unidad_medida" class="form-select">
                        <?php foreach (['UND', 'CAJA', 'KG', 'LT', 'PAQ', 'METRO'] as $u): ?>
                            <option value="<?= $u ?>" <?= (($producto['unidad_medida'] ?? 'UND') === $u) ? 'selected' : '' ?>>
                                <?= $u ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Precio de Compra *</label>
                    <input type="number"
                           step="0.01"
                           min="0"
                           id="inputPrecioCompra"
                           name="precio_compra"
                           class="form-control"
                           value="<?= htmlspecialchars((string) ($producto['precio_compra'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Precio de Venta al Público *</label>
                    <input type="number"
                           step="0.01"
                           min="0.01"
                           id="inputPrecioVenta"
                           name="precio_venta"
                           class="form-control"
                           value="<?= htmlspecialchars((string) ($producto['precio_venta'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Margen Estimado</label>
                    <div class="form-control bg-light fw-bold" id="boxMargenGanancia">$0.00 (0%)</div>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Stock Mínimo (Alerta) *</label>
                    <input type="number"
                           min="0"
                           name="stock_minimo"
                           class="form-control"
                           value="<?= (int) ($producto['stock_minimo'] ?? 5) ?>"
                           required>
                </div>

                <?php if (!$esEdicion): ?>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Stock Inicial de Apertura</label>
                        <input type="number"
                               min="0"
                               name="stock_actual"
                               class="form-control"
                               value="0">
                        <div class="form-text">Si es mayor a 0, se creará automáticamente un asiento inicial en el Kardex.</div>
                    </div>
                <?php else: ?>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Stock Actual (Solo lectura)</label>
                        <input type="text"
                               class="form-control bg-light fw-bold"
                               value="<?= (int) $producto['stock_actual'] ?> <?= htmlspecialchars($producto['unidad_medida'], ENT_QUOTES, 'UTF-8') ?>"
                               readonly>
                        <div class="form-text">El stock solo cambia mediante Compras, Ventas o Ajustes Auditados.</div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Estado del Producto</label>
                        <select name="estado" class="form-select">
                            <option value="ACTIVO" <?= ($producto['estado'] === 'ACTIVO') ? 'selected' : '' ?>>ACTIVO (Visible en POS)</option>
                            <option value="INACTIVO" <?= ($producto['estado'] === 'INACTIVO') ? 'selected' : '' ?>>INACTIVO (Oculto)</option>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="col-12">
                    <label class="form-label fw-semibold">Descripción / Especificaciones Técnicas</label>
                    <textarea name="descripcion" class="form-control" rows="3"><?= htmlspecialchars((string) ($producto['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                <a href="/productos" class="btn btn-light">Cancelar</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-circle me-1"></i> <?= $esEdicion ? 'Guardar Cambios' : 'Registrar Producto' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = '<script src="/assets/js/inventario.js"></script>';
?>