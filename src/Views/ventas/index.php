<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Historial de Ventas y Facturación</h4>
        <p class="text-muted small mb-0">Consulte comprobantes emitidos, reimprima facturas en PDF o audite anulaciones.</p>
    </div>
    <a href="/pos" class="btn btn-primary">
        <i class="bi bi-cart-plus-fill me-1"></i> Nueva Venta (POS)
    </a>
</div>

<!-- FILTROS -->
<div class="card card-erp mb-4">
    <div class="card-body">
        <form action="/ventas" method="GET" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary">Desde</label>
                <input type="date" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($filtros['fecha_inicio'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary">Hasta</label>
                <input type="date" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($filtros['fecha_fin'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-secondary">Cliente</label>
                <select name="cliente_id" class="form-select">
                    <option value="">Todos los clientes</option>
                    <?php foreach ($clientes as $cli): ?>
                        <option value="<?= (int) $cli['id'] ?>" <?= ((int) $filtros['cliente_id'] === (int) $cli['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cli['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold text-secondary">Método Pago</label>
                <select name="metodo_pago" class="form-select">
                    <option value="">Todos</option>
                    <?php foreach (['EFECTIVO', 'TARJETA', 'TRANSFERENCIA', 'MIXTO'] as $mp): ?>
                        <option value="<?= $mp ?>" <?= ($filtros['metodo_pago'] === $mp) ? 'selected' : '' ?>><?= $mp ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100"><i class="bi bi-funnel"></i> Filtrar</button>
                <a href="/ventas" class="btn btn-outline-secondary" title="Limpiar"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- TABLA DE VENTAS -->
<div class="card card-erp">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaVentas" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>Comprobante</th>
                        <th>Fecha y Hora</th>
                        <th>Cliente</th>
                        <th>Cajero</th>
                        <th>Pago</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ventas as $v): ?>
                        <tr>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($v['numero_comprobante'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small text-nowrap"><?= htmlspecialchars($v['fecha_venta'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($v['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?></div>
                                <small class="text-muted"><?= htmlspecialchars($v['cliente_tipo_doc'] . ' ' . $v['cliente_documento'], ENT_QUOTES, 'UTF-8') ?></small>
                            </td>
                            <td class="small"><?= htmlspecialchars($v['vendedor_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($v['metodo_pago'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="text-end fw-bold"><?= $simbolo . number_format((float) $v['total'], 2) ?></td>
                            <td>
                                <?php if ($v['estado'] === 'PAGADA'): ?>
                                    <span class="badge bg-success">PAGADA</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">ANULADA</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="/ventas/<?= (int) $v['id'] ?>/pdf"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-danger"
                                   title="Descargar / Imprimir Factura PDF">
                                    <i class="bi bi-file-earmark-pdf-fill"></i> PDF
                                </a>
                                <a href="/ventas/<?= (int) $v['id'] ?>/detalle"
                                   class="btn btn-sm btn-outline-primary"
                                   title="Ver Detalle">
                                    <i class="bi bi-eye"></i>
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
    $('#tablaVentas').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
        order: [[1, 'desc']],
        pageLength: 15
    });
});
</script>
HTML;
?>