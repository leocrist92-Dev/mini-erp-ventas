<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Historial de Compras e Ingresos</h4>
        <p class="text-muted small mb-0">Consulte las facturas de abastecimiento y los incrementos aplicados al inventario.</p>
    </div>
    <a href="/compras/crear" class="btn btn-primary">
        <i class="bi bi-bag-plus-fill me-1"></i> Registrar Nueva Compra
    </a>
</div>

<!-- FILTROS DE BÚSQUEDA -->
<div class="card card-erp mb-4">
    <div class="card-body">
        <form action="/compras" method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary">Fecha Desde</label>
                <input type="date" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($filtros['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary">Fecha Hasta</label>
                <input type="date" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($filtros['fecha_fin'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-secondary">Proveedor</label>
                <select name="proveedor_id" class="form-select">
                    <option value="">Todos los proveedores</option>
                    <?php foreach ($proveedores as $pr): ?>
                        <option value="<?= (int) $pr['id'] ?>" <?= ((int) $filtros['proveedor_id'] === (int) $pr['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($pr['razon_social'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100"><i class="bi bi-funnel"></i> Filtrar</button>
                <a href="/compras" class="btn btn-outline-secondary" title="Limpiar filtros"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- TABLA DE COMPRAS -->
<div class="card card-erp">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaCompras" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Fecha</th>
                        <th>Factura Prov.</th>
                        <th>Proveedor</th>
                        <th>Registrado Por</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                        <th class="text-end">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($compras as $c): ?>
                        <tr>
                            <td class="fw-bold">#<?= (int) $c['id'] ?></td>
                            <td class="small text-nowrap"><?= htmlspecialchars($c['fecha_compra'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($c['numero_factura_proveedor'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($c['proveedor_nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="text-muted">NIT: <?= htmlspecialchars($c['proveedor_nit'], ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td class="small"><?= htmlspecialchars($c['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end fw-bold"><?= $simbolo . number_format((float) $c['total'], 2) ?></td>
                            <td>
                                <?php if ($c['estado'] === 'COMPLETADA'): ?>
                                    <span class="badge bg-success">COMPLETADA</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">ANULADA</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="/compras/<?= (int) $c['id'] ?>/detalle" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> Ver
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    $('#tablaCompras').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
        order: [[0, 'desc']],
        pageLength: 15
    });
});
</script>
HTML;
?>