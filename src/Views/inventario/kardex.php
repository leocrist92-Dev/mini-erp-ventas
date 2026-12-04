<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Kardex Histórico de Movimientos</h4>
        <p class="text-muted small mb-0">Auditoría cronológica inmutable de entradas, salidas y ajustes de inventario.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="/productos" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Volver a Productos
        </a>
    </div>
</div>

<!-- FICHA RESUMEN DEL PRODUCTO -->
<div class="card card-erp mb-4">
    <div class="card-body">
        <div class="row align-items-center g-3">
            <div class="col-md-5">
                <span class="badge bg-primary mb-1"><?= htmlspecialchars($producto['sku'], ENT_QUOTES, 'UTF-8') ?></span>
                <span class="badge bg-light text-dark border mb-1"><?= htmlspecialchars($producto['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                <h5 class="fw-bold mb-0"><?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?></h5>
            </div>
            <div class="col-md-2 text-md-center">
                <div class="small text-muted">Costo Actual</div>
                <div class="fw-semibold"><?= $simbolo . number_format((float) $producto['precio_compra'], 2) ?></div>
            </div>
            <div class="col-md-2 text-md-center">
                <div class="small text-muted">Precio Venta</div>
                <div class="fw-semibold"><?= $simbolo . number_format((float) $producto['precio_venta'], 2) ?></div>
            </div>
            <div class="col-md-3 text-md-end">
                <div class="small text-muted">Existencias Actuales</div>
                <div class="fs-4 fw-bold text-primary">
                    <?= (int) $producto['stock_actual'] ?> <small class="fs-6"><?= htmlspecialchars($producto['unidad_medida'], ENT_QUOTES, 'UTF-8') ?></small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- TABLA DE ASIENTOS DE KARDEX -->
<div class="card card-erp">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaKardex" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>Fecha y Hora</th>
                        <th>Tipo de Movimiento</th>
                        <th class="text-center">Stock Anterior</th>
                        <th class="text-center">Cantidad</th>
                        <th class="text-center">Stock Nuevo</th>
                        <th>Usuario Responsable</th>
                        <th>Motivo / Documento</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movimientos as $m): ?>
                        <?php
                            $esEntrada = in_array($m['tipo_movimiento'], ['ENTRADA_COMPRA', 'AJUSTE_POSITIVO', 'ANULACION_VENTA'], true);
                            $badgeClass = match ($m['tipo_movimiento']) {
                                'ENTRADA_COMPRA'   => 'bg-success',
                                'SALIDA_VENTA'     => 'bg-primary',
                                'AJUSTE_POSITIVO'  => 'bg-info text-dark',
                                'AJUSTE_NEGATIVO'  => 'bg-warning text-dark',
                                'ANULACION_VENTA'  => 'bg-secondary',
                                'ANULACION_COMPRA' => 'bg-danger',
                                default            => 'bg-dark',
                            };
                        ?>
                        <tr>
                            <td class="small text-nowrap"><?= htmlspecialchars($m['fecha_movimiento'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($m['tipo_movimiento'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="text-center text-muted"><?= (int) $m['stock_anterior'] ?></td>
                            <td class="text-center fw-bold <?= $esEntrada ? 'text-success' : 'text-danger' ?>">
                                <?= $esEntrada ? '+' : '-' ?><?= (int) $m['cantidad'] ?>
                            </td>
                            <td class="text-center fw-bold text-dark"><?= (int) $m['stock_nuevo'] ?></td>
                            <td class="small"><?= htmlspecialchars($m['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small text-muted"><?= htmlspecialchars((string) ($m['motivo'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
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
    $('#tablaKardex').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
        order: [],
        pageLength: 15
    });
});
</script>
HTML;
?>