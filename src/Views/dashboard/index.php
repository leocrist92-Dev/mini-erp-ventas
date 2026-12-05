<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
$esAdmin = ($authUser['rol'] ?? '') === 'ADMIN';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">Panel Ejecutivo y Analítica Financiera</h4>
        <p class="text-muted small mb-0">Indicadores consolidados en tiempo real de Inventario, Compras y Punto de Venta.</p>
    </div>

    <div class="d-flex gap-2">
        <?php if (in_array($authUser['rol'] ?? '', ['ADMIN', 'VENDEDOR'], true)): ?>
            <a href="/pos" class="btn btn-primary">
                <i class="bi bi-cart-plus-fill me-1"></i> Abrir POS
            </a>
        <?php endif; ?>
        <?php if ($esAdmin): ?>
            <a href="/reportes/cierre" class="btn btn-outline-dark">
                <i class="bi bi-file-earmark-bar-graph me-1"></i> Cierre y Rentabilidad
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- TARJETAS KPI EN TIEMPO REAL -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold">Ventas de Hoy</div>
                <div class="fs-4 fw-bold text-dark mt-1"><?= $simbolo . number_format((float) $kpis['ventas_hoy_monto'], 2) ?></div>
                <small class="text-primary fw-semibold"><?= (int) $kpis['ventas_hoy_conteo'] ?> facturas emitidas</small>
            </div>
            <div class="kpi-icon bg-primary bg-opacity-10 text-primary">
                <i class="bi bi-cash-stack"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold">Ingresos del Mes</div>
                <div class="fs-4 fw-bold text-dark mt-1"><?= $simbolo . number_format((float) $kpis['ventas_mes_monto'], 2) ?></div>
                <small class="text-muted"><?= (int) $kpis['ventas_mes_conteo'] ?> ventas pagadas</small>
            </div>
            <div class="kpi-icon bg-info bg-opacity-10 text-info">
                <i class="bi bi-graph-up-arrow"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold">Utilidad Bruta del Mes</div>
                <div class="fs-4 fw-bold text-success mt-1">
                    <?= $esAdmin ? ($simbolo . number_format((float) $kpis['utilidad_mes_monto'], 2)) : 'Restringido' ?>
                </div>
                <small class="text-muted">Compras mes: <?= $simbolo . number_format((float) $kpis['compras_mes_monto'], 2) ?></small>
            </div>
            <div class="kpi-icon bg-success bg-opacity-10 text-success">
                <i class="bi bi-piggy-bank-fill"></i>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold">Alertas Stock Crítico</div>
                <div class="fs-4 fw-bold <?= ((int) $kpis['productos_criticos'] > 0) ? 'text-danger' : 'text-dark' ?> mt-1">
                    <?= (int) $kpis['productos_criticos'] ?>
                </div>
                <a href="/productos?solo_criticos=1" class="small text-decoration-none">Revisar inventario &rarr;</a>
            </div>
            <div class="kpi-icon bg-danger bg-opacity-10 text-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
        </div>
    </div>
</div>

<!-- GRÁFICOS CHART.JS -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card card-erp h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-line-fill me-2 text-primary"></i>Comparativo Mensual: Ingresos (Ventas) vs. Egresos (Compras)</span>
                <span class="badge bg-light text-dark border">Chart.js</span>
            </div>
            <div class="card-body">
                <canvas id="chartFlujoMensual" height="115"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-erp h-100">
            <div class="card-header">
                <i class="bi bi-pie-chart-fill me-2 text-primary"></i>Ventas por Categoría
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="chartCategorias" height="210"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- TOP 5 PRODUCTOS MÁS VENDIDOS -->
    <div class="col-lg-6">
        <div class="card card-erp h-100">
            <div class="card-header">
                <i class="bi bi-trophy-fill me-2 text-warning"></i>Top 5 Productos Más Vendidos (Unidades)
            </div>
            <div class="card-body">
                <canvas id="chartTopProductos" height="150"></canvas>
            </div>
        </div>
    </div>

    <!-- TABLA DE REPOSICIÓN URGENTE (STOCK CRÍTICO) -->
    <div class="col-lg-6">
        <div class="card card-erp h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bell-fill me-2 text-danger"></i>Productos por Debajo del Stock Mínimo</span>
                <?php if (in_array($authUser['rol'] ?? '', ['ADMIN', 'ALMACENISTA'], true)): ?>
                    <a href="/compras/crear" class="btn btn-sm btn-outline-primary">Reabastecer</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if (empty($stockCritico)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>
                        Todo el catálogo cuenta con niveles óptimos de inventario.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>SKU</th>
                                    <th>Producto</th>
                                    <th class="text-center">Actual</th>
                                    <th class="text-center">Mínimo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stockCritico as $sc): ?>
                                    <tr>
                                        <td class="fw-bold text-primary"><?= htmlspecialchars($sc['sku'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="small fw-semibold"><?= htmlspecialchars($sc['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-center"><span class="badge badge-stock-critico"><?= (int) $sc['stock_actual'] ?></span></td>
                                        <td class="text-center text-muted small"><?= (int) $sc['stock_minimo'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = '<script src="/assets/js/dashboard.js"></script>';
?>