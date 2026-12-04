<?php
$puedeGestionar = in_array($authUser['rol'] ?? '', ['ADMIN', 'ALMACENISTA'], true);
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">
            <?= $soloCriticos ? 'Productos en Alerta de Stock Crítico' : 'Catálogo e Inventario General' ?>
        </h4>
        <p class="text-muted small mb-0">
            Control centralizado de existencias, costos de compra, precios de venta y trazabilidad Kardex.
        </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <?php if ($soloCriticos): ?>
            <a href="/productos" class="btn btn-outline-secondary">
                <i class="bi bi-list-ul me-1"></i> Ver Todo el Catálogo
            </a>
        <?php else: ?>
            <a href="/productos?solo_criticos=1" class="btn btn-outline-danger">
                <i class="bi bi-exclamation-triangle me-1"></i> Filtrar Stock Bajo
            </a>
        <?php endif; ?>

        <?php if ($puedeGestionar): ?>
            <a href="/productos/exportar-excel" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-excel me-1"></i> Exportar Excel
            </a>
            <a href="/productos/importar" class="btn btn-outline-primary">
                <i class="bi bi-upload me-1"></i> Importar Excel
            </a>
            <a href="/productos/crear" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Nuevo Producto
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="card card-erp">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaProductos" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th class="text-end">P. Compra</th>
                        <th class="text-end">P. Venta</th>
                        <th class="text-center">Stock</th>
                        <th>Estado</th>
                        <?php if ($puedeGestionar): ?>
                            <th class="text-end">Acciones</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                        <?php $esCritico = ((int) $p['stock_actual'] <= (int) $p['stock_minimo']) && ($p['estado'] === 'ACTIVO'); ?>
                        <tr>
                            <td>
                                <span class="fw-bold text-primary"><?= htmlspecialchars($p['sku'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($p['codigo_barras'])): ?>
                                    <div class="small text-muted"><i class="bi bi-upc"></i> <?= htmlspecialchars($p['codigo_barras'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="text-muted">Unidad: <?= htmlspecialchars($p['unidad_medida'], ENT_QUOTES, 'UTF-8') ?> • Mín: <?= (int) $p['stock_minimo'] ?></small>
                            </td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($p['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="text-end text-muted"><?= $simbolo . number_format((float) $p['precio_compra'], 2) ?></td>
                            <td class="text-end fw-semibold"><?= $simbolo . number_format((float) $p['precio_venta'], 2) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $esCritico ? 'badge-stock-critico' : 'badge-stock-ok' ?> px-2 py-1">
                                    <?= (int) $p['stock_actual'] ?> <?= htmlspecialchars($p['unidad_medida'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($p['estado'] === 'ACTIVO'): ?>
                                    <span class="badge bg-success">ACTIVO</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">INACTIVO</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($puedeGestionar): ?>
                                <td class="text-end text-nowrap">
                                    <a href="/productos/<?= (int) $p['id'] ?>/kardex"
                                       class="btn btn-sm btn-outline-info text-dark"
                                       title="Ver Kardex Histórico">
                                        <i class="bi bi-clock-history"></i>
                                    </a>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-warning text-dark btn-abrir-ajuste"
                                            data-id="<?= (int) $p['id'] ?>"
                                            data-sku="<?= htmlspecialchars($p['sku'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-nombre="<?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-stock="<?= (int) $p['stock_actual'] ?>"
                                            title="Ajuste Manual de Stock">
                                        <i class="bi bi-sliders"></i>
                                    </button>
                                    <a href="/productos/<?= (int) $p['id'] ?>/editar"
                                       class="btn btn-sm btn-outline-primary"
                                       title="Editar Producto">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($puedeGestionar): ?>
<!-- MODAL DE AJUSTE MANUAL DE INVENTARIO -->
<div class="modal fade" id="modalAjusteStock" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formAjusteStock" action="" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-2 text-warning"></i>Ajuste Manual de Inventario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border mb-3">
                    <div class="small text-muted">Producto seleccionado:</div>
                    <div class="fw-bold text-dark" id="ajusteProductoInfo">—</div>
                    <div class="small mt-1">Stock actual en bodega: <span class="badge bg-primary" id="ajusteStockActual">0</span></div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Tipo de Movimiento *</label>
                    <select name="tipo_movimiento" id="ajusteTipo" class="form-select" required>
                        <option value="AJUSTE_POSITIVO">Entrada / Sobrante (+ Sumar al stock)</option>
                        <option value="AJUSTE_NEGATIVO">Salida / Merma / Daño (- Restar del stock)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Cantidad *</label>
                    <input type="number" name="cantidad" id="ajusteCantidad" class="form-control" min="1" required>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-semibold">Motivo / Justificación Obligatoria (mín. 10 caracteres) *</label>
                    <textarea name="motivo" class="form-control" rows="3" minlength="10" maxlength="255"
                              placeholder="Ej: Ajuste por conteo físico mensual o mercancía averiada en almacén..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-warning fw-semibold">Aplicar Ajuste</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
$extraScripts = '<script src="/assets/js/inventario.js"></script>';
?>