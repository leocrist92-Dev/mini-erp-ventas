<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Reporte de Cierre de Caja y Rentabilidad</h4>
        <p class="text-muted small mb-0">Consolidado financiero por rango de fechas con exportación a Excel (PhpSpreadsheet) y PDF (DomPDF).</p>
    </div>

    <div class="d-flex gap-2">
        <a href="/reportes/exportar-excel?fecha_inicio=<?= urlencode($fechaInicio) ?>&fecha_fin=<?= urlencode($fechaFin) ?>"
           class="btn btn-success">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> Exportar Excel
        </a>
        <a href="/reportes/exportar-pdf?fecha_inicio=<?= urlencode($fechaInicio) ?>&fecha_fin=<?= urlencode($fechaFin) ?>"
           target="_blank"
           class="btn btn-danger">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Exportar PDF
        </a>
    </div>
</div>

<!-- SELECTOR DE RANGO DE FECHAS -->
<div class="card card-erp mb-4">
    <div class="card-body">
        <form action="/reportes/cierre" method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">Fecha Inicial</label>
                <input type="date" name="fecha_inicio" class="form-control" value="<?= htmlspecialchars($fechaInicio, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">Fecha Final</label>
                <input type="date" name="fecha_fin" class="form-control" value="<?= htmlspecialchars($fechaFin, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-calculator me-1"></i> Calcular Cierre del Período
                </button>
            </div>
        </form>
    </div>
</div>

<!-- TARJETAS RESUMEN DEL CIERRE -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="text-muted small fw-semibold">Total Facturado (Con IVA)</div>
            <div class="fs-4 fw-bold text-primary mt-1"><?= $simbolo . number_format((float) ($resumen['total_facturado'] ?? 0), 2) ?></div>
            <small class="text-muted"><?= (int) ($resumen['cantidad_ventas'] ?? 0) ?> comprobantes pagados</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="text-muted small fw-semibold">IVA Recaudado</div>
            <div class="fs-4 fw-bold text-dark mt-1"><?= $simbolo . number_format((float) ($resumen['total_impuestos'] ?? 0), 2) ?></div>
            <small class="text-muted">Descuentos: <?= $simbolo . number_format((float) ($resumen['total_descuentos'] ?? 0), 2) ?></small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="kpi-card">
            <div class="text-muted small fw-semibold">Costo de Mercancía (COGS)</div>
            <div class="fs-4 fw-bold text-warning mt-1"><?= $simbolo . number_format((float) ($resumen['costo_ventas'] ?? 0), 2) ?></div>
            <small class="text-muted">Costo histórico congelado</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="kpi-card border-success">
            <div class="text-muted small fw-semibold">Utilidad Bruta Real</div>
            <div class="fs-4 fw-bold text-success mt-1"><?= $simbolo . number_format((float) ($resumen['utilidad_bruta'] ?? 0), 2) ?></div>
            <small class="text-success fw-semibold">Margen neto antes de gastos</small>
        </div>
    </div>
</div>

<!-- DESGLOSE POR MÉTODO DE PAGO -->
<?php if (!empty($resumen['por_metodo_pago'])): ?>
    <div class="card card-erp mb-4">
        <div class="card-header">Arqueo por Método de Pago</div>
        <div class="card-body">
            <div class="row g-3">
                <?php foreach ($resumen['por_metodo_pago'] as $mp): ?>
                    <div class="col-sm-6 col-md-3">
                        <div class="border rounded p-3 bg-light">
                            <div class="small fw-bold text-secondary"><?= htmlspecialchars($mp['metodo_pago'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="fs-5 fw-bold text-dark"><?= $simbolo . number_format((float) $mp['monto'], 2) ?></div>
                            <small class="text-muted"><?= (int) $mp['cantidad'] ?> transacciones</small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- LISTADO DE FACTURAS DEL PERÍODO -->
<div class="card card-erp">
    <div class="card-header">Facturas Incluidas en el Cierre</div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaCierreVentas" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>Comprobante</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Cajero</th>
                        <th>Método</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">IVA</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ventas as $v): ?>
                        <tr>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($v['numero_comprobante'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small"><?= htmlspecialchars($v['fecha_venta'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($v['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small"><?= htmlspecialchars($v['vendedor_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($v['metodo_pago'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="text-end"><?= $simbolo . number_format((float) $v['subtotal'], 2) ?></td>
                            <td class="text-end"><?= $simbolo . number_format((float) $v['impuesto'], 2) ?></td>
                            <td class="text-end fw-bold"><?= $simbolo . number_format((float) $v['total'], 2) ?></td>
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
    $('#tablaCierreVentas').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
        pageLength: 15
    });
});
</script>
HTML;
?>